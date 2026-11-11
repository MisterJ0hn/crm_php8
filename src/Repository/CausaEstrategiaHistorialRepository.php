<?php

namespace App\Repository;

use App\Entity\CausaEstrategiaHistorial;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CausaEstrategiaHistorial>
 *
 * @method CausaEstrategiaHistorial|null find($id, $lockMode = null, $lockVersion = null)
 * @method CausaEstrategiaHistorial|null findOneBy(array $criteria, array $orderBy = null)
 * @method CausaEstrategiaHistorial[]    findAll()
 * @method CausaEstrategiaHistorial[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CausaEstrategiaHistorialRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CausaEstrategiaHistorial::class);
    }
}
