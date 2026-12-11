<?php

namespace App\Controller;

use App\Entity\PosDispositivo;
use App\Repository\EmpresaRepository;
use App\Repository\PosDispositivoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/** Administración de los terminales POS (serial Virtualpos) de la empresa activa. */
#[Route(path: '/pos_dispositivo')]
class PosDispositivoController extends BaseController
{
    #[Route(path: '/', name: 'pos_dispositivo_index', methods: ['GET', 'POST'])]
    public function index(Request $request, PosDispositivoRepository $repo, EntityManagerInterface $em, EmpresaRepository $empresaRepo): Response
    {
        $this->denyAccessUnlessGranted('create', 'pago');
        $empresa = $this->getUser()->getEmpresaActual();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('pos_dispositivo', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $nombre = trim((string) $request->request->get('nombre'));
            $serial = trim((string) $request->request->get('serial'));
            if ($nombre !== '' && $serial !== '') {
                $posDispositivo = new PosDispositivo();
                $posDispositivo->setNombre($nombre);
                $posDispositivo->setSerial($serial);
                $posDispositivo->setEmpresa($empresaRepo->find($empresa));
                $em->persist($posDispositivo);
                $em->flush();
                $this->addFlash('success', 'Dispositivo POS agregado');
            }

            return $this->redirectToRoute('pos_dispositivo_index');
        }

        return $this->render('pos_dispositivo/index.html.twig', [
            'dispositivos' => $repo->findBy(['empresa' => $empresa], ['nombre' => 'ASC']),
        ]);
    }

    #[Route(path: '/{id}/toggle', name: 'pos_dispositivo_toggle', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggle(PosDispositivo $pos, Request $request, EntityManagerInterface $em): RedirectResponse
    {
        $this->denyAccessUnlessGranted('create', 'pago');
        if (!$this->isCsrfTokenValid('pos_dispositivo', (string) $request->request->get('_token'))
            || $pos->getEmpresa()?->getId() !== $this->getUser()->getEmpresaActual()) {
            throw $this->createAccessDeniedException();
        }
        $pos->setEstado(!$pos->getEstado());
        $em->flush();

        return $this->redirectToRoute('pos_dispositivo_index');
    }
}
