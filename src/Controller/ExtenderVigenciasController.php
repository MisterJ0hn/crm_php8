<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/extender_vigencias')]
class ExtenderVigenciasController extends BaseController
{
    #[Route(path: '/', name: 'extender_vigencias_index', methods: ['GET', 'POST'])]
    public function index(): Response
    {
        return $this->render('extender_vigencias/index.html.twig', [
            'controller_name' => 'ExtenderVigenciasController',
        ]);
    }
}
