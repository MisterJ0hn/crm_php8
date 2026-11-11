<?php

namespace App\Repository;

use App\Entity\ApiLlamadoResultadista;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ApiLlamadoResultadistaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiLlamadoResultadista::class);
    }
}
