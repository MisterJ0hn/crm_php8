<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
#[Route(path: '/linea_tiempo')]
class LineaTiempoController extends BaseController
{
    #[Route(path: '/', name: 'linea_tiempo_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('linea_tiempo/index.html.twig', [
            'controller_name' => 'LineaTiempoController',
        ]);
    }

    #[Route(path: '/{id}/list', name: 'linea_tiempo_list', methods: ['GET'])]
     public function list(): Response
     {
        return $this->render("linea_tiempo/list.html.twig",[

        ]);
     }

}
