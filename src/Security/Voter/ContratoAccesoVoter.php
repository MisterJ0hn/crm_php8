<?php

namespace App\Security\Voter;

use App\Entity\Agenda;
use App\Entity\Causa;
use App\Entity\Contrato;
use App\Entity\ContratoRol;
use App\Entity\Usuario;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Control de acceso por registro (contrato / agenda / causa / rol).
 *
 * Restringe a los usuarios que en los listados solo ven lo asignado:
 *  - 5 Agendador  : agenda.agendador == usuario
 *  - 6 Cerrador   : agenda.abogado   == usuario
 *  - 7 Tramitador : contrato.tramitador == usuario
 *  - 4 Consultor  : contrato.grupo esta entre los grupos del usuario (usuarioGrupos)
 *  - 12 Cobrador  : contrato.idLote esta entre los lotes ACTUALES del usuario
 *                   y el contrato pertenece a la empresa actual.
 * El resto de tipos (1, 3, 8, 10, 11, 13, 14, ...) no se restringe aqui:
 * conservan el comportamiento actual.
 */
class ContratoAccesoVoter extends Voter
{
    public const ACCESO = 'ACCESO_CONTRATO';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESO
            && ($subject instanceof Contrato
                || $subject instanceof Agenda
                || $subject instanceof Causa
                || $subject instanceof ContratoRol);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Usuario) {
            return false;
        }

        $tipo = $user->getUsuarioTipo() ? (int) $user->getUsuarioTipo()->getId() : 0;
        if (!in_array($tipo, [4, 5, 6, 7, 12], true)) {
            return true;
        }

        [$agenda, $contrato] = $this->resolver($subject);

        switch ($tipo) {
            case 4:
                // Consultor: contrato de uno de sus grupos y de su empresa actual
                $cuenta4 = $agenda ? $agenda->getCuenta() : null;
                if ($contrato === null || $contrato->getGrupo() === null
                    || !$cuenta4 || !$cuenta4->getEmpresa()
                    || (int) $cuenta4->getEmpresa()->getId() !== (int) $user->getEmpresaActual()) {
                    return false;
                }
                foreach ($user->getUsuarioGrupos() as $ug) {
                    if ($ug->getGrupo() && $ug->getGrupo()->getId() === $contrato->getGrupo()->getId()) {
                        return true;
                    }
                }
                return false;

            case 5:
                return $agenda !== null
                    && $agenda->getAgendador() !== null
                    && $agenda->getAgendador()->getId() === $user->getId();

            case 6:
                return $agenda !== null
                    && $agenda->getAbogado() !== null
                    && $agenda->getAbogado()->getId() === $user->getId();

            case 7:
                return $contrato !== null
                    && $contrato->getTramitador() !== null
                    && $contrato->getTramitador()->getId() === $user->getId();

            case 12:
                if ($contrato === null || $contrato->getIdLote() === null) {
                    return false;
                }
                // Misma empresa que el index del cobrador
                $cuenta = $agenda ? $agenda->getCuenta() : null;
                if (!$cuenta || !$cuenta->getEmpresa()
                    || (int) $cuenta->getEmpresa()->getId() !== (int) $user->getEmpresaActual()) {
                    return false;
                }
                // Lotes leidos de BD en cada request (asignacion dinamica)
                $loteId = $contrato->getIdLote()->getId();
                foreach ($user->getUsuarioLotes() as $usuarioLote) {
                    if ($usuarioLote->getLote() && $usuarioLote->getLote()->getId() === $loteId) {
                        return true;
                    }
                }
                return false;
        }

        return false;
    }

    /** @return array{0: ?Agenda, 1: ?Contrato} */
    private function resolver(mixed $subject): array
    {
        $agenda = null;
        $contrato = null;

        if ($subject instanceof Contrato) {
            $contrato = $subject;
            $agenda = $subject->getAgenda();
        } elseif ($subject instanceof Agenda) {
            $agenda = $subject;
            $contrato = $subject->getContrato();
        } elseif ($subject instanceof Causa) {
            $agenda = $subject->getAgenda();
            $contrato = $agenda ? $agenda->getContrato() : null;
        } elseif ($subject instanceof ContratoRol) {
            $contrato = $subject->getContrato();
            $agenda = $contrato ? $contrato->getAgenda() : null;
        }

        return [$agenda, $contrato];
    }
}
