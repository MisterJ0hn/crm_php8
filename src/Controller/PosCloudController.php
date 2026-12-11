<?php

namespace App\Controller;

use App\Entity\Contrato;
use App\Entity\PagoTipo;
use App\Entity\PosOperacion;
use App\Repository\CuotaRepository;
use App\Repository\PagoTipoRepository;
use App\Repository\PosDispositivoRepository;
use App\Repository\PosOperacionRepository;
use App\Service\PosOperacionService;
use App\Service\VirtualPosC2CClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** Cobros con dispositivo POS (Virtualpos Cloud to Cloud). */
#[Route(path: '/pos-cloud')]
class PosCloudController extends BaseController
{
    /** Segundos sin webhook antes de consultar a Virtualpos como respaldo. */
    private const ESPERA_WEBHOOK_SEG = 20;

    #[Route(path: '/iniciar', name: 'pos_cloud_iniciar', methods: ['POST'])]
    public function iniciar(
        Request $request,
        EntityManagerInterface $em,
        PosDispositivoRepository $posRepo,
        PosOperacionRepository $opRepo,
        PagoTipoRepository $tipoRepo,
        CuotaRepository $cuotaRepo,
        VirtualPosC2CClient $c2c,
        PosOperacionService $service
    ): JsonResponse {
        $this->denyAccessUnlessGranted('create', 'pago');
        $user = $this->getUser();

        $contrato = $em->getRepository(Contrato::class)->find((int) $request->request->get('contrato'));
        $pos = $posRepo->find((int) $request->request->get('pos'));
        $tipo = $tipoRepo->findOneBy(['codigo' => PagoTipo::CODIGO_POS_CLOUD]);

        if (!$contrato || !$tipo || !$pos || !$pos->getEstado()
            || $pos->getEmpresa()?->getId() !== $user->getEmpresaActual()) {
            return $this->json(['ok' => false, 'mensaje' => 'Datos inválidos'], 400);
        }

        // El monto no se recibe del cliente: es la suma del saldo de las cuotas seleccionadas,
        // que deben ser las primeras pendientes, consecutivas y sin saltos.
        $ids = array_map('intval', (array) $request->request->all('cuotas'));
        $pendientes = $cuotaRepo->findPendientesAPagar($contrato->getId());
        $n = count($ids);
        $seleccion = array_slice($pendientes, 0, $n);
        if ($n === 0 || $n !== count(array_unique($ids))
            || array_map(static fn ($c) => $c->getId(), $seleccion) !== $ids) {
            return $this->json(['ok' => false, 'mensaje' => 'Seleccione las cuotas pendientes en orden, empezando por la primera'], 400);
        }
        $monto = 0;
        foreach ($seleccion as $c) {
            $monto += $c->getMonto() - (int) $c->getPagado();
        }
        if ($monto <= 0) {
            return $this->json(['ok' => false, 'mensaje' => 'El monto debe ser mayor a 0'], 400);
        }
        if (!$c2c->configurado()) {
            return $this->json(['ok' => false, 'mensaje' => 'Virtualpos Cloud to Cloud no está configurado'], 500);
        }
        if ($opRepo->pendienteEnPos($pos)) {
            return $this->json(['ok' => false, 'mensaje' => 'El POS tiene un cobro pendiente. Termínelo o ciérrelo en el equipo.'], 409);
        }

        try {
            $fecha = new \DateTime((string) $request->request->get('fechaPago') ?: 'now');
        } catch (\Exception) {
            $fecha = new \DateTime();
        }

        $op = (new PosOperacion())
            ->setContrato($contrato)
            ->setUsuario($user)
            ->setPosDispositivo($pos)
            ->setPagoTipo($tipo)
            ->setMonto($monto)
            ->setFechaPago($fecha)
            ->setExternalPaymentId('crm-' . $contrato->getId() . '-' . bin2hex(random_bytes(6)));
        $em->persist($op);
        $em->flush();

        // Virtualpos exige callback HTTPS; en otro caso se confía solo en el polling.
        $callback = $this->generateUrl('pos_cloud_webhook', [], UrlGeneratorInterface::ABSOLUTE_URL);
        if (!str_starts_with($callback, 'https://')) {
            $callback = null;
        }

        try {
            $resp = $c2c->crearVenta($pos->getSerial(), $op->getExternalPaymentId(), $monto, $callback);
        } catch (\RuntimeException $e) {
            // Puede haber llegado igual (timeout): queda CREATED y el cobro no se duplica al reintentar (idempotencia).
            $service->log('Error al enviar cobro POS ' . $op->getExternalPaymentId() . ': ' . $e->getMessage(), 'pos_cloud_iniciar');

            return $this->json(['ok' => false, 'mensaje' => $e->getMessage()], 502);
        }

        $service->aplicarEstado($op, $resp);

        return $this->json(['ok' => true, 'id' => $op->getId(), 'status' => $op->getStatus()]);
    }

    #[Route(path: '/{id}/estado', name: 'pos_cloud_estado', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function estado(
        PosOperacion $op,
        VirtualPosC2CClient $c2c,
        PosOperacionService $service
    ): JsonResponse {
        $this->denyAccessUnlessGranted('create', 'pago');
        $user = $this->getUser();
        if ($op->getPosDispositivo()->getEmpresa()?->getId() !== $user->getEmpresaActual()) {
            throw $this->createAccessDeniedException();
        }

        // Respaldo: si el webhook no llegó, se consulta a Virtualpos.
        if (!$op->esFinal() && $op->getPaymentRequestId()
            && time() - $op->getUpdatedAt()->getTimestamp() > self::ESPERA_WEBHOOK_SEG) {
            try {
                // callback-event trae resultPayload (tarjeta, autorización); el GET simple solo trae el estado.
                try {
                    $datos = $c2c->consultarEvento($op->getPaymentRequestId());
                } catch (\RuntimeException) {
                    $datos = $c2c->consultar($op->getPaymentRequestId());
                }
                $service->aplicarEstado($op, $datos);
            } catch (\RuntimeException) {
                // se reintenta en el próximo poll
            }
        }

        return $this->json([
            'status' => $op->getStatus(),
            'final' => $op->esFinal(),
            'aprobado' => $op->getStatus() === 'APPROVED',
            'redirect' => $this->generateUrl('verpagos_index', ['id' => $op->getContrato()->getId()]),
        ]);
    }

    /** Webhook PAYMENT_C2C_UPDATED de Virtualpos. Público: se autentica por firma HMAC. */
    #[Route(path: '/webhook', name: 'pos_cloud_webhook', methods: ['POST'])]
    public function webhook(
        Request $request,
        PosOperacionRepository $opRepo,
        VirtualPosC2CClient $c2c,
        PosOperacionService $service
    ): Response {
        $modulo = 'pos_cloud_webhook';
        $raw = $request->getContent();
        $eventHeader = $request->headers->get('X-VP-Event-Id');

        if (!$c2c->verificarFirma($raw, $request->headers->get('X-VP-Signature'), $request->headers->get('X-VP-Timestamp'))) {
            $service->logSeguro(sprintf(
                'Webhook POS rechazado (401): firma o timestamp inválido. ip=%s eventHeader=%s ts=%s body=%s',
                $request->getClientIp(), $eventHeader ?? '-', $request->headers->get('X-VP-Timestamp') ?? '-', mb_substr($raw, 0, 500)
            ), $modulo);

            return new Response('', 401);
        }

        $datos = json_decode($raw, true);
        if (!is_array($datos)) {
            $service->logSeguro('Webhook POS con body no JSON (400): ' . mb_substr($raw, 0, 500), $modulo);

            return new Response('', 400);
        }

        $externalId = (string) ($datos['externalPaymentId'] ?? '');
        $eventId = (string) ($datos['eventId'] ?? $eventHeader);
        $resumen = sprintf(
            'externalPaymentId=%s paymentRequestId=%s status=%s eventId=%s',
            $externalId ?: '-', $datos['paymentRequestId'] ?? '-', $datos['status'] ?? '-', $eventId ?: '-'
        );

        $op = $externalId !== '' ? $opRepo->findOneBy(['externalPaymentId' => $externalId]) : null;
        if (!$op) {
            $service->logSeguro('Webhook POS recibido sin operación asociada en este sistema: ' . $resumen . ' body=' . mb_substr($raw, 0, 1000), $modulo);

            return new Response('', 200);
        }

        $antes = $op->getStatus();
        $service->logSeguro(sprintf('Webhook POS recibido op#%d (estado actual %s): %s', $op->getId(), $antes, $resumen), $modulo);

        try {
            $service->aplicarEstado($op, $datos, $eventId);
        } catch (\Throwable $e) {
            // La transacción se revirtió: la operación sigue en su estado anterior. Se responde 500 para que Virtualpos reintente.
            $service->logSeguro(sprintf('ERROR al aplicar webhook POS op#%d (%s): %s: %s en %s:%d', $op->getId(), $resumen, $e::class, $e->getMessage(), basename($e->getFile()), $e->getLine()), $modulo);

            return new Response('', 500);
        }

        $service->logSeguro(sprintf(
            'Webhook POS aplicado op#%d: %s -> %s, pago=%s',
            $op->getId(), $antes, $op->getStatus(), $op->getPago()?->getId() ?? 'no creado'
        ), $modulo);

        // 2xx siempre que la firma sea válida: evita reintentos por operaciones ajenas a este sistema.
        return new Response('', 200);
    }
}
