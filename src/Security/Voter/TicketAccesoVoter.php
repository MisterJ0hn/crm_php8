<?php

namespace App\Security\Voter;

use App\Entity\Ticket;
use App\Entity\Usuario;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Acceso por registro a un Ticket. Replica las reglas del listado
 * (TicketController::index / TicketRepository::findByPers):
 *  - Siempre: el ticket debe ser de la empresa actual del usuario.
 *  - Tipos 1 y 8: ven todos los tickets de su empresa.
 *  - Tipo 3 (jefe): los suyos (origen/encargado), aquellos en cuyo historial intervino
 *    (p. ej. los reasignó) + los de encargados que no sean tipo 3 ni 1.
 *  - Resto de tipos: solo tickets donde son origen o encargado.
 */
class TicketAccesoVoter extends Voter
{
    public const ACCESO = 'ACCESO_TICKET';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESO && $subject instanceof Ticket;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Usuario) {
            return false;
        }

        /** @var Ticket $ticket */
        $ticket = $subject;

        if (!$ticket->getEmpresa()
            || (int) $ticket->getEmpresa()->getId() !== (int) $user->getEmpresaActual()) {
            return false;
        }

        $tipo = $user->getUsuarioTipo() ? (int) $user->getUsuarioTipo()->getId() : 0;
        if ($tipo === 1 || $tipo === 8) {
            return true;
        }

        $uid = $user->getId();
        $esOrigen = $ticket->getOrigen() && $ticket->getOrigen()->getId() === $uid;
        $esEncargado = $ticket->getEncargado() && $ticket->getEncargado()->getId() === $uid;
        if ($esOrigen || $esEncargado) {
            return true;
        }

        if ($tipo === 3) {
            // Un jefe que intervino en el ticket (p. ej. lo reasignó) conserva el acceso.
            foreach ($ticket->getTicketHistorials() as $h) {
                $reg = $h->getUsuarioRegistro();
                if ($reg && $reg->getId() === $uid) {
                    return true;
                }
            }
            $enc = $ticket->getEncargado();
            $tipoEnc = ($enc && $enc->getUsuarioTipo()) ? (int) $enc->getUsuarioTipo()->getId() : 0;
            return $tipoEnc !== 3 && $tipoEnc !== 1;
        }

        return false;
    }
}
