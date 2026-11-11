<?php

namespace App\Repository;

use App\Entity\UsuarioEstrategia;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method UsuarioEstrategia|null find($id, $lockMode = null, $lockVersion = null)
 * @method UsuarioEstrategia|null findOneBy(array $criteria, array $orderBy = null)
 * @method UsuarioEstrategia[]    findAll()
 * @method UsuarioEstrategia[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UsuarioEstrategiaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UsuarioEstrategia::class);
    }

    /**
     * Ids de los tramitadores activos que atienden todos los servicios indicados.
     *
     * @param int[] $estrategiaIds
     * @return int[]
     */
    public function findUsuarioIdsQueAtienden(array $estrategiaIds): array
    {
        if (empty($estrategiaIds)) {
            return [];
        }

        $filas = $this->createQueryBuilder('ue')
            ->select('IDENTITY(ue.usuario) AS usuario_id')
            ->join('ue.usuario', 'u')
            ->andWhere('u.estado = 1')
            ->andWhere('u.usuarioTipo = 7')
            ->andWhere('ue.estrategiaJuridica IN (:estrategias)')
            ->setParameter('estrategias', $estrategiaIds)
            ->groupBy('ue.usuario')
            ->having('COUNT(DISTINCT ue.estrategiaJuridica) = :total')
            ->setParameter('total', count($estrategiaIds))
            ->getQuery()
            ->getScalarResult();

        return array_map('intval', array_column($filas, 'usuario_id'));
    }
}
