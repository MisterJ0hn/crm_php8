<?php

namespace App\Controller;

use App\Entity\Contrato;
use App\Entity\Importancia;
use App\Entity\ModuloPer;
use App\Entity\Ticket;
use App\Entity\TicketEstado;
use App\Entity\TicketHistorial;
use App\Entity\TicketTipo;
use App\Form\TicketType;
use App\Repository\ContratoRepository;
use App\Repository\CuentaRepository;
use App\Repository\EmpresaRepository;
use App\Repository\TicketEstadoRepository;
use App\Repository\TicketHistorialRepository;
use App\Repository\TicketRepository;
use App\Repository\TicketTipoSolicitudRepository;
use App\Repository\UsuarioCuentaRepository;
use App\Repository\UsuarioGrupoRepository;
use App\Repository\UsuarioRepository;
use App\Repository\UsuarioTipoRepository;
use App\Repository\EquipoTrabajoUsuarioRepository;
use App\Repository\VwCuotaPendienteRepository;
use Doctrine\ORM\EntityRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\HttpFoundation\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Nick\SecureSpreadsheet\Encrypt;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/ticket')]
class TicketController extends BaseController
{
    #[Route(path: '/', name: 'app_ticket_index', methods: ['GET'])]
    public function index(TicketRepository $ticketRepository,
                        PaginatorInterface $paginator,
                        Request $request,
                        UsuarioTipoRepository $usuarioTipoRepository,
                        CuentaRepository $cuentaRepository,
                        UsuarioCuentaRepository $usuarioCuentaRepository ,
                        UsuarioRepository $usuarioRepository                      
                        ): Response
    {
        $this->denyAccessUnlessGranted('view','ticket');
        $user=$this->getUser();

        $pagina=$this->getDoctrine()->getRepository(ModuloPer::class)->findOneByName('ticket',$user->getEmpresaActual());
        
        $perfiles = $usuarioTipoRepository->findBy([],['nombre'=>'Asc']);
        $statues='1';
        $statuesgroup="1,2,3,4";
        $status=null;
        $folio='';
        $compania="";
        $usuarioCuentas = $usuarioCuentaRepository->findBy(['usuario'=>$user->getId()]);
        $i=0;
        foreach($usuarioCuentas as $usuarioCuenta){

            $compania.=$usuarioCuenta->getCuenta()->getId();
            if($i<(count($usuarioCuentas)-1)){
                $compania.=",";
            }
            $i++;
        }
        $companias=null;
        $tipo_fecha=1;
        $origen=0;
        $perfil=0;
        $encargado=0;
        if(null !== $request->query->get('bFolio') && trim($request->query->get('bFolio'))!=''){
            $folio=$request->query->get('bFolio');
            $otros=" (c.folio= $folio or c.agenda=$folio)";

            $dateInicio=date('Y-m-d',mktime(0,0,0,date('m'),date('d'),date('Y'))-60*60*24*30);
            $dateFin=date('Y-m-d');
            $origen=3;
        }else{
           
            if(null !== $request->query->get('bStatus') && trim($request->query->get('bStatus')!='')){
                $status=$request->query->get('bStatus');
                $statues=$status;
                $statuesgroup=$status;
            }
            
            if(null !== $request->query->get('bCompania')&&$request->query->get('bCompania')!=0){
                $compania=$request->query->get('bCompania');
            }
           

            if(null !== $request->query->get('bFecha')){
                $aux_fecha=explode(" - ",$request->query->get('bFecha'));
                $dateInicio=$aux_fecha[0];
                $dateFin=$aux_fecha[1];
                $statues=$statuesgroup;
            }else{
                $dateInicio=date('Y-m-d',mktime(0,0,0,date('m'),date('d'),date('Y'))-60*60*24*30);
                $dateFin=date('Y-m-d');
            }
            if(null !== $request->query->get('bTipofecha') ){
                $tipo_fecha=$request->query->get('bTipofecha');
            }
            switch($tipo_fecha){
                case 0:
                    $fecha="t.fechaNuevo between '$dateInicio' and '$dateFin 23:59:59'" ;
                    $tipo_fecha_nombre="Creación";
                    break;
                case 1:
                    $fecha="t.fechaAsignado between '$dateInicio' and '$dateFin 23:59:59'" ;
                    $tipo_fecha_nombre="Pendiente";
                    break;
                case 2:
                    $fecha="t.fechaRespuesta between '$dateInicio' and '$dateFin 23:59:59'" ;
                    $tipo_fecha_nombre="Resuelto";
                    break;
                case 3:
                    $fecha="t.fechaCierre between '$dateInicio' and '$dateFin 23:59:59'" ;
                    $tipo_fecha_nombre="Cerrado";
                    break;
                default:
                    $fecha="t.fechaNuevo between '$dateInicio' and '$dateFin 23:59:59'" ;
                    $tipo_fecha_nombre="Creación";
                    break;
            }
            $fecha_rango = $dateInicio." - ".$dateFin;
            $otros=$fecha;

            if(null !== $request->query->get('bPerfil') && trim($request->query->get('bPerfil')!=0)){
                $perfil=$request->query->get('bPerfil');
                $otros.=" and t.destino = $perfil ";
            }
            if(null != $request->query->get('bEncargado') && trim($request->query->get('bEncargado')!=0))
            {
                $encargado = $request->query->get('bEncargado');
                $otros.=" and t.encargado = $encargado ";
            }
        }

        switch($user->getUsuarioTipo()->getId()){
            case 3:
                
                $query=$ticketRepository->findByPers($user->getId(),$user->getEmpresaActual(),$statuesgroup,3,$otros);
                $queryresumen=$ticketRepository->findByPersGroup($user->getId(),$user->getEmpresaActual(),$statuesgroup,null,3,$otros);
                $companias=$cuentaRepository->findByPers(null,$user->getEmpresaActual());
              
                break;                
            case 1:
            case 8:
                $origen=2;
                $query=$ticketRepository->findByPers($user->getId(),$user->getEmpresaActual(),$statuesgroup,2,$otros);
                $queryresumen=$ticketRepository->findByPersGroup(null,$user->getEmpresaActual(),$statuesgroup,null,2,$otros);
                $companias=$cuentaRepository->findByPers($user->getId(),$user->getEmpresaActual());
                break;
            default:
                
                $query=$ticketRepository->findByPers($user->getId(),$user->getEmpresaActual(),$statuesgroup,$origen,$otros);
                $queryresumen=$ticketRepository->findByPersGroup($user->getId(),$user->getEmpresaActual(),$statuesgroup,null,$origen,$otros);
                $companias=$cuentaRepository->findByPers($user->getId(),$user->getEmpresaActual());
                break;
        }

        $error_toast='';
        if(null !== $request->query->get('error_toast')){
            $error_toast=$request->query->get('error_toast');
        }
        if ($request->query->getBoolean('export')) {
            $encargado_nombre = 'Todos';
            if($encargado!=0){
                $usuario = $usuarioRepository->find($encargado);
                $encargado_nombre = $usuario->getNombre();
            }
            $perfil_nombre = 'Todos';
            if($perfil!=0){
                $perfil_obj = $usuarioTipoRepository->find($perfil);
                $perfil_nombre = $perfil_obj->getNombre();
            }
            return $this->exportarTicketsExcel($query, $tipo_fecha_nombre, $fecha_rango, $encargado_nombre, $perfil_nombre);
        }
        $tickets=$paginator->paginate(
            $query, /* query NOT result */
            $request->query->getInt('page', 1), /*page number*/
            20 /*limit per page*/,
            array('defaultSortFieldName' => 'id', 'defaultSortDirection' => 'desc'));
        return $this->render('ticket/index.html.twig', [
            'pagina'=>$pagina->getNombre(),
            'tickets' => $tickets,
            'error_toast'=>$error_toast,
            'bFolio'=>$folio,
            'companias'=>$companias,
            'bCompania'=>$compania,
            'dateInicio'=>$dateInicio,
            'dateFin'=>$dateFin,
            'status'=>$status,
            'statuesGroup'=>$statuesgroup,
            'resumenes'=>$queryresumen,
            'tipoFecha'=>$tipo_fecha,
            'origen'=>$origen,
            'perfiles'=>$perfiles,
            'bPerfil'=>$perfil,
            'bEncargado'=>$encargado,
            'TipoFiltro'=>'Tickets',
        ]);
    }

    /**
     * Genera el Excel con los mismos tickets de la búsqueda del index (sin paginar).
     * @param Ticket[] $tickets
     * @param string $tipo_fecha_nombre
     * @param string $fecha_rango
     * @param string $encargado
     * @param string $perfil
     */
    private function exportarTicketsExcel(array $tickets, string $tipo_fecha_nombre, string $fecha_rango, string $encargado, string $perfil): Response
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Tickets');
        $sheet->setCellValue("A1", "Perfil" );
        $sheet->setCellValue("A2", "Encargado" );
        $sheet->setCellValue("A3", "Tipo fecha" );
        $sheet->setCellValue("A4", "Rango de fechas" );

        $sheet->setCellValue("B1", $perfil );
        $sheet->setCellValue("B2", $encargado );
        $sheet->setCellValue("B3", $tipo_fecha_nombre );
        $sheet->setCellValue("B4", $fecha_rango );
        $headers = ['Folio', 'U. Origen', 'P. Origen', 'Destino', 'Encargado', 'U. Gestión', 'F. Resuelto', 'Categorización'];
        $sheet->fromArray($headers, null, 'A5');

        $fmt = static fn (?\DateTimeInterface $d): string => $d ? $d->format('Y-m-d H:i') : '';
        $row = 6;
        foreach ($tickets as $ticket) {
            $origen = $ticket->getOrigen();
            $sheet->fromArray([
                $ticket->getContrato() ? $ticket->getContrato()->getFolio() : '',
                $origen ? $origen->getNombre() : '',
                $origen && $origen->getUsuarioTipo() ? $origen->getUsuarioTipo()->getNombre() : '',
                $ticket->getDestino() ? $ticket->getDestino()->getNombre() : '',
                $ticket->getEncargado() ? $ticket->getEncargado()->getNombre() : '',
                $fmt($ticket->getFechaUltimaGestion()),
                $fmt($ticket->getFechaRespuesta()),
                $ticket->getImportancia() ? trim(strip_tags((string) $ticket->getImportancia()->getCategorizacion())) : '',
            ], null, 'A' . $row);
            $row++;
        }

        
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('H')->setWidth(60);

        $fileName = 'tickets_' . date('Ymd_His') . '.xlsx';
        $tmpPlano = tempnam(sys_get_temp_dir(), 'tk_');
        $tmpProtegido = tempnam(sys_get_temp_dir(), 'tkp_');
        (new Xlsx($spreadsheet))->save($tmpPlano);

        (new Encrypt())
            ->input($tmpPlano)
            ->password('U1JuYO5a8yKd00')
            ->output($tmpProtegido);
        @unlink($tmpPlano);

        $response = $this->file($tmpProtegido, $fileName, ResponseHeaderBag::DISPOSITION_ATTACHMENT);
        $response->deleteFileAfterSend(true);
        return $response;
    }

    #[Route(path: '/search', name: 'app_ticket_search', methods: ['GET', 'POST'])]
    public function search(Request $request, 
                            ContratoRepository $contratoRepository, 
                            TicketRepository $ticketRepository, 
                            UsuarioGrupoRepository $usuarioGrupoRepository,
                            TicketTipoSolicitudRepository $ticketTipoSolicitudRepository): Response
    {

        $this->denyAccessUnlessGranted('create','ticket');
        $user=$this->getUser();
        $ticket=null;
        $contratos=null;
        $contrato=null;
        $tipoSolicitud=null;
        $error="";
        $pagina=$this->getDoctrine()->getRepository(ModuloPer::class)->findOneByName('ticket_new',$user->getEmpresaActual());
        
        $tipoSolicitudes = $ticketTipoSolicitudRepository->findAll();   
        $folio = $request->request->get('txtFolio');
        $nombrerut = $request->request->get('txtNombreRut');
        
        $tipoSolicitud=$request->request->get("hdTipoSolicitud",null);
        
        $usuarioReporte="";
        if($folio!=''){
            
            $contrato=$contratoRepository->findOneBy(['folio'=>$folio]);
            $ticket=$ticketRepository->findAbierto($folio);
            if($contrato){
                $usuarioGrupo = $usuarioGrupoRepository->findOneBy(['grupo'=>$contrato->getGrupo()]);

                if($usuarioGrupo->getUsuario() != null){
                    $usuarioReporte=$usuarioGrupo->getUsuario()->getNombre();
                }else{
                    $error='<div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <h5><i class="icon fas fa-ban"></i> Error!!</h5>
                    No hay usuario asignado al grupo ('.$contrato->getGrupo().')de este contrato
                    </div>';
                    $contrato = null;
                }
            }
      
            if($ticket){
                
            }else{
                

                //if($contrato)
                    //return $this->redirectToRoute('app_ticket_new',['id'=>$contrato->getId()]);

            }
        }else{

            if($nombrerut!=''){

                $contratos = $contratoRepository->findNombreRut($nombrerut);
            }
        }
        
        
        return $this->render('ticket/search.html.twig', [
            'pagina'=>$pagina->getNombre(),
            'tickets'=>$ticket,
            'contratos'=>$contratos,
            'contrato'=>$contrato,
            'usuarioReporte'=>$usuarioReporte,
            'tipoSolicitudes'=>$tipoSolicitudes,
            'tipoSolicitud_default'=>$tipoSolicitud,
            'error'=>$error
        ]);
    }


    
    #[Route(path: '/resumen', name: 'app_ticket_resumen', methods: ['GET', 'POST'])]
    public function resumen(Request $request,$ticketEstado,String $fechainicio, String $fechafin,$compania,$filtro,$totalStatus,$tipoFecha,$origen,$folio,$perfil, TicketRepository $ticketRepository): Response
    {
        $user=$this->getUser();
        $otros="";  
        switch($tipoFecha){
            case 0:
                $otros="t.fechaNuevo between '$fechainicio' and '$fechafin 23:59:59'" ;
                break;
            case 1:
                $otros="t.fechaAsignado between '$fechainicio' and '$fechafin 23:59:59'" ;
                break;
            case 2:
                $otros="t.fechaRespuesta between '$fechainicio' and '$fechafin 23:59:59'" ;
                break;
            case 3:
                $otros="t.fechaCierre between '$fechainicio' and '$fechafin 23:59:59'" ;
                break;
            default:
                $otros="t.fechaNuevo between '$fechainicio' and '$fechafin 23:59:59'" ;
                break;
        }
        //$fecha="a.fechaCarga between '$fechainicio' and '$fechafin 23:59:59'" ;
        $nombre_status="";
        if(null != $ticketEstado){
            $status=$this->getDoctrine()->getRepository(TicketEstado::class)->find($ticketEstado);
            $nombre_status=$status->getNombre();
        }else{
            $ticketEstado=null;
            $nombre_status="Todos";
        }
        if(null !== $perfil && trim($perfil)!=0){
                
                $otros.=" and t.destino = $perfil ";
            }
        //$queryresumen=$agendaRepository->findByAgendGroup(null,$user->getEmpresaActual(),$compania,$statuesgroup,$filtro,null,$fecha);   
        switch($user->getUsuarioTipo()->getId()){
            case 3:
                if ($user->getId()==25 or $user->getId()==24){
                    $queryresumen=$ticketRepository->findByTicketGroup(null,$user->getEmpresaActual(),$ticketEstado,2,$otros,$folio);   
                }else{
                    $queryresumen=$ticketRepository->findByTicketGroup($user->getId(),$user->getEmpresaActual(),$ticketEstado,3,$otros,$folio);   
                }
            break;
            case 1:
            case 8:
            case 13:
                $queryresumen=$ticketRepository->findByTicketGroup($user->getId(),$user->getEmpresaActual(),$ticketEstado,$origen,$otros,$folio);   
            break;
            default:
                $queryresumen=$ticketRepository->findByTicketGroup($user->getId(),$user->getEmpresaActual(),$ticketEstado,$origen,$otros,$folio);   
            break;
        }

        return $this->render('ticket/_resumentickets.html.twig',[
            'tickets'=>$queryresumen,
            'total'=>$totalStatus,
            'nombre_status'=>$nombre_status,
        ]);
    }

    #[Route(path: '/{id}', name: 'app_ticket_show', methods: ['GET'])]
    public function show(Ticket $ticket): Response
    {
        return $this->render('ticket/show.html.twig', [
            'ticket' => $ticket,
        ]);
    }

   
    

    #[Route(path: '/{id}/gestionar', name: 'app_ticket_gestionar', methods: ['GET', 'POST'])]
    public function gestionar(Request $request, 
                            Ticket $ticket, 
                            TicketRepository $ticketRepository, 
                            TicketEstadoRepository $ticketEstadoRepository,
                            EmpresaRepository $empresaRepository,
                            UsuarioTipoRepository $usuarioTipoRepository,
                            UsuarioRepository $usuarioRepository,
                            TicketHistorialRepository $ticketHistorialRepository,
                            UsuarioGrupoRepository $usuarioGrupoRepository): Response
    {
        $user=$this->getUser();
        $usuarioActual=$this->getUser();
        $rechazado = false;
        $usuarioGrupo = $usuarioGrupoRepository->findOneBy(['grupo'=>$ticket->getContrato()->getGrupo()]);
        $usuarioReporte=$usuarioGrupo->getUsuario()->getNombre();
        $pagina="Folio SAC ".$ticket->getFolioSac();
        $usuarioTipos=$usuarioTipoRepository->findBy([],['nombre'=>'Asc']);
        $form = $this->createForm(TicketType::class, $ticket);
        $form->handleRequest($request);
        $habilitarConfirmar=0;
        if($ticket->getEstado()->getId()==3){

            if($ticket->getOrigen()->getId()==$user->getId()){
                $habilitarConfirmar=1;
            }
        }
        if ($form->isSubmitted() && $form->isValid()) {
            if($ticket->getEstado()->getId()==1){
                $destino= $usuarioTipoRepository->find($request->request->get('cboDestino'));
                $encargado = $usuarioRepository->find($request->request->get('cboEncargado'));
                $estado=$ticketEstadoRepository->find(2);
                $ticket->setDestino($destino);
                $ticket->setEncargado($encargado);
                $ticket->setEstado($estado);
                $ticket->setFechaAsignado(new \DateTime(date('Y-m-d H:i:s')));
                $ticket->setFechaUltimaGestion(new \DateTime(date('Y-m-d H:i:s')));
                $ticketRepository->add($ticket);

                $ticketHistoria = new TicketHistorial();
                $ticketHistoria->setTicket($ticket);
                $ticketHistoria->setObservacion($request->request->get('txtObservacion'));
                $ticketHistoria->setUsuarioRegistro($encargado);
                $ticketHistoria->setFecha(new \DateTime(date('Y-m-d H:i:s')));
                $ticketHistoria->setEstado($estado);

                $ticketHistorialRepository->add($ticketHistoria);
                $error_toast="Toast.fire({
                    icon: 'success',
                    title: 'Registro Grabado con exito!!'
                  })";
                return $this->redirectToRoute('app_ticket_index', ['error_toast'=>$error_toast], Response::HTTP_SEE_OTHER);
            }
            if($ticket->getEstado()->getId()==2){

                $observacion=$request->request->get('txtObservacion');
                $soloObservacion = $request->request->get("hdSoloObservacion");
                $rechazada = $request->request->get("hdRechazada");
                $ticket->setRespuesta($observacion);
                if($rechazada){
                    $estado=$ticketEstadoRepository->find(2);
                    
                    $ticket->setDestino($ticket->getOrigen()->getUsuarioTipo());
                    $ticket->setEncargado($ticket->getOrigen());
                    $observacion="Rechazado. ".$observacion;
                }else{                
                    if($soloObservacion){
                        $estado=$ticketEstadoRepository->find(2);
                       
                    }else{
                        $estado=$ticketEstadoRepository->find(3);
                        $ticket->setFechaRespuesta(new \DateTime(date('Y-m-d H:i:s')));
                    }
                }
                $ticket->setFechaUltimaGestion(new \DateTime(date('Y-m-d H:i:s')));
                $ticket->setEstado($estado);
                
                $ticketRepository->add($ticket);

                $ticketHistoria = new TicketHistorial();
                $ticketHistoria->setTicket($ticket);
                $ticketHistoria->setFecha(new \DateTime(date('Y-m-d H:i:s')));
                $ticketHistoria->setObservacion($observacion);
                $ticketHistoria->setUsuarioRegistro($user);
                
                $ticketHistoria->setEstado($estado);

                $ticketHistorialRepository->add($ticketHistoria);
                $error_toast="Toast.fire({
                    icon: 'success',
                    title: 'Registro Grabado con exito!!'
                  })";
                return $this->redirectToRoute('app_ticket_index', ['error_toast'=>$error_toast], Response::HTTP_SEE_OTHER);
            }
            if($ticket->getEstado()->getId()==3){
                

                
                $observacion=$request->request->get('txtObservacion');
                if($request->request->get('hdConfirma')==1){
                    $estado=$ticketEstadoRepository->find(4);
                    $ticket->setFechaCierre(new \DateTime(date('Y-m-d H:i:s')));
                    $ticket->setFechaUltimaGestion(new \DateTime(date('Y-m-d H:i:s')));
                }
                if($request->request->get('hdConfirma')==0){
                    $estado=$ticketEstadoRepository->find(2);
                    
                    $ticket->setFechaRespuesta(null);

                }
                $ticket->setFechaUltimaGestion(new \DateTime(date('Y-m-d H:i:s')));
                $ticket->setRespuesta($observacion);
                $ticket->setEstado($estado);
                
                $ticketRepository->add($ticket);

                $ticketHistoria = new TicketHistorial();
                $ticketHistoria->setTicket($ticket);
                $ticketHistoria->setFecha(new \DateTime(date('Y-m-d H:i:s')));
                $ticketHistoria->setObservacion($observacion);
                $ticketHistoria->setUsuarioRegistro($user);
                
                $ticketHistoria->setEstado($estado);

                $ticketHistorialRepository->add($ticketHistoria);
                $error_toast="Toast.fire({
                    icon: 'success',
                    title: 'Registro Grabado con exito!!'
                  })";
                return $this->redirectToRoute('app_ticket_index', ['error_toast'=>$error_toast], Response::HTTP_SEE_OTHER);
            }
           

        }
        
        if($ticket->getOrigen()->getId()==$ticket->getEncargado()->getId()){
        
            $rechazado = true;
        }
          $materias = $ticket->getContrato()->getAgenda()->getCuenta()->getCuentaMaterias();
        $materia=null;
        foreach($materias as $materia){
            $materia = $materia->getMateria();
        }
        if($materia->getId()!=1){
                $usuarioReporte = $ticket->getContrato()->getTramitador()->getNombre();
        }

        
        return $this->render('ticket/gestion.html.twig', [
            'ticket' => $ticket,
            'ticketTipo'=>$ticket->getTicketTipo(),
            'contrato'=>$ticket->getContrato(),
            'usuarioTipos'=>$usuarioTipos,
            'pagina'=>$pagina,
            'form' => $form->createView(),
            'rechazado'=>$rechazado,
            'usuarioReporte'=>$usuarioReporte,
            'habilitarConfirmar'=>$habilitarConfirmar,
            'usuarioIdActual'=>$usuarioActual->getId(),
            'usuarioIdOrigenTicket'=>$ticket->getOrigen()->getId(),
            'usuarioIdEncargadoTicket'=>$ticket->getEncargado()->getId(),
            'perfilIdActual'=>$usuarioActual->getUsuarioTipo()->getId(),
            
        ]);
    }

    #[Route(path: '/{id}/reasignar', name: 'app_ticket_reasignar', methods: ['GET', 'POST'])]
    public function reasignar(Request $request, 
                            Ticket $ticket, 
                            TicketRepository $ticketRepository, 
                            TicketEstadoRepository $ticketEstadoRepository,
                            EmpresaRepository $empresaRepository,
                            UsuarioTipoRepository $usuarioTipoRepository,
                            UsuarioRepository $usuarioRepository,
                            TicketHistorialRepository $ticketHistorialRepository): Response
    {
        $user=$this->getUser();

        $this->denyAccessUnlessGranted('create','ticket_reasignar');
        $destino= $usuarioTipoRepository->find($request->request->get('cboDestino'));
        $encargado = $usuarioRepository->find($request->request->get('cboEncargado'));
        $entityManager = $this->getDoctrine()->getManager();
           
        
        $usuarioTipo=$usuarioTipoRepository->find($destino);
        $usuario=$usuarioRepository->find($encargado);
        $ticket->setDestino($usuarioTipo);
        $ticket->setEncargado($usuario);

        $entityManager->persist($ticket);
        $entityManager->flush();

        $ticketHistoria = new TicketHistorial();
        $ticketHistoria->setTicket($ticket);
        $ticketHistoria->setObservacion("Reasignado a ".$encargado->getNombre());
        $ticketHistoria->setUsuarioRegistro($user);
        $ticketHistoria->setFecha(new \DateTime(date('Y-m-d H:i:s')));
        $ticketHistoria->setEstado($ticket->getEstado());

        $entityManager->persist($ticketHistoria);
        $entityManager->flush();

        
        return $this->redirectToRoute('app_ticket_gestionar', ['id'=>$ticket->getId()], Response::HTTP_SEE_OTHER);
    }
    
    #[Route(path: '/{id}/edit', name: 'app_ticket_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Ticket $ticket, TicketRepository $ticketRepository): Response
    {
        $form = $this->createForm(TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ticketRepository->add($ticket);
            return $this->redirectToRoute('app_ticket_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('ticket/edit.html.twig', [
            'ticket' => $ticket,
            'form' => $form->createView(),
        ]);
    }

    #[Route(path: '/{id}', name: 'app_ticket_delete', methods: ['POST'])]
    public function delete(Request $request, Ticket $ticket, TicketRepository $ticketRepository): Response
    {
        if ($this->isCsrfTokenValid('delete'.$ticket->getId(), $request->request->get('_token'))) {
            $ticketRepository->remove($ticket);
        }

        return $this->redirectToRoute('app_ticket_index', [], Response::HTTP_SEE_OTHER);
    }
    #[Route(path: '/{id}/adjunto', name: 'app_ticket_adjunto', methods: ['GET'])]
    public function adjunto(Ticket $ticket): Response
    {
        $this->denyAccessUnlessGranted('ACCESO_TICKET', $ticket);
        if (!$ticket->getAdjuntoPdf()) {
            throw $this->createNotFoundException();
        }
        $ruta = $this->getParameter('kernel.project_dir').'/var/tickets_adjuntos/'.basename($ticket->getAdjuntoPdf());
        if (!is_file($ruta)) {
            throw $this->createNotFoundException();
        }
        $resp = new BinaryFileResponse($ruta);
        $resp->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, 'ticket-'.$ticket->getFolioSac().'.pdf');
        $resp->headers->set('Content-Type', 'application/pdf');
        return $resp;
    }

    #[Route(path: '/{id}/new', name: 'app_ticket_new', methods: ['GET', 'POST'])]
    public function new(Contrato $contrato,Request $request, 
                        TicketRepository $ticketRepository,
                        EmpresaRepository $empresaRepository,
                        TicketEstadoRepository $ticketEstadoRepository,
                        UsuarioTipoRepository $usuarioTipoRepository,
                        UsuarioRepository $usuarioRepository,
                        TicketHistorialRepository $ticketHistorialRepository,
                        UsuarioGrupoRepository $usuarioGrupoRepository,
                        VwCuotaPendienteRepository $vwCuotaPendienteRepository,
                        TicketTipoSolicitudRepository $ticketTipoSolicitudRepository): Response
    {
        $this->denyAccessUnlessGranted('create','ticket');
        $usuarioTipos=$usuarioTipoRepository->findBy([],['nombre'=>'Asc']);

        $user=$this->getUser();
        $usuarioGrupo = $usuarioGrupoRepository->findOneBy(['grupo'=>$contrato->getGrupo()]);
        $usuarioReporte=$usuarioGrupo->getUsuario()->getNombre();
        $pagina=$this->getDoctrine()->getRepository(ModuloPer::class)->findOneByName('ticket_new',$user->getEmpresaActual());
        if($request->query->get('tipo')==null){
            return $this->redirectToRoute('app_ticket_search', [], Response::HTTP_SEE_OTHER);
        }
        if($request->query->get('tipo_solicitud')==null){
            return $this->redirectToRoute('app_ticket_search', [], Response::HTTP_SEE_OTHER);
        }
        $ticketTipo=$this->getDoctrine()->getRepository(TicketTipo::class)->find($request->query->get('tipo'));
        $ticketTipoSolicitud = $ticketTipoSolicitudRepository->find($request->query->get('tipo_solicitud'));

        $ticket = new Ticket();
        $ticket->setEmpresa($empresaRepository->find($user->getEmpresaActual()));
        $ticket->setContrato($contrato);
        $ticket->setEstado($ticketEstadoRepository->find(1));
        $ticket->setFolio(0);
        $ticket->setOrigen($user);
        $ticket->setTicketTipo($ticketTipo);
        $ticket->setFechaNuevo(new \DateTime(date('Y-m-d H:i:s')));
        $ticket->setTicketTipoSolicitud($ticketTipoSolicitud);

        $tipoSolicitudes = $ticketTipoSolicitudRepository->findAll();   
        $form = $this->createForm(TicketType::class, $ticket);
        $form->add("importancia",EntityType::class,[
            'class' => Importancia::class,
            'query_builder' => function (EntityRepository $er) {
                return $er->createQueryBuilder('i');
            },
        ]);
        $form->add('adjunto', FileType::class, [
            'mapped' => false,
            'required' => false,
            'constraints' => [new File([
                'maxSize' => '10M',
                'mimeTypes' => ['application/pdf'],
                'mimeTypesMessage' => 'Solo se permiten archivos PDF.',
            ])],
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $ultimoTicket=$ticketRepository->ultimoTicket();
            $folio=0;
            if($ultimoTicket!=null){
                $folio=$ultimoTicket->getFolio()+1;
            }
            $ticket->setFolio($folio);
            $ticket->setFolioSac("S".$ticket->getFolio()."-".$ticket->getContrato()->getFolio());



            $destino= $usuarioTipoRepository->find($request->request->get('cboDestino'));
            $encargado = $usuarioRepository->find($request->request->get('cboEncargado'));
            $estado=$ticketEstadoRepository->find(2);
            $ticket->setDestino($destino);
            $ticket->setEncargado($encargado);
            $ticket->setEstado($estado);
            $ticket->setFechaAsignado(new \DateTime(date('Y-m-d H:i:s')));


            /** @var UploadedFile|null $adjunto */
            $adjunto = $form->get('adjunto')->getData();
            if ($adjunto) {
                $dir = $this->getParameter('kernel.project_dir').'/var/tickets_adjuntos';
                $nombre = bin2hex(random_bytes(16)).'.pdf';
                $adjunto->move($dir, $nombre);
                $ticket->setAdjuntoPdf($nombre);
            }

            $ticketRepository->add($ticket);

            $ticketHistoria = new TicketHistorial();
            $ticketHistoria->setTicket($ticket);
            $ticketHistoria->setObservacion($ticket->getMotivo());
            $ticketHistoria->setUsuarioRegistro($user);

            $ticketHistorialRepository->add($ticketHistoria);
            return $this->redirectToRoute('app_ticket_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('ticket/new.html.twig', [
            'pagina'=>$pagina->getNombre(),
            'ticket' => $ticket,
            'ticketTipo'=>$ticketTipo,
            'form' => $form->createView(),
            'usuarioTipos'=>$usuarioTipos,
            'contrato'=>$contrato,
            'usuarioReporte'=>$usuarioReporte,
            'tipoSolicitudes'=>$tipoSolicitudes,
            'tipoSolicitud_default'=>$ticketTipoSolicitud
        ]);
    }

     #[Route(path: '/{id}/usuarios', name: 'app_ticket_show', methods: ['GET'])]
    public function usuarios(Request $request,
                            Contrato $contrato,
                            UsuarioRepository $usuarioRepository,
                            UsuarioTipoRepository $usuarioTipoRepository,
                            EquipoTrabajoUsuarioRepository $equipoTrabajoUsuarioRepository): Response
    {
        $usuario_id=0;

        if($request->query->get('perfil_id')==0){
            $usuarios=$usuarioRepository->findBy(['usuarioTipo'=>[2,3,4,5,6,7,10,12,13],'estado'=>1]);
        }else{
            $usuarioTipo=$usuarioTipoRepository->find($request->query->get('perfil_id'));
            $usuarios=$usuarioRepository->findBy(['usuarioTipo'=>$usuarioTipo->getId(),'estado'=>1]);
            switch($usuarioTipo->getId()){
                case 5://agendador
                    $usuario_id=$contrato->getAgenda()->getAgendador()->getId();
                    break;
                case 6://Abogado
                    $usuario_id=$contrato->getAgenda()->getAbogado()->getId();
                    break;
                case 12://cobrador
                    $cobradorId = $equipoTrabajoUsuarioRepository->findCobradorByContrato($contrato->getId());
                    if ($cobradorId) {
                        $usuario_id = $cobradorId;
                    }
                    break;
                case 7:
                    $usuario_id=$contrato->getTramitador()->getId();
                    break;
            }
        }
        
        return $this->render('ticket/_usuarios.html.twig', [
            'usuarios' => $usuarios,
            "usuario_id"=>$usuario_id 
            
        ]);
    }
}
