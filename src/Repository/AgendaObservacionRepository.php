<?php

namespace App\Repository;

use App\Entity\AgendaObservacion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method AgendaObservacion|null find($id, $lockMode = null, $lockVersion = null)
 * @method AgendaObservacion|null findOneBy(array $criteria, array $orderBy = null)
 * @method AgendaObservacion[]    findAll()
 * @method AgendaObservacion[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AgendaObservacionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AgendaObservacion::class);
    }

    public function findByAgendados(array $criterio,
                                    array $groupBy=null,
                                    array $joins=null, 
                                    $limit = null, 
                                    $offset = null,
                                    array $criterioAvanzado=null ){

        $query=$this->createQueryBuilder('a')
        ->select(array('a','count(a.abogadoDestino) as agendados'));

        foreach ($criterio as $campo => $valor) {
            $query->andWhere('a.'.$campo.' = '.$valor);
        }

        //$query->addGroupBy('p.id');
        //var_dump($groupBy);
        if($groupBy !== null){
            foreach ($groupBy as $group) {
                $query->addGroupBy('a.'.$group);
            }
        }


        foreach ($criterioAvanzado as $criavanzado) {
            $query->andWhere($criavanzado[0]." ".$criavanzado[1]." ".$criavanzado[2]);
        }

        return $query
            ->getQuery()
            ->getResult()
        ;
    }


    /**
     * Resumen por abogado destino (status 5) en UNA consulta:
     * agendados = observaciones, prospectos = agendas distintas.
     * Filas: [0 => Usuario, 'agendados' => n, 'prospectos' => n]. $fin exclusivo.
     */
    public function findResumenAgendadosPorAbogado(\DateTimeInterface $inicio, \DateTimeInterface $finExclusivo): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('IDENTITY(a.abogadoDestino) AS abogadoId', 'COUNT(a.id) AS agendados', 'COUNT(DISTINCT a.agenda) AS prospectos')
            ->andWhere('a.status = 5')
            ->andWhere('a.abogadoDestino IS NOT NULL')
            ->andWhere('a.fechaRegistro >= :ini AND a.fechaRegistro < :fin')
            ->setParameter('ini', $inicio)
            ->setParameter('fin', $finExclusivo)
            ->groupBy('a.abogadoDestino')
            ->getQuery()
            ->getArrayResult();

        if (!$rows) {
            return [];
        }

        // Una sola consulta para cargar los usuarios
        $usuarios = [];
        foreach ($this->_em->getRepository(\App\Entity\Usuario::class)
                      ->findBy(['id' => array_column($rows, 'abogadoId')]) as $u) {
            $usuarios[$u->getId()] = $u;
        }

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                0 => $usuarios[$r['abogadoId']] ?? null,
                'agendados' => $r['agendados'],
                'prospectos' => $r['prospectos'],
            ];
        }
        return $out;
    }

    /** Totales del periodo: [agendados, prospectos(agendas distintas)]. $fin exclusivo. */
    public function totalesAgendados(\DateTimeInterface $inicio, \DateTimeInterface $finExclusivo): array
    {
        $r = $this->createQueryBuilder('a')
            ->select('COUNT(a.id) AS agendados', 'COUNT(DISTINCT a.agenda) AS prospectos')
            ->andWhere('a.status = 5')
            ->andWhere('a.abogadoDestino IS NOT NULL')
            ->andWhere('a.fechaRegistro >= :ini AND a.fechaRegistro < :fin')
            ->setParameter('ini', $inicio)
            ->setParameter('fin', $finExclusivo)
            ->getQuery()
            ->getSingleResult();

        return ['agendados' => (int) $r['agendados'], 'prospectos' => (int) $r['prospectos']];
    }

    public function findByNocalifica(array $criterio,

                                    $limit = null, 
                                    $offset = null,
                                    array $criterioAvanzado=null ){

        $query=$this->createQueryBuilder('a')
        ->select(array('a','sbt.nombre as nombre','sbt.color as color','count(a.id) as cantidad'))
        ->join('a.subStatus','sbt');
        foreach ($criterio as $campo => $valor) {
            $query->andWhere('a.'.$campo.' = '.$valor);
        }

        //$query->addGroupBy('p.id');
        //var_dump($groupBy);


        foreach ($criterioAvanzado as $criavanzado) {
            $query->andWhere($criavanzado[0]." ".$criavanzado[1]." ".$criavanzado[2]);
        }

        $query->addGroupBy('sbt.id');
        return $query
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByNocalificaSubStatusNulls(array $criterio,

                                    $limit = null, 
                                    $offset = null,
                                    array $criterioAvanzado=null ){

        $query=$this->createQueryBuilder('a')
        ->select(array('a',"'S/S' as nombre","'000000' as color",'count(a.id) as cantidad'))

        ->andWhere("a.subStatus is null");

        foreach ($criterio as $campo => $valor) {
            $query->andWhere('a.'.$campo.' = '.$valor);
        }

        //$query->addGroupBy('p.id');
        //var_dump($groupBy);


        foreach ($criterioAvanzado as $criavanzado) {
            $query->andWhere($criavanzado[0]." ".$criavanzado[1]." ".$criavanzado[2]);
        }


        return $query
            ->getQuery()
            ->getResult()
        ;
    }



    // /**
    //  * @return AgendaObservacion[] Returns an array of AgendaObservacion objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('a.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?AgendaObservacion
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
