<?php

namespace App\Service;

use App\Entity\CuentaCorriente;
use App\Entity\ErrorSistemaLog;
use App\Entity\Pago;
use App\Entity\PagoCanal;
use App\Entity\PosOperacion;
use App\Repository\CuotaRepository;
use App\Repository\PagoCuotasRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Aplica los cambios de estado de un cobro POS. Único punto que crea el Pago (al APPROVED),
 * invocado desde el webhook y desde el polling de respaldo.
 */
class PosOperacionService
{
    /** Ids de PagoCanal / CuentaCorriente para pagos POS (mismos que usa el flujo VirtualPos). Ajustar si corresponde. */
    private const PAGO_CANAL_ID = 7;
    private const CUENTA_CORRIENTE_ID = 4;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CuotaRepository $cuotaRepository,
        private readonly PagoCuotasRepository $pagoCuotasRepository,
    ) {
    }

    /**
     * @param array<string,mixed> $datos status, resultPayload, errorPayload (webhook) o respuesta del GET
     */
    public function aplicarEstado(PosOperacion $op, array $datos, ?string $eventId = null): PosOperacion
    {
        $this->em->wrapInTransaction(function () use ($op, $datos, $eventId) {
            // Bloqueo de fila: webhook y polling pueden llegar a la vez; solo uno debe crear el Pago.
            $this->em->refresh($op, LockMode::PESSIMISTIC_WRITE);

            if ($eventId !== null && $op->getUltimoEventId() === $eventId) {
                return; // webhook duplicado
            }
            if ($op->esFinal()) {
                return; // un estado final no se pisa
            }

            $status = strtoupper((string) ($datos['status'] ?? ''));
            if ($status === '') {
                return;
            }
            $op->setStatus($status);
            if ($eventId !== null) {
                $op->setUltimoEventId($eventId);
            }
            if (isset($datos['resultPayload']) && is_array($datos['resultPayload'])) {
                $op->setResultPayload($datos['resultPayload']);
            }
            if (isset($datos['errorPayload']) && is_array($datos['errorPayload'])) {
                $op->setErrorPayload($datos['errorPayload']);
            }
            if (!empty($datos['paymentRequestId']) && !$op->getPaymentRequestId()) {
                $op->setPaymentRequestId((string) $datos['paymentRequestId']);
            }

            if ($status === 'APPROVED' && $op->getPago() === null) {
                $this->crearPago($op);
            }
            $this->em->flush();
        });

        return $op;
    }

    private function crearPago(PosOperacion $op): void
    {
        $contrato = $op->getContrato();
        $r = $op->getResultPayload() ?? [];

        $detalle = trim(sprintf(
            'POS %s | %s %s %s | aut. %s | tx %s',
            $op->getPosDispositivo()->getNombre(),
            $r['cardBrand'] ?? '',
            $r['cardTypeLabel'] ?? '',
            isset($r['cardLast4']) ? '****' . $r['cardLast4'] : '',
            $r['authCode'] ?? '-',
            $r['posTransactionId'] ?? '-'
        ));

        $pago = new Pago();
        $pago->setPagoTipo($op->getPagoTipo());
        $pago->setPagoCanal($this->em->getReference(PagoCanal::class, self::PAGO_CANAL_ID));
        $pago->setCuentaCorriente($this->em->getReference(CuentaCorriente::class, self::CUENTA_CORRIENTE_ID));
        $pago->setNotaCredito(false);
        $pago->setContrato($contrato);
        $pago->setMonto($op->getMonto());
        $pago->setComprobante('nodisponible.png');
        $pago->setNcomprobante(isset($r['authCode']) ? (string) $r['authCode'] : null);
        $pago->setObservacion($detalle);
        $pago->setFechaRegistro(new \DateTime());
        $pago->setUsuarioRegistro($op->getUsuario());
        $pago->setFechaPago($op->getFechaPago());
        $pago->setHoraPago($op->getFechaPago());
        $this->em->persist($pago);
        $this->em->flush();

        $op->setPago($pago);
        $this->log("Pago POS aprobado para contrato con folio: " . $contrato->getFolio(), 'pago_new_' . $pago->getId());

        $this->pagoCuotasRepository->asociarPagos($contrato, $this->cuotaRepository, $this->pagoCuotasRepository, $pago);
        $this->log('Se asocia pago a cuota en contrato con folio: ' . $contrato->getFolio(), 'pago_new_' . $pago->getId());

        $primera = $this->cuotaRepository->findOneByPrimeraVigente($contrato->getId());
        if ($primera !== null) {
            $contrato->setProximoVencimiento($primera->getFechaPago());
            $contrato->setDiasMorosidad($primera->getFechaPago()->diff(new \DateTime())->days);
        }
    }

    /**
     * Log directo por conexión (INSERT): no depende del estado del EntityManager, que queda cerrado
     * si una transacción falló. Nunca lanza excepción para no tapar el error original.
     */
    public function logSeguro(string $mensaje, string $modulo): void
    {
        try {
            $this->em->getConnection()->insert(
                $this->em->getClassMetadata(ErrorSistemaLog::class)->getTableName(),
                ['modulo' => mb_substr($modulo, 0, 255), 'fecha' => date('Y-m-d H:i:s'), 'mensaje' => mb_substr($mensaje, 0, 60000)]
            );
        } catch (\Throwable) {
        }
    }

    public function log(string $mensaje, string $modulo): void
    {
        $e = new ErrorSistemaLog();
        $e->setMensaje($mensaje);
        $e->setFecha(new \DateTime());
        $e->setModulo($modulo);
        $this->em->persist($e);
        $this->em->flush();
    }
}
