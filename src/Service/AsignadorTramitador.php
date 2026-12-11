<?php

namespace App\Service;

use App\Entity\Cartera;
use App\Entity\Contrato;
use App\Entity\TicketHistorial;
use App\Entity\Usuario;
use App\Repository\CarteraRepository;
use App\Repository\CausaRepository;
use App\Repository\TicketRepository;
use App\Repository\UsuarioCarteraRepository;
use App\Repository\UsuarioEstrategiaRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Elige primero los tramitadores que atienden todos los servicios de todas las causas del
 * contrato y, entre las carteras de esos tramitadores, la que corresponde por round-robin.
 * Si ningun tramitador cumple, devuelve null y el llamador sigue con la logica normal de carteras.
 */
class AsignadorTramitador
{
    private $entityManager;
    private $causaRepository;
    private $carteraRepository;
    private $usuarioEstrategiaRepository;
    private $usuarioCarteraRepository;
    private $ticketRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        CausaRepository $causaRepository,
        CarteraRepository $carteraRepository,
        UsuarioEstrategiaRepository $usuarioEstrategiaRepository,
        UsuarioCarteraRepository $usuarioCarteraRepository,
        TicketRepository $ticketRepository
    ) {
        $this->usuarioCarteraRepository = $usuarioCarteraRepository;
        $this->ticketRepository = $ticketRepository;
        $this->entityManager = $entityManager;
        $this->causaRepository = $causaRepository;
        $this->carteraRepository = $carteraRepository;
        $this->usuarioEstrategiaRepository = $usuarioEstrategiaRepository;
    }

    /**
     * @return array|null ['cartera' => Cartera, 'usuario' => Usuario] o null si no hay match por servicio.
     */
    public function seleccionarPorServicio(Contrato $contrato, $materiaId, $cuentaId = null): ?array
    {
        $agenda = $contrato->getAgenda();
        if (null === $agenda || empty($materiaId)) {
            return null;
        }

        $requeridos = [];
        foreach ($this->causaRepository->findBy(['agenda' => $agenda, 'estado' => 1]) as $causa) {
            $materiaEstrategia = $causa->getMateriaEstrategia();
            if (null !== $materiaEstrategia && null !== $materiaEstrategia->getEstrategiaJuridica()) {
                $requeridos[$materiaEstrategia->getEstrategiaJuridica()->getId()] = true;
            }
        }
        $requeridos = array_keys($requeridos);
        if (empty($requeridos)) {
            return null;
        }

        $usuarioIds = $this->usuarioEstrategiaRepository->findUsuarioIdsQueAtienden($requeridos);
        $candidatas = $this->carteraRepository->findCandidatasPorUsuarios($usuarioIds, $materiaId, $cuentaId);
        if (empty($candidatas)) {
            return null;
        }

        $cartera = null;
        foreach ($candidatas as $candidata) {
            if (!$candidata->getUtilizado()) {
                $cartera = $candidata;
                break;
            }
        }
        if (null === $cartera) {
            //todas las candidatas ya se usaron: se reinicia solo su ciclo.
            foreach ($candidatas as $candidata) {
                $candidata->setUtilizado(false);
            }
            $cartera = $candidatas[0];
        }
        $cartera->setUtilizado(true);

        $usuario = null;
        foreach ($cartera->getUsuarioCarteras() as $usuarioCartera) {
            if (in_array($usuarioCartera->getUsuario()->getId(), $usuarioIds, true)) {
                $usuario = $usuarioCartera->getUsuario();
                break;
            }
        }
        if (null === $usuario) {
            return null;
        }

        $this->entityManager->flush();

        return ['cartera' => $cartera, 'usuario' => $usuario];
    }

    /**
     * Asigna tramitador y cartera al contrato: primero por servicio (seleccionarPorServicio) y, si no hay match,
     * por el round-robin de carteras de la materia/cuenta (misma logica que ContratoController::edit).
     * Debe llamarse con las causas ya persistidas. Devuelve la cartera asignada o null si no hubo ninguna.
     */
    public function asignarContrato(Contrato $contrato, $materiaId, $cuentaId): ?Cartera
    {
        $seleccion = $this->seleccionarPorServicio($contrato, $materiaId, $cuentaId);
        if (null !== $seleccion) {
            $cartera = $seleccion['cartera'];
            $contrato->setTramitador($seleccion['usuario']);
        } else {
            $cartera = $this->carteraRepository->findPrimerDisponible($materiaId, $cuentaId);
            if (null === $cartera) {
                // todas usadas: se reinicia el ciclo y se vuelve a buscar
                foreach ($this->carteraRepository->findCarterasDisponibles($materiaId, $cuentaId) as $c) {
                    $c->setUtilizado(false);
                }
                $this->entityManager->flush();
                $cartera = $this->carteraRepository->findPrimerDisponible($materiaId, $cuentaId);
            }
            if (null === $cartera) {
                return null;
            }
            $cartera->setUtilizado(true);
            foreach ($this->usuarioCarteraRepository->findBy(['cartera' => $cartera]) as $usuarioCartera) {
                $contrato->setTramitador($usuarioCartera->getUsuario());
            }
        }
        $contrato->setCartera($cartera);
        $contrato->setCarteraOrden($cartera->getNombre());
        $this->entityManager->flush();

        return $cartera;
    }

    /**
     * Pasa al tramitador actual del contrato los tickets abiertos (estado 2, destino 7) de otro encargado,
     * dejando historial (igual que ContratoController::cartera).
     */
    public function reasignarTickets(Contrato $contrato, Usuario $reasignadoPor, string $motivo, ?Cartera $cartera): int
    {
        $tramitador = $contrato->getTramitador();
        if (null === $tramitador) {
            return 0;
        }
        $n = 0;
        foreach ($this->ticketRepository->findBy(['contrato' => $contrato, 'estado' => 2, 'destino' => 7]) as $ticket) {
            $anterior = $ticket->getEncargado();
            if (null !== $anterior && $anterior->getId() === $tramitador->getId()) {
                continue;
            }
            $ticket->setEncargado($tramitador);

            $historial = new TicketHistorial();
            $historial->setTicket($ticket);
            $historial->setFecha(new \DateTime());
            $historial->setEstado($ticket->getEstado());
            $historial->setUsuarioRegistro($tramitador);
            $historial->setObservacion(
                htmlspecialchars($motivo, ENT_QUOTES)
                . "<br><br><div class='row'><div class='col-12 col-xl-6'><strong>ReasignadoPor</strong>:</div><div class='col-12 col-xl-6'>" . htmlspecialchars((string) $reasignadoPor->getNombre(), ENT_QUOTES) . '</div></div>'
                . ($cartera ? "<div class='row'><div class='col-12 col-xl-6'><strong>Cartera</strong>:</div><div class='col-12 col-xl-6'>" . htmlspecialchars((string) $cartera->getNombre(), ENT_QUOTES) . '</div></div>' : '')
                . "<div class='row'><div class='col-12 col-xl-6'><strong>TramitadorAnterior</strong>:</div><div class='col-12 col-xl-6'>" . htmlspecialchars((string) ($anterior ? $anterior->getNombre() : ''), ENT_QUOTES) . '</div></div>'
            );
            $this->entityManager->persist($historial);
            ++$n;
        }
        $this->entityManager->flush();

        return $n;
    }
}
