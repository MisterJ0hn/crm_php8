<?php

namespace App\Controller;

use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * Base de los controladores. Mantiene los atajos $this->getDoctrine() y
 * $this->container->get('doctrine'), eliminados de AbstractController en Symfony 6.
 */
abstract class BaseController extends AbstractController
{
    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [
            'doctrine' => '?'.ManagerRegistry::class,
        ];
    }

    protected function getDoctrine(): ManagerRegistry
    {
        return $this->container->get('doctrine');
    }
}
