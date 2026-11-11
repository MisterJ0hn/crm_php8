<?php

namespace App\Service;

use App\Entity\Contrato;
use App\Repository\CarteraRepository;
use App\Repository\CausaRepository;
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

    public function __construct(
        EntityManagerInterface $entityManager,
        CausaRepository $causaRepository,
        CarteraRepository $carteraRepository,
        UsuarioEstrategiaRepository $usuarioEstrategiaRepository
    ) {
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
}
