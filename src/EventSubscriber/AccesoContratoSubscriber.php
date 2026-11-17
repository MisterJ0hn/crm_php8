<?php

namespace App\EventSubscriber;

use App\Entity\Agenda;
use App\Entity\Causa;
use App\Entity\Contrato;
use App\Entity\ContratoRol;
use App\Entity\Ticket;
use App\Entity\Usuario;
use App\Security\Voter\TicketAccesoVoter;
use App\Security\Voter\ContratoAccesoVoter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Cubre todas las rutas /{id}: si el controlador recibe un Contrato, Agenda,
 * Causa o ContratoRol (resuelto por el ParamConverter/ValueResolver), valida
 * que el usuario tenga acceso a ese registro antes de ejecutar la accion.
 */
class AccesoContratoSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
        private TokenStorageInterface $tokenStorage
    )
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER_ARGUMENTS => 'onControllerArguments'];
    }

    public function onControllerArguments(ControllerArgumentsEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        // Rutas publicas / sin sesion: las gestiona el firewall, no este control
        $token = $this->tokenStorage->getToken();
        if (!$token || !$token->getUser() instanceof Usuario) {
            return;
        }

        // En el modulo de tickets cualquier usuario puede crear tickets sobre
        // contratos ajenos: ahi no se exige asignacion del contrato (el acceso
        // al Ticket en si se valida con TicketAccesoVoter).
        $controller = (string) $event->getRequest()->attributes->get('_controller');
        $esTicket = str_starts_with($controller, 'App\\Controller\\TicketController::');

        foreach ($event->getArguments() as $arg) {
            if ($arg instanceof Ticket
                && !$this->authorizationChecker->isGranted(TicketAccesoVoter::ACCESO, $arg)) {
                throw new AccessDeniedException('No tiene acceso a este ticket.');
            }
            if ($esTicket && $arg instanceof Contrato) {
                continue;
            }
            if ($arg instanceof Contrato || $arg instanceof Agenda
                || $arg instanceof Causa || $arg instanceof ContratoRol) {
                if (!$this->authorizationChecker->isGranted(ContratoAccesoVoter::ACCESO, $arg)) {
                    throw new AccessDeniedException('No tiene acceso a este registro.');
                }
            }
        }
    }
}
