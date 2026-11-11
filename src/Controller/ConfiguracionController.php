<?php

namespace App\Controller;

use App\Entity\Configuracion;
use App\Form\ConfiguracionType;
use App\Repository\ConfiguracionRepository;
use App\Repository\ModuloPerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/configuracion')]
class ConfiguracionController extends BaseController
{
    #[Route(path: '/', name: 'configuracion_index', methods: ['GET', 'POST'])]
    public function index(Request $request,ConfiguracionRepository $configuracionRepository,ModuloPerRepository $moduloPerRepository): Response
    {
        $this->denyAccessUnlessGranted('edit','configuracion');
        $user=$this->getUser();
        
        $pagina=$moduloPerRepository->findOneByName('configuracion',$user->getEmpresaActual());
        $configuracion=$configuracionRepository->find(1);
        $form = $this->createForm(ConfiguracionType::class, $configuracion);
        $form->add('accessToken');
        $form->add('verifyToken');
        $form->add('valorMulta');
        $form->add('maxDiasComision');
        $form->add('diasMorisidadVip');
        $form->add('morosidadPatIcono');
        $form->add('morosidadPatNombre');
        $form->add('diasMorosidadPat');
        $form->add('crmApiKey');
        $form->add('crmSecretKey');
        $form->add('soporteUrl');
        $form->add('soporteApiKey');
        $form->add('ftpHost');
        $form->add('ftpPuerto');
        $form->add('ftpUsuario');
        $form->add('ftpClave');
        $form->add('ftpDirectorio');
        $form->add('ftpSsl',CheckboxType::class,['required'=>false]);
        $form->add('ftpPasivo',CheckboxType::class,['required'=>false]);
        $form->add('ftpConsultorHost');
        $form->add('ftpConsultorPuerto');
        $form->add('ftpConsultorUsuario');
        $form->add('ftpConsultorClave');
        $form->add('ftpConsultorDirectorio');
        $form->add('ftpConsultorSsl',CheckboxType::class,['required'=>false]);
        $form->add('ftpConsultorPasivo',CheckboxType::class,['required'=>false]);
        $form->add('jornadaCerradorStart',TimeType::class,[
            'placeholder' => [
                'hour' => 'Hora', 'minute' => 'Minuto', 'second' => 'Segundo',
            ],
        ]);
        $form->add('jornadaCerradorEnd',TimeType::class,[
            'placeholder' => [
                'hour' => 'Hora', 'minute' => 'Minuto', 'second' => 'Segundo',
            ],
        ]);
        
        
        
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->getDoctrine()->getManager()->flush();

            return $this->redirectToRoute('configuracion_index');
        }

        return $this->render('configuracion/edit.html.twig', [
            'configuracion' => $configuracion,
            'pagina'=>$pagina->getNombre(),
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/new', name: 'configuracion_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $configuracion = new Configuracion();
        $form = $this->createForm(ConfiguracionType::class, $configuracion);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->persist($configuracion);
            $entityManager->flush();

            return $this->redirectToRoute('configuracion_index');
        }

        return $this->render('configuracion/new.html.twig', [
            'configuracion' => $configuracion,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'configuracion_show', methods: ['GET'])]
    public function show(Configuracion $configuracion): Response
    {
        return $this->render('configuracion/show.html.twig', [
            'configuracion' => $configuracion,
        ]);
    }

    #[Route(path: '/{id}/edit', name: 'configuracion_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Configuracion $configuracion,ModuloPerRepository $moduloPerRepository): Response
    {
        $this->denyAccessUnlessGranted('edit','configuracion');
        $user=$this->getUser();
        
        $pagina=$moduloPerRepository->findOneByName('configuracion',$user->getEmpresaActual());
        $form = $this->createForm(ConfiguracionType::class, $configuracion);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->getDoctrine()->getManager()->flush();

            return $this->redirectToRoute('configuracion_index');
        }

        return $this->render('configuracion/edit.html.twig', [
            'configuracion' => $configuracion,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'configuracion_delete', methods: ['DELETE'])]
    public function delete(Request $request, Configuracion $configuracion): Response
    {
        if ($this->isCsrfTokenValid('delete'.$configuracion->getId(), $request->request->get('_token'))) {
            $entityManager = $this->getDoctrine()->getManager();
            $entityManager->remove($configuracion);
            $entityManager->flush();
        }

        return $this->redirectToRoute('configuracion_index');
    }
}
