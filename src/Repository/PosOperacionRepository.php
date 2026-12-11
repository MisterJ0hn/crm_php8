<?php

namespace App\Repository;

use App\Entity\PosDispositivo;
use App\Entity\PosOperacion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PosOperacionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PosOperacion::class);
    }

    /** Operación aún no final en ese POS (el POS rechaza cobros nuevos mientras tenga una pendiente). */
    public function pendienteEnPos(PosDispositivo $pos): ?PosOperacion
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.posDispositivo = :p')
            ->andWhere('o.status NOT IN (:finales)')
            ->setParameter('p', $pos)
            ->setParameter('finales', PosOperacion::FINALES)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
