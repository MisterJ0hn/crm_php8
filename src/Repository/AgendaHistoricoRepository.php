<?php
namespace App\Repository;

use App\Entity\AgendaHistorico;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AgendaHistorico|null find($id, $lockMode = null, $lockVersion = null)
 * @method AgendaHistorico|null findOneBy(array $criteria, array $orderBy = null)
 * @method AgendaHistorico[]    findAll()
 * @method AgendaHistorico[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AgendaHistoricoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AgendaHistorico::class);
    }
}
