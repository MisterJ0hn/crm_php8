<?php

namespace App\Repository;

use App\Entity\PosDispositivo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PosDispositivoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PosDispositivo::class);
    }

    /** @return PosDispositivo[] */
    public function activosDeEmpresa($empresa): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.estado = 1')
            ->andWhere('p.empresa = :e')
            ->setParameter('e', $empresa)
            ->orderBy('p.nombre', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
