<?php

namespace App\Repository;

use App\Entity\AgendaObservacion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Expr\Join;

/**
 * @method AgendaObservacion|null find($id, $lockMode = null, $lockVersion = null)
 * @method AgendaObservacion|null findOneBy(array $criteria, array $orderBy = null)
 * @method AgendaObservacion[]    findAll()
 * @method AgendaObservacion[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ReporteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AgendaObservacion::class);
    }
    /**
      * @return AgendaObservacion[] Returns an array of Reporte objects
    */

    public function findByGestionReporte($usuario=null,$empresa=null,$perfil=null,$status=null,$empleado=null,$esAbogado=null, $otros=null)
    {
        $query=$this->createQueryBuilder('a')
        ->join('a.usuarioRegistro','u')
        ->join('u.usuarioTipo','ut');

        if(null!==$perfil){
            $query->andWhere('ut.id='.$perfil);
        }

        if(null !== $usuario){
            $query->andWhere('u.id='.$usuario);
        }

        if(null !== $otros){
            $query->andWhere($otros);
        }


        /**if($status == '7' or $status == '14' or $status == '7,14' ){
            $query->select(array('a','u','count(u.id) as valor','sum(con.MontoContrato) as monto'));
            $query->join('a.contrato','con');
        }else{
            $query->select(array('a','u','count(u.id) as valor'));
        }


        if($esAbogado==1){
            $query->join('a.abogado','u');
        }else{
            $query->join('a.agendador','u');
        }


        if(!is_null($status)){
                $query->andWhere('a.status in ('.$status.')');

        }
        if(!is_null($empresa)){
            $query->join('a.cuenta','c');
            $query->andWhere('c.empresa = '.$empresa);
        }
        switch($esAbogado){
            case 1:
                if(!is_null($usuario)){
                    $query->andWhere('a.abogado = '.$usuario);
                }else{
                    $query->andWhere('a.abogado is not null ');
                }
            break;
            case 0:
                if(!is_null($usuario)){
                    $query->andWhere('a.agendador = '.$usuario);
                }
                //$query->andWhere('(a.abogado is null or a.status in (4,6,7,8))');
            break;
            default:
                if(!is_null($usuario)){
                    $query->andWhere('a.agendador = '.$usuario);
                }
            break;

        }

        if(!is_null($perfil)){
            $query->andWhere('a.cuenta = '.$perfil);
        }
        if(!is_null($filtro)){ 
            $query->andWhere("(u.nombre like '%$filtro%')")
         ;

        }
        if(!is_null($otros)){ 
            $query->andWhere($otros)
         ;

        }
        $query->addGroupBy('u.id');*/

        return $query->getQuery()
            ->getResult();

    }

    public function findByGestionReporteCountAgendas($usuario=null,$empresa=null,$perfil=null,$status=null,$empleado=null,$esAbogado=null, $otros=null)
    {
        $query=$this->createQueryBuilder('a')
        ->select(array('a','count(ag.id) as valor'))
        ->join('a.usuarioRegistro','u')
        ->join('u.usuarioTipo','ut')
        ->join('a.agenda','ag');

        if(null!==$perfil){
            $query->andWhere('ut.id='.$perfil);
        }

        if(null !== $usuario){
            $query->andWhere('u.id='.$usuario);
        }

        if(null !== $otros){
            $query->andWhere($otros);
        }


        /**if($status == '7' or $status == '14' or $status == '7,14' ){
            $query->select(array('a','u','count(u.id) as valor','sum(con.MontoContrato) as monto'));
            $query->join('a.contrato','con');
        }else{
            $query->select(array('a','u','count(u.id) as valor'));
        }


        if($esAbogado==1){
            $query->join('a.abogado','u');
        }else{
            $query->join('a.agendador','u');
        }


        if(!is_null($status)){
                $query->andWhere('a.status in ('.$status.')');

        }
        if(!is_null($empresa)){
            $query->join('a.cuenta','c');
            $query->andWhere('c.empresa = '.$empresa);
        }
        switch($esAbogado){
            case 1:
                if(!is_null($usuario)){
                    $query->andWhere('a.abogado = '.$usuario);
                }else{
                    $query->andWhere('a.abogado is not null ');
                }
            break;
            case 0:
                if(!is_null($usuario)){
                    $query->andWhere('a.agendador = '.$usuario);
                }
                //$query->andWhere('(a.abogado is null or a.status in (4,6,7,8))');
            break;
            default:
                if(!is_null($usuario)){
                    $query->andWhere('a.agendador = '.$usuario);
                }
            break;

        }

        if(!is_null($perfil)){
            $query->andWhere('a.cuenta = '.$perfil);
        }
        if(!is_null($filtro)){ 
            $query->andWhere("(u.nombre like '%$filtro%')")
         ;

        }
        if(!is_null($otros)){ 
            $query->andWhere($otros)
         ;

        }*/
        $query->addGroupBy('ag.id');

        return $query->getQuery()
        ->getResult();

    }

    public function findByGestionReporteCountGestiones($usuario=null,$empresa=null,$perfil=null,$status=null,$empleado=null,$esAbogado=null, $otros=null)
    {
        $query=$this->createQueryBuilder('a')
        ->select(array('a','count(a.id) as valor'))
        ->join('a.usuarioRegistro','u')
        ->join('u.usuarioTipo','ut');

        if(null!==$perfil){
            $query->andWhere('ut.id='.$perfil);
        }

        if(null !== $usuario){
            $query->andWhere('u.id='.$usuario);
        }

        if(null !== $otros){
            $query->andWhere($otros);
        }


        /**if($status == '7' or $status == '14' or $status == '7,14' ){
            $query->select(array('a','u','count(u.id) as valor','sum(con.MontoContrato) as monto'));
            $query->join('a.contrato','con');
        }else{
            $query->select(array('a','u','count(u.id) as valor'));
        }


        if($esAbogado==1){
            $query->join('a.abogado','u');
        }else{
            $query->join('a.agendador','u');
        }


        if(!is_null($status)){
                $query->andWhere('a.status in ('.$status.')');

        }
        if(!is_null($empresa)){
            $query->join('a.cuenta','c');
            $query->andWhere('c.empresa = '.$empresa);
        }
        switch($esAbogado){
            case 1:
                if(!is_null($usuario)){
                    $query->andWhere('a.abogado = '.$usuario);
                }else{
                    $query->andWhere('a.abogado is not null ');
                }
            break;
            case 0:
                if(!is_null($usuario)){
                    $query->andWhere('a.agendador = '.$usuario);
                }
                //$query->andWhere('(a.abogado is null or a.status in (4,6,7,8))');
            break;
            default:
                if(!is_null($usuario)){
                    $query->andWhere('a.agendador = '.$usuario);
                }
            break;

        }

        if(!is_null($perfil)){
            $query->andWhere('a.cuenta = '.$perfil);
        }
        if(!is_null($filtro)){ 
            $query->andWhere("(u.nombre like '%$filtro%')")
         ;

        }
        if(!is_null($otros)){ 
            $query->andWhere($otros)
         ;

        }
        $query->addGroupBy('u.id');*/

        return $query->getQuery()
             ->getOneOrNullResult();

    }

    /**
     * Listado de agendamientos (una fila por cada agenda_observacion con status 5
     * y abogado_destino). "nuevo_abogado" es el cerrador de la siguiente
     * observacion status 5 del mismo lead (a quien se le reasigno despues).
     *
     * @return array<int,array<string,mixed>>
     */
    public function findAsignados($empresa, $abogado = null, $desde = null, $hasta = null,$folio=null)
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "SELECT
                    a.id      AS agendaId,
                    abd.nombre        AS abogado,
                    a.fecha_asignado AS fecha_asignado,
                    ao3.fecha_registro AS fecha_reagendado,
                    u.nombre as usuario_registro,
                    a.nombre_cliente AS nombre_cliente,
                    ags.nombre        AS estado_agenda,
                    ao3.desde_panel_abogado AS desde_panel_abogado,
                    case when (select count(*) from agenda_observacion ao2 where ao2.agenda_id = a.id and ao2.status_id = 5) > 1 then
                        'Reagendado'
                    else 'Agendado' end as estado_inicial

                FROM agenda a

                    JOIN (
                        SELECT ao.agenda_id, ao.fecha_registro, ao.usuario_registro_id, ao.desde_panel_abogado
                        FROM agenda_observacion ao
                        WHERE ao.status_id = 5
                        AND ao.fecha_registro = (
                            SELECT MAX(ao2.fecha_registro)
                            FROM agenda_observacion ao2
                            WHERE ao2.agenda_id = ao.agenda_id
                                AND ao2.status_id = 5
                        )
                    ) AS ao3 ON a.id = ao3.agenda_id

                JOIN usuario abd       ON abd.id = a.abogado_id
                join usuario u on u.id = ao3.usuario_registro_id
                JOIN agenda_status ags ON ags.id = a.status_id
                JOIN cuenta cu         ON cu.id = a.cuenta_id AND cu.empresa_id = :empresa
                WHERE a.abogado_id IS NOT NULL
                  and a.fecha_asignado is not null
                  ";



        $params = [
            'empresa' => $empresa           
        ];
        if ("" !== $folio && null !== $folio) {
            $sql .= " AND a.id = :folio";
            $params['folio'] = $folio;
        }
        if (null !== $desde && null !== $hasta) {
            $sql .= " AND a.fecha_asignado BETWEEN :desde AND :hasta";
            $params['desde'] = $desde;
            $params['hasta'] = $hasta;
        }
        if (null !== $abogado) {
            $sql .= " AND a.abogado_id = :abogado";
            $params['abogado'] = $abogado;
        }

        $sql .= " ORDER BY a.id ASC, ao3.fecha_registro ASC";

        $filas = $conn->fetchAllAssociative($sql, $params);

        // nombre_cliente está cifrado en la base (SQL crudo no pasa por EncryptedStringType)
        foreach ($filas as &$fila) {
            $fila['nombre_cliente'] = \App\Security\Cifrado::decrypt($fila['nombre_cliente']);
        }
        unset($fila);

        return $filas;
    }

    /**
      * @return Reportes[] Returns an array of Reportes objects
    */

    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('r.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?Reportes
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
