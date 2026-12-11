<?php

namespace App\Controller;

use App\Entity\Causa;
use App\Entity\CausaEstrategiaHistorial;
use App\Entity\Configuracion;
use App\Entity\Contrato;
use App\Entity\ContratoAnexo;
use App\Entity\ContratoEstadoSuscripcion;
use App\Entity\ContratoHistoricoSuscripcion;
use App\Entity\Cuota;
use App\Entity\ErrorSistemaLog;
use App\Entity\Usuario;
use App\Entity\VirtualPosLog;
use App\Form\ContratoAnexoType;
use App\Repository\CausaEstrategiaHistorialRepository;
use App\Repository\CausaRepository;
use App\Repository\ConfiguracionRepository;
use App\Repository\ContratoAnexoRepository;
use App\Repository\CuentaMateriaRepository;
use App\Repository\CuotaRepository;
use App\Repository\DiasPagoRepository;
use App\Repository\JuzgadoCuentaRepository;
use App\Repository\JuzgadoRepository;
use App\Repository\MateriaEstrategiaRepository;
use App\Service\VirtualPos;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Enum\OrigenAnexo;
use App\Repository\ContratoRepository;
use App\Repository\LineaTiempoEtapasRepository;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

#[Route(path: '/anexo')]
class AnexoController extends BaseController
{
    
    #[Route(path: '/{id}', name: 'anexo_index', methods: ['GET', 'POST'])]
    public function index(Contrato $contrato,ContratoAnexoRepository $contratoAnexoRepository, Request $request ): Response
    {
        $this->denyAccessUnlessGranted('view','anexo');
        $inicioSuscripcion=$request->query->get('inicio_suscripcion');
        $url="";
        if($inicioSuscripcion){
            $url= $this->getParameter("url_web")."/suscripcion/". $contrato->getSesionSuscripcion();
        }
        return $this->render('anexo/index.html.twig', [
            'pagina'            => 'Anexos',
            'contrato'          =>$contrato,
            'contratoAnexos'    =>$contratoAnexoRepository->findBy(['contrato'=>$contrato, 'estado'=>null]),
            'contratoAnexosNulo'=>$contratoAnexoRepository->findBy(['contrato'=>$contrato, 'estado'=>0]),
            'urlSuscripcion'    =>$url,
            'inicioSuscripcion' => $inicioSuscripcion
        ]);
    }

    #[Route(path: '/{id}/new', name: 'anexo_new', methods: ['GET', 'POST'])]
    public function crear(Contrato $contrato,Request $request): Response
    {
        $this->denyAccessUnlessGranted('create','anexo');

        $origen = $request->getSession()->get('origen_anexo');
        $user = $this->getUser();
        $tiposAnexo=[["id"=>1,"nombre"=>"Agregar Causa"],
            ["id"=>2,"nombre"=>"Extensión del plazo"],
            ["id"=>3,"nombre"=>"Renegociación"]
            ];

        if($origen!=null){
            if(trim($origen)==trim(OrigenAnexo::COBRANZA_IA)){
                $tiposAnexo=[
                    ["id"=>3,"nombre"=>"Renegociación"]
                ];
            }
            if(trim($origen)==trim(OrigenAnexo::COBRANZA)){
                $tiposAnexo=[
                    ["id"=>3,"nombre"=>"Renegociación"]
                ];
            }
            if(trim($origen)==trim(OrigenAnexo::INCUMPLIMIENTO)){
                $tiposAnexo=[
                    ["id"=>3,"nombre"=>"Renegociación"]
                ];
            }
             if(trim($origen)==trim(OrigenAnexo::CONTRATOS_VENCIDOS)){
               $tiposAnexo=[["id"=>1,"nombre"=>"Agregar Causa"],
                ["id"=>2,"nombre"=>"Extensión del plazo"]
               ];
            }
             
        }
        if ($user->getUsuarioTipo()->getId() == 14) {
            $tiposAnexo=[["id"=>1,"nombre"=>"Agregar Causa"],
                ["id"=>2,"nombre"=>"Extensión del plazo"]];
        }
        if ($user->getUsuarioTipo()->getId() == 6) {
            $tiposAnexo=[["id"=>1,"nombre"=>"Agregar Causa"],
                ["id"=>2,"nombre"=>"Extensión del plazo"]];
        }
        if ($user->getId() == 23899 or $user->getId() == 7 or $user->getId() == 24 ) {
            $tiposAnexo=[["id"=>1,"nombre"=>"Agregar Causa"],
            ["id"=>2,"nombre"=>"Extensión del plazo"],
            ["id"=>3,"nombre"=>"Renegociación"],
            ["id"=>4,"nombre"=>"Cambio de estrategia"]];
        }
        if ($user->getId() == 27) {
            $tiposAnexo=[["id"=>4,"nombre"=>"Cambio de estrategia"]];
        }
        

   
        return $this->render('anexo/crearAnexo.html.twig', [
            'pagina' => 'Nuevo Anexo',
            'contrato'=>$contrato,
            'tiposAnexo' => $tiposAnexo
        ]);
    }

    #[Route(path: '/{id}/causas', name: 'anexo_causas', methods: ['GET', 'POST'])]
    public function causas(Contrato $contrato, 
                            CuotaRepository $cuotaRepository, 
                            JuzgadoRepository $juzgadoRepository, 
                            CuentaMateriaRepository $cuentaMateriaRepository,
                            DiasPagoRepository $diasPagoRepository,
                            ContratoAnexoRepository $contratoAnexoRepository,
                            MateriaEstrategiaRepository $materiaEstrategiaRepository,
                            JuzgadoCuentaRepository $juzgadoCuentaRepository,
                            CausaRepository $causaRepository,
                            ConfiguracionRepository $configuracionRepository,
                            LineaTiempoEtapasRepository $lineaTiempoEtapasRepository,
                            Request $request): Response
    {
        $this->denyAccessUnlessGranted('create','anexo');
        $user = $this->getUser();
        $juzgados=$juzgadoRepository->findAll();
        $cuotas=$cuotaRepository->findBy(['contrato'=>$contrato,  'anular'=>null]);
        $contratoAnexo=new ContratoAnexo();
        //$contratoAnexo->setVigencia();
        $contratoAnexo->setIsDesiste(false);
        $contratoAnexo->setFechaCreacion(new \DateTime(date('Y-m-d H:i:s')));
        $contratoAnexo->setFechaPrimerPago(new \DateTime(date($request->request->get('txtFechaPago')."-1 00:00:00")));
        $contratoAnexo->setContrato($contrato);
        $contratoAnexo->setTipoAnexo(1);
        $contratoAnexo->setVigencia($contrato->getAgenda()->getCuenta()->getVigenciaContratos());
        $contratoAnexo->setUsuarioRegistro($user);
        $form = $this->createForm(ContratoAnexoType::class, $contratoAnexo);
        $form->add('nCuotas', ChoiceType::class,[
            'choices'=>[
                0,
                1,
                2,
                3,
                4,
                5,
                6,
                7,
                8,
                9,
                10,
                11,
                12,
                13,
                14,
                15,
                16,
                17,
                18,
                19,
                20,
                21,
                22,
                23,
                24,
            ]
            ]);
        $ultAnexo=$contratoAnexoRepository->findOneBy(['contrato'=>$contrato,'isDesiste'=>false],['folio'=>'desc']);
            
        $folio=1;
        $ultFolio=null;
        if($ultAnexo){
            $folio=$ultAnexo->getFolio()+1;
            $ultFolio=$ultAnexo->getFolio();

        }

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $contratoAnexo->setDiasPago($request->request->get('chkDiasPago'));
            
            $contratoAnexo->setFolio($folio);

            $this->getDoctrine()->getManager()->flush();
            
            $vigencia = $request->request->get('vigencia');
            $contratoAnexo->setVigencia($vigencia);
            
            $entityManager = $this->getDoctrine()->getManager();

            if($request->request->get('txtFechaTotal')!=null){
                $contrato->setFechaPrimeraCuota(new \DateTime(date($request->request->get('txtFechaTotal'))));
            }
            if($request->request->get('txtFechaAbono')!=null){
                //$contratoAnexo->setFechaPrimerPago(new \DateTime(date($request->request->get('txtFechaAbono'))));
                $contrato->setFechaPrimeraCuota(new \DateTime(date($request->request->get('txtFechaAbono'))));
            }


            $submaterias=$request->request->all('hdSubMateria');
            $letra = $request->request->all('hdLetraCausa');
            $rol = $request->request->all('hdRolCausa');
            $anio = $request->request->all('hdAnioCausa');
            $caratulados=$request->request->all('hdCaratulado');
            $hdjuzgados=$request->request->all('hdJuzgado');

            //Suscripción crear o cancelar
            $cancelarSuscripcion = $request->request->get('chkCancelarSuscripcion');
            //cancelar suscripción
            if($cancelarSuscripcion==1){
                $this->cancelarSuscripcion($contrato,$configuracionRepository->find(1),$user);
                $contratoAnexo->setCancelaSuscripcion(1);
            }

            //suscribir
            $aceptarSuscripcion = $request->request->get('chkAceptaSuscripcion');
            if($aceptarSuscripcion==1){
                $this->crearSuscripcion($contrato);   
                $contratoAnexo->setAceptaSuscripcion(1);
            }
            $entityManager->persist($contratoAnexo);
            $entityManager->flush();

            $this->calularCuotas($contratoAnexo);

            //recalamos las cuotas en virtual pos
            if($contrato->getEstadoSuscripcion()=="ACTIVA"){
                $configuracion = $configuracionRepository->find(1);
                $this->regenerarCuotasVirtualPos($contrato,$configuracion);
            }

            $countCausa=count($submaterias);
            for ($i=0; $i < $countCausa ; $i++) { 
                
                $causa=new Causa();
                $causa->setEstado(1);
                $causa->setAgenda($contrato->getAgenda());
               // echo $contratoAnexo->getId();
                $causa->setAnexo($contratoAnexoRepository->find($contratoAnexo->getId()));
                if(null !== $letra[$i]){
                    $causa->setLetra($letra[$i]);
                }
                if(null !== $rol[$i]){
                    $causa->setRol($rol[$i]);
                }
                if(null !== $anio[$i] && $anio[$i]!=="" ){
                    $causa->setAnio($anio[$i]);
                }
                if(null !== $caratulados[$i]){
                    $causa->setCausaNombre($caratulados[$i]);
                }
                if(null !== $submaterias[$i]){
                    $causa->setMateriaEstrategia($materiaEstrategiaRepository->find($submaterias[$i]));
                }
                if(null !== $hdjuzgados[$i]){
                    $juzgado=$juzgadoRepository->find($hdjuzgados[$i]);
                    $causa->setJuzgado($juzgado);
                    if($juzgado){                
                        if($juzgado->getCorte()!=null){
                            $causa->setCorte($juzgado->getCorte());
                        }
                    }
                }

                
                $entityManager->persist($causa);
                $entityManager->flush();

                $contrato->setVigenciaUltAnexo($contratoAnexo->getVigencia());
                $contrato->setFechaCreacionUltAnexo($contratoAnexo->getFechaCreacion());
                $entityManager->persist($contrato);
                $entityManager->flush();

                
                $etapa_pendiente = $lineaTiempoEtapasRepository->obtenerEtapaPendiente($causa->getId(),$causa->getMateriaEstrategia()->getEstrategiaJuridica()->getLineaTiempo()->getId());
                if($etapa_pendiente){
                    $causa->setEtapaPendiente($etapa_pendiente->getNombre());
                }
                 $entityManager->persist($causa);
                $entityManager->flush();
                // Con rol, corte y tribunal completos, la causa se crea también en Lexflow (no bloquea).
                //$lexflowCausas->enviar($causa);
            }
            $primeraCuotaVigente=$cuotaRepository->findOneByPrimeraVigente($contratoAnexo->getContrato()->getId());

            if($primeraCuotaVigente != null ){
                $contrato->setProximoVencimiento($primeraCuotaVigente->getFechaPago());
                $dias_morosidad = $primeraCuotaVigente->getFechaPago()->diff(new \DateTime())->days;
                $contrato->setDiasMorosidad($dias_morosidad);

                $entityManager->persist($contrato);
                $entityManager->flush();
            }
           
            return $this->redirectToRoute('anexo_pdf',['id'=>$contratoAnexo->getId()]);
        }

        

        return $this->render('anexo/_anexoCausas.html.twig', [
            'form'=> $form->createView(),
            'pagina' => 'Agregar causa',
            'ultFolio'=>$ultFolio,
            'contratoAnexo'=>$contratoAnexo,
            'ultAnexo'=>$ultAnexo,
            'contrato'=>$contrato,
            'cuotas'=>$cuotas,
            'juzgados'=>$juzgados,
            'diasPagos'=>$diasPagoRepository->findAll(),
            'contrato_causas'=>$causaRepository->findBy(['agenda'=>$contrato->getAgenda(),'estado'=>1]),
            'cuenta_materias'=>$cuentaMateriaRepository->findBy(['cuenta'=>$contrato->getAgenda()->getCuenta(),'estado'=>1]),
        ]);

    }

  

    #[Route(path: '/{id}/extender', name: 'anexo_extender', methods: ['GET', 'POST'])]
    public function extender(Contrato $contrato, 
                            CuotaRepository $cuotaRepository, 
                            Request $request,
                            DiasPagoRepository $diasPagoRepository,
                            ContratoAnexoRepository $contratoAnexoRepository,
                            MateriaEstrategiaRepository $materiaEstrategiaRepository,
                            JuzgadoCuentaRepository $juzgadoCuentaRepository,
                            ConfiguracionRepository $configuracionRepository
                            ): Response
    {  
        $this->denyAccessUnlessGranted('create','anexo');
        $user = $this->getUser();
        $cuotas=$cuotaRepository->findBy(['contrato'=>$contrato,  'anular'=>null]);
        $contratoAnexo=new ContratoAnexo();
        //$contratoAnexo->setVigencia(24);
        $contratoAnexo->setIsDesiste(false);
        $contratoAnexo->setFechaCreacion(new \DateTime(date('Y-m-d  H:i:s')));
        $contratoAnexo->setFechaPrimerPago(new \DateTime(date($request->request->get('txtFechaPago')."-1 00:00:00")));
        $contratoAnexo->setUsuarioRegistro($user);
        $contratoAnexo->setContrato($contrato);
        $contratoAnexo->setTipoAnexo(2);
        $contratoAnexo->setVigencia($contrato->getAgenda()->getCuenta()->getVigenciaContratos());
        $form = $this->createForm(ContratoAnexoType::class, $contratoAnexo);
        $form->add('nCuotas', ChoiceType::class,[
            'choices'=>[
                0,
                1,
                2,
                3,
                4,
                5,
                6,
                7,
                8,
                9,
                10,
                11,
                12,
                13,
                14,
                15,
                16,
                17,
                18,
                19,
                20,
                21,
                22,
                23,
                24,
            ]
            ]);
        $ultAnexo=$contratoAnexoRepository->findOneBy(['contrato'=>$contrato,'isDesiste'=>false],['folio'=>'desc']);

        $folio=1;
        $ultFolio=null;
        if($ultAnexo){
            $folio=$ultAnexo->getFolio()+1;
            $ultFolio=$ultAnexo->getFolio();

        }
        $contratoAnexo->setFolio($folio);


        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            

            $contratoAnexo->setDiasPago($request->request->get('chkDiasPago'));
            $vigencia = $request->request->get('vigencia');
            $contratoAnexo->setVigencia($vigencia);
            $entityManager = $this->getDoctrine()->getManager();
           
            if($request->request->get('txtFechaTotal')!=null){
                $contrato->setFechaPrimeraCuota(new \DateTime(date($request->request->get('txtFechaTotal'))));
            }
            if($request->request->get('txtFechaAbono')!=null){
                 //$contratoAnexo->setFechaPrimerPago(new \DateTime(date($request->request->get('txtFechaAbono'))));
                 $contrato->setFechaPrimeraCuota(new \DateTime(date($request->request->get('txtFechaAbono'))));
            }
            //Anulando cuotas anteriores
            $detalleCuotas=$contrato->getDetalleCuotas();
            foreach($detalleCuotas as $detalleCuota){
                $detalleCuota->setAnular(1);
                $entityManager->persist($detalleCuota);
                $entityManager->flush();
            }

          

            //Suscripción crear o cancelar
            $cancelarSuscripcion = $request->request->get('chkCancelarSuscripcion');
            //cancelar suscripción
            if($cancelarSuscripcion==1){
                $this->cancelarSuscripcion($contrato,$configuracionRepository->find(1),$user);
                $contratoAnexo->setCancelaSuscripcion(1);
            }

            //suscribir
            $aceptarSuscripcion = $request->request->get('chkAceptaSuscripcion');
            if($aceptarSuscripcion==1){
                $this->crearSuscripcion($contrato);   
                $contratoAnexo->setAceptaSuscripcion(1);
            }
            $entityManager->persist($contratoAnexo);
            $entityManager->flush();

             $contrato->setVigenciaUltAnexo($contratoAnexo->getVigencia());
            $contrato->setFechaCreacionUltAnexo($contratoAnexo->getFechaCreacion());
            $entityManager->persist($contrato);
            $entityManager->flush();
            $this->calularCuotas($contratoAnexo);

            //recalamos las cuotas en virtual pos
            if($contrato->getEstadoSuscripcion()=="ACTIVA"){
                $configuracion = $configuracionRepository->find(1);
                $this->regenerarCuotasVirtualPos($contrato,$configuracion);
            }

  
            $primeraCuotaVigente=$cuotaRepository->findOneByPrimeraVigente($contratoAnexo->getContrato()->getId());

            if($primeraCuotaVigente != null ){
                $contrato->setProximoVencimiento($primeraCuotaVigente->getFechaPago());
                $dias_morosidad = $primeraCuotaVigente->getFechaPago()->diff(new \DateTime())->days;
                    $contrato->setDiasMorosidad($dias_morosidad);

                $entityManager->persist($contrato);
                $entityManager->flush();
            }

            return $this->redirectToRoute('anexo_pdf',['id'=>$contratoAnexo->getId()]);
        }
        

        return $this->render('anexo/_anexoExtender.html.twig', [
            'pagina' => 'Extensión del plazo',
            'form'=> $form->createView(),
            'contrato'=>$contrato,
            'contratoAnexo'=>$contratoAnexo,
            'cuotas'=>$cuotas,
            'ultFolio'=>$ultFolio,
            'ultAnexo'=>$ultAnexo,
            'diasPagos'=>$diasPagoRepository->findAll(),
            
        ]);

    }

    #[Route(path: '/{id}/renegociar', name: 'anexo_renegociar', methods: ['GET', 'POST'])]
    public function renegociar(Contrato $contrato, 
                                CuotaRepository $cuotaRepository, 
                                Request $request,
                                DiasPagoRepository $diasPagoRepository,
                                ContratoAnexoRepository $contratoAnexoRepository,
                                ConfiguracionRepository $configuracionRepository): Response
                                {

        $this->denyAccessUnlessGranted('create','anexo');
        $user = $this->getUser();
        $cuotas=$cuotaRepository->findBy(['contrato'=>$contrato, 'anular'=>null]);
        $contratoAnexo=new ContratoAnexo();
        //$contratoAnexo->setVigencia(24);
        $contratoAnexo->setIsDesiste(false);
        $contratoAnexo->setFechaCreacion(new \DateTime(date('Y-m-d  H:i:s')));
        $contratoAnexo->setFechaPrimerPago(new \DateTime(date($request->request->get('txtFechaPago')."-1 00:00:00")));
        $contratoAnexo->setContrato($contrato);
        $contratoAnexo->setTipoAnexo(3);
        $contratoAnexo->setVigencia($contrato->getAgenda()->getCuenta()->getVigenciaContratos());
        $contratoAnexo->setUsuarioRegistro($user);
        $form = $this->createForm(ContratoAnexoType::class, $contratoAnexo);
        $form->add('nCuotas', ChoiceType::class,[
            'choices'=>[
                0,
                1,
                2,
                3,
                4,
                5,
                6,
                7,
                8,
                9,
                10,
                11,
                12,
                13,
                14,
                15,
                16,
                17,
                18,
                19,
                20,
                21,
                22,
                23,
                24,
            ]
            ]);
        $ultAnexo=$contratoAnexoRepository->findOneBy(['contrato'=>$contrato,'isDesiste'=>false],['folio'=>'desc']);

        $folio=1;
        $ultFolio=null;
        if($ultAnexo){
            $folio=$ultAnexo->getFolio()+1;
            $ultFolio=$ultAnexo->getFolio();
        }
        $contratoAnexo->setFolio($folio);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {

            $entityManager = $this->getDoctrine()->getManager();
            $contratoAnexo->setDiasPago($request->request->get('chkDiasPago'));
            $vigencia = $request->request->get('vigencia');
            $contratoAnexo->setVigencia($vigencia);

            if($request->request->get('txtFechaTotal')!=null){
                $contrato->setFechaPrimeraCuota(new \DateTime(date($request->request->get('txtFechaTotal'))));
            }
            if($request->request->get('txtFechaAbono')!=null){
                //$contratoAnexo->setFechaPrimerPago(new \DateTime(date($request->request->get('txtFechaAbono'))));
                $contrato->setFechaPrimeraCuota(new \DateTime(date($request->request->get('txtFechaAbono'))));
            }
            //Anulando cuotas anteriores
            /*$detalleCuotas=$contrato->getDetalleCuotas();
            foreach($detalleCuotas as $detalleCuota){
                $detalleCuota->setAnular(1);
                $entityManager->persist($detalleCuota);
                $entityManager->flush();
            }*/
                //Suscripción crear o cancelar
            $cancelarSuscripcion = $request->request->get('chkCancelarSuscripcion');
            //cancelar suscripción
            if($cancelarSuscripcion==1){
                $this->cancelarSuscripcion($contrato,$configuracionRepository->find(1),$user);
                $contratoAnexo->setCancelaSuscripcion(1);
            }

            //suscribir
            $aceptarSuscripcion = $request->request->get('chkAceptaSuscripcion');
            if($aceptarSuscripcion==1){
                $this->crearSuscripcion($contrato);   
                $contratoAnexo->setAceptaSuscripcion(1);
            }
            $entityManager->persist($contratoAnexo);
            $entityManager->flush();
            
            $contrato->setVigenciaUltAnexo($contratoAnexo->getVigencia());
            $contrato->setFechaCreacionUltAnexo($contratoAnexo->getFechaCreacion());
            $entityManager->persist($contrato);
            $entityManager->flush();
            $this->calularCuotas($contratoAnexo);

            //Regeneramos las cuotas en virtual pos
            if($contrato->getEstadoSuscripcion()=="ACTIVA"){
                $configuracion = $configuracionRepository->find(1);
                $this->regenerarCuotasVirtualPos($contrato,$configuracion);
            }
            
            $primeraCuotaVigente=$cuotaRepository->findOneByPrimeraVigente($contratoAnexo->getContrato()->getId());

            if($primeraCuotaVigente != null ){
                $contrato->setProximoVencimiento($primeraCuotaVigente->getFechaPago());
                $dias_morosidad = $primeraCuotaVigente->getFechaPago()->diff(new \DateTime())->days;
                $contrato->setDiasMorosidad($dias_morosidad);
                $entityManager->persist($contrato);
                $entityManager->flush();
            }

           
            return $this->redirectToRoute('anexo_pdf',['id'=>$contratoAnexo->getId()]);
        }

       
        return $this->render('anexo/_anexoRenegociar.html.twig', [
            'pagina' => 'Renegociación',
            'form'=> $form->createView(),
            'contrato'=>$contrato,
            'cuotas'=>$cuotas,
            'ultFolio'=>$ultFolio,
            'ultAnexo'=>$ultAnexo,
            'contratoAnexo'=>$contratoAnexo,
            'diasPagos'=>$diasPagoRepository->findAll(),
        ]);

    }

    /**
     * Anexo tipo 4: solo cambia la estrategia (servicio) de las causas del contrato.
     * No toca cuotas ni suscripcion; deja registro en CausaEstrategiaHistorial.
     */
    #[Route(path: '/{id}/estrategia', name: 'anexo_estrategia', methods: ['GET', 'POST'])]
    public function estrategia(Contrato $contrato,
                                ContratoAnexoRepository $contratoAnexoRepository,
                                CausaRepository $causaRepository,
                                MateriaEstrategiaRepository $materiaEstrategiaRepository,
                                LineaTiempoEtapasRepository $lineaTiempoEtapasRepository,
                                Request $request,
                             \App\Service\LexflowCausaCreator $lexflowCausas,
                             CuentaMateriaRepository $cuentaMateriaRepository,
                             \App\Service\AsignadorTramitador $asignadorTramitador): Response
    {
        $this->denyAccessUnlessGranted('create','anexo');
        $user = $this->getUser();
        $causas = $causaRepository->findBy(['agenda'=>$contrato->getAgenda(),'estado'=>true]);

        // Materia y cuenta actuales, y materias a las que se puede pasar (cuentas de la misma empresa que tengan esa materia).
        $cuentaActual = $contrato->getAgenda()->getCuenta();
        $cuentaMateriaActual = $cuentaMateriaRepository->findOneBy(['cuenta'=>$cuentaActual,'estado'=>true]);
        $materiaActual = $cuentaMateriaActual ? $cuentaMateriaActual->getMateria() : null;
        $destinos = [];
        $cuentasMaterias = $cuentaMateriaRepository->createQueryBuilder('cm')
            ->join('cm.cuenta','c')->join('cm.materia','m')->addSelect('c','m')
            ->andWhere('cm.estado = 1')
            ->andWhere('c.empresa = :e')->setParameter('e',$cuentaActual->getEmpresa())
            ->orderBy('m.nombre','ASC')->addOrderBy('c.nombre','ASC')
            ->getQuery()->getResult();
        foreach ($cuentasMaterias as $cm) {
            $mid = $cm->getMateria()->getId();
            $destinos[$mid]['nombre'] = $cm->getMateria()->getNombre();
            $destinos[$mid]['cuentas'][] = ['id'=>$cm->getCuenta()->getId(),'nombre'=>$cm->getCuenta()->getNombre()];
        }

        $ultAnexo = $contratoAnexoRepository->findOneBy(['contrato'=>$contrato,'isDesiste'=>false],['folio'=>'desc']);
        $ultFolio = $ultAnexo ? $ultAnexo->getFolio() : null;

        if ($request->isMethod('POST') && $this->isCsrfTokenValid('anexo_estrategia'.$contrato->getId(), $request->request->get('_token'))) {
            $nuevas = $request->request->all('estrategiaNueva');
            $observacion = trim((string) $request->request->get('observacion'));

            $materiaNuevaId = (int) ($request->request->get('materiaNueva') ?: ($materiaActual ? $materiaActual->getId() : 0));
            $cambioMateria = $materiaActual === null || $materiaNuevaId !== $materiaActual->getId();
            $error = null;
            $cuentaNueva = null;

            if ($cambioMateria) {
                if (!isset($destinos[$materiaNuevaId])) {
                    $error = 'La materia seleccionada no es válida.';
                } else {
                    // Cuenta destino: la única de esa materia o la elegida (debe ser de la misma empresa y tener la materia).
                    $ids = array_column($destinos[$materiaNuevaId]['cuentas'],'id');
                    $cuentaId = (int) $request->request->get('cuentaNueva');
                    if (count($ids) === 1) {
                        $cuentaId = $ids[0];
                    }
                    if (!in_array($cuentaId,$ids,true)) {
                        $error = 'Debe seleccionar la cuenta de destino para la nueva materia.';
                    } else {
                        $cuentaNueva = $this->getDoctrine()->getRepository(\App\Entity\Cuenta::class)->find($cuentaId);
                    }
                }
            }

            // Causas cuyo servicio cambia. Con cambio de materia TODAS las causas activas deben recibir un servicio de la nueva materia.
            $cambios = [];
            if (!$error) {
                foreach ($causas as $causa) {
                    $nuevaId = $nuevas[$causa->getId()] ?? null;
                    $actual = $causa->getMateriaEstrategia();
                    if ($cambioMateria) {
                        $nueva = $nuevaId ? $materiaEstrategiaRepository->find($nuevaId) : null;
                        if (!$nueva || !$nueva->getEstado() || $nueva->getMateria()->getId() !== $materiaNuevaId) {
                            $error = 'Al cambiar de materia, todas las causas deben tener un servicio de la materia seleccionada ('.$causa->getLetra().'-'.$causa->getRol().'-'.$causa->getAnio().' no lo tiene).';
                            break;
                        }
                        $cambios[] = [$causa, $nueva];
                        continue;
                    }
                    if (!$nuevaId || !$actual || (int) $nuevaId === $actual->getId()) {
                        continue;
                    }
                    $nueva = $materiaEstrategiaRepository->find($nuevaId);
                    // Sin cambio de materia, el nuevo servicio debe ser de la misma materia que el actual
                    if ($nueva && $nueva->getEstado() && $nueva->getMateria() === $actual->getMateria()) {
                        $cambios[] = [$causa, $nueva];
                    }
                }
            }
            if (!$error && ($observacion === '' || !$cambios)) {
                $error = 'Debe indicar una observación y cambiar el servicio de al menos una causa.';
            }

            if ($error) {
                // El parcial se carga por ajax y no tiene layout: volvemos a la pantalla de nuevo anexo
                $this->addFlash('error', $error);
                return $this->redirectToRoute('anexo_new',['id'=>$contrato->getId()]);
            }

            $entityManager = $this->getDoctrine()->getManager();
            $ahora = new \DateTime(date('Y-m-d H:i:s'));
            $avisos = [];
            $vigencia = $this->vigenciaRestante($contrato, $contratoAnexoRepository, $ahora);

            try {
                $contratoAnexo = $entityManager->wrapInTransaction(function () use (
                    $entityManager, $contrato, $user, $ahora, $ultFolio, $observacion, $vigencia, $cambios, $cambioMateria, $materiaActual,
                    $cuentaActual, $cuentaNueva, $materiaNuevaId, $lineaTiempoEtapasRepository, $asignadorTramitador, &$avisos
                ) {
                    $contratoAnexo = new ContratoAnexo();
                    $contratoAnexo->setIsDesiste(false);
                    $contratoAnexo->setFechaCreacion($ahora);
                    $contratoAnexo->setContrato($contrato);
                    $contratoAnexo->setTipoAnexo(4);
                    $contratoAnexo->setFolio($ultFolio + 1);
                    $contratoAnexo->setObservacion($observacion);
                    $contratoAnexo->setUsuarioRegistro($user);
                    // Sin vigencia el contrato queda "no vigente": hereda los meses que le restaban.
                    $contratoAnexo->setVigencia($vigencia);
                    if ($cambioMateria) {
                        $contratoAnexo->setMateriaAnterior($materiaActual);
                        $contratoAnexo->setMateriaNueva($cambios[0][1]->getMateria());
                        $contratoAnexo->setCuentaAnterior($cuentaActual);
                        $contratoAnexo->setCuentaNueva($cuentaNueva);
                    }
                    $entityManager->persist($contratoAnexo);

                    foreach ($cambios as [$causa, $nueva]) {
                        $historial = new CausaEstrategiaHistorial();
                        $historial->setCausa($causa);
                        $historial->setAnexo($contratoAnexo);
                        $historial->setMateriaEstrategiaAnterior($causa->getMateriaEstrategia());
                        $historial->setMateriaEstrategiaNueva($nueva);
                        $historial->setFechaRegistro($ahora);
                        $historial->setUsuario($user);
                        $entityManager->persist($historial);

                        $causa->setMateriaEstrategia($nueva);
                        $etapaPendiente = $lineaTiempoEtapasRepository->obtenerEtapaPendiente(
                            $causa->getId(),
                            $nueva->getEstrategiaJuridica()->getLineaTiempo()->getId()
                        );
                        $causa->setEtapaPendiente($etapaPendiente ? $etapaPendiente->getNombre() : null);
                        $entityManager->persist($causa);
                    }

                    if ($cambioMateria) {
                        // 1. cambia la cuenta de la agenda
                        $contrato->getAgenda()->setCuenta($cuentaNueva);
                        $entityManager->persist($contrato->getAgenda());
                    }
                    $entityManager->flush();

                    if ($cambioMateria) {
                        // 2. siguiente tramitador disponible (el asignador lee las causas ya guardadas) y sus tickets abiertos
                        $cartera = $asignadorTramitador->asignarContrato($contrato, $materiaNuevaId, $cuentaNueva->getId());
                        if ($cartera === null) {
                            $avisos[] = 'No se encontró una cartera disponible para la nueva materia: el tramitador no fue reasignado.';
                        } else {
                            $asignadorTramitador->reasignarTickets($contrato, $user, 'Reasignado por anexo de cambio de materia', $cartera);
                        }
                    }

                    return $contratoAnexo;
                });
            } catch (\Throwable $e) {
                $log = new \App\Entity\ErrorSistemaLog();
                $log->setMensaje('anexo_estrategia contrato '.$contrato->getId().': '.$e->getMessage());
                $log->setFecha(new \DateTime());
                $log->setModulo('anexo_estrategia');
                $this->getDoctrine()->resetManager();
                $em2 = $this->getDoctrine()->getManager();
                $em2->persist($log);
                $em2->flush();
                $this->addFlash('error', 'No se pudo crear el anexo: '.$e->getMessage());
                return $this->redirectToRoute('anexo_new',['id'=>$contrato->getId()]);
            }

            foreach ($avisos as $aviso) {
                $this->addFlash('warning', $aviso);
            }

            return $this->redirectToRoute('anexo_pdf',['id'=>$contratoAnexo->getId()]);
        }

        // Servicios disponibles por causa (misma materia que el servicio actual)
        $opciones = [];
        foreach ($causas as $causa) {
            if ($causa->getMateriaEstrategia()) {
                $opciones[$causa->getId()] = $materiaEstrategiaRepository->findBy([
                    'materia'=>$causa->getMateriaEstrategia()->getMateria(),
                    'estado'=>1
                ]);
            }
        }

        return $this->render('anexo/_anexoEstrategia.html.twig', [
            'pagina'=>'Cambio de estrategia',
            'contrato'=>$contrato,
            'ultFolio'=>$ultFolio,
            'ultAnexo'=>$ultAnexo,
            'causas'=>$causas,
            'opciones'=>$opciones,
            'materiaActualId'=>$materiaActual ? $materiaActual->getId() : null,
            'materiaActualNombre'=>$materiaActual ? $materiaActual->getNombre() : '',
            'destinos'=>$destinos,
        ]);
    }

    /**
     * Vigencia (en meses, contados desde la fecha de creacion del nuevo anexo) para el anexo de cambio de estrategia:
     * la que le quedaba al ultimo anexo con vigencia o, si no hay, al contrato. Es vigencia - meses transcurridos desde
     * su creacion, de modo que la fecha de termino no cambia. Nunca negativa.
     */
    private function vigenciaRestante(Contrato $contrato, ContratoAnexoRepository $contratoAnexoRepository, \DateTimeInterface $ahora): ?int
    {
        $vigencia = $contrato->getVigencia();
        $desde = $contrato->getFechaCreacion();

        // Ultimo anexo vigente por folio; se omiten los que quedaron sin vigencia (anexos de estrategia antiguos).
        foreach ($contratoAnexoRepository->findBy(['contrato'=>$contrato,'isDesiste'=>false],['folio'=>'desc']) as $anexo) {
            if ($anexo->getVigencia() !== null) {
                $vigencia = $anexo->getVigencia();
                $desde = $anexo->getFechaCreacion();
                break;
            }
        }

        if ($vigencia === null || $desde === null) {
            return $vigencia;
        }
        $dif = $desde->diff($ahora);
        $transcurridos = $dif->y * 12 + $dif->m;

        return max(0, (int) $vigencia - $transcurridos);
    }

    #[Route(path: '/{id}/eliminar', name: 'anexo_eliminar', methods: ['GET', 'POST'])]
    public function eliminar(ContratoAnexo $contratoAnexo,
                            ContratoAnexoRepository $contratoAnexoRepository): Response
    {
        $this->denyAccessUnlessGranted('create','anexo');

        $entityManager = $this->getDoctrine()->getManager();


        //Eliminando un datos de anexo:::
        $contrato=$contratoAnexo->getContrato();
        if($contratoAnexo->getCausas()){
            $causas=$contratoAnexo->getCausas();

            foreach ($causas as $causa) {
                
                $entityManager->remove($causa);
                $entityManager->flush();
            }
        }

        $cuotas=$contratoAnexo->getCuotas();

        foreach ($cuotas as $cuota) {
            $entityManager->remove($cuota);
            $entityManager->flush();
        }

        $contratoAnexo->setEstado(false);
        $entityManager->persist($contratoAnexo);
        $entityManager->flush();

        //Activamos el ultimo anexo
        $ultAnexo=$contratoAnexoRepository->findOneBy(['contrato'=>$contrato,'isDesiste'=>false,'estado'=>null],['folio'=>'desc']);

        if($ultAnexo){
            $cuotas=$ultAnexo->getCuotas();

            foreach ($cuotas as $cuota) {

                $cuota->setAnular(null);
                $entityManager->persist($cuota);
                $entityManager->flush();
            }
        }else{
            $cuotas=$contrato->getDetalleCuotas();

            foreach ($cuotas as $cuota) {
                $cuota->setAnular(null);
                $entityManager->persist($cuota);
                $entityManager->flush();
            }
        }



        return $this->redirectToRoute('anexo_index',['id'=>$contratoAnexo->getContrato()->getId()]);
       
    }
     #[Route(path: '/{id}/causas_anteriores', name: 'anexo_causas_anteriores', methods: ['GET', 'POST'])]
    function listarCausasAnteriores(Contrato $contrato, CausaRepository $causaRepository): Response
    {

        return $this->render('anexo/_causasAnteriores.html.twig', [
            'causas_anteriores'=>$causaRepository->findBy(['agenda'=>$contrato->getAgenda(),'estado'=>true])
        ]);
    }
    #[Route(path: '/{id}/causas_anteriores_extender', name: 'anexo_causas_anteriores_extender', methods: ['GET', 'POST'])]
    function listarCausasAnterioresExtender(Contrato $contrato, CausaRepository $causaRepository): Response
    {

        return $this->render('anexo/_causasAnterioresExtender.html.twig', [
            'causas_anteriores'=>$causaRepository->findBy(['agenda'=>$contrato->getAgenda(),'estado'=>true])
        ]);
    }

    #[Route(path: '/{id}/causas_anteriores_eliminar', name: 'anexo_causas_anteriores_eliminar', methods: ['GET', 'POST'])]
    function eliminarCausasAnteriores(Causa $causa, CausaRepository $causaRepository): Response
    {
        $entityManager = $this->getDoctrine()->getManager();

        $causa->setEstado(false);

        $entityManager->persist($causa);
        $entityManager->flush();


        return $this->render('anexo/_causasAnteriores.html.twig', [
            'causas_anteriores'=>$causaRepository->findBy(['agenda'=>$causa->getAgenda(),'estado'=>true])
        ]);
    }


    #[Route(path: '/{id}/pdf', name: 'anexo_pdf', methods: ['GET', 'POST'])]
    public function pdf(ContratoAnexo $contratoAnexo, ContratoRepository $contratoRepository, CausaEstrategiaHistorialRepository $causaEstrategiaHistorialRepository)
    {
        $this->denyAccessUnlessGranted('view','anexo');
        $filename = sprintf('Anexo-'.$contratoAnexo->getId().'-%s.pdf',rand(0,9000));
       
        switch($contratoAnexo->getTipoAnexo()){
            case 1:
                $tipoAnexo="Agregar causa";
                break;
            case 2: 
                $tipoAnexo="Extensión del plazo";
                break;
            case 3:
                $tipoAnexo="Renegociación";
                break;
            case 4:
                $tipoAnexo="Cambio de estrategia";
                break;
            default:
                $tipoAnexo="";
                break;
        }
        try{
            $plantilla = 'anexo/print.html.twig';
            $parametros = array(
                'anexo' => $contratoAnexo,
                'Titulo'=>"Contrato",
                "tipoAnexo"=>$tipoAnexo,
            );
            if($contratoAnexo->getTipoAnexo()==4){
                $plantilla = 'anexo/print_estrategia.html.twig';
                $parametros['cambios'] = $causaEstrategiaHistorialRepository->findBy(['anexo'=>$contratoAnexo]);
            }
            $html = $this->renderView($plantilla, $parametros);
        
            $entityManager = $this->getDoctrine()->getManager();
            $contratoAnexo->setPdf($filename);
            $entityManager->persist($contratoAnexo);
            $entityManager->flush();

        


            // Configure Dompdf según sus necesidades
            $pdfOptions = new Options();
            $pdfOptions->set('defaultFont', 'helvetica');
        
            // Crea una instancia de Dompdf con nuestras opciones
            $dompdf = new Dompdf($pdfOptions);

            $dompdf->getOptions()->setChroot(array($this->getParameter('url_raiz')));
            
            // Cargar HTML en Dompdf
            $dompdf->loadHtml($html);
            
            // (Opcional) Configure el tamaño del papel y la orientación 'vertical' o 'vertical'
            $dompdf->setPaper('letter', 'portrait');

            // Renderiza el HTML como PDF
            $dompdf->render();

            $file=$dompdf->output();
            file_put_contents($this->getParameter('url_root'). $this->getParameter('pdf_contratos').$filename,$file);
            // Envíe el PDF generado al navegador (descarga forzada)
            /*$dompdf->stream($filename, [
                "Attachment" => true
            ]);*/
         }catch(\Exception $e){
            try {
                $em = $this->getDoctrine()->getManager();
                if (!$em->isOpen()) {
                    $em = $em->create($em->getConnection(), $em->getConfiguration());
                }
                $errorSistema = new ErrorSistemaLog();
                $errorSistema->setMensaje($e->getMessage());
                $errorSistema->setFecha(new \DateTime(date("Y-m-d H:i:s")));
                $errorSistema->setModulo("anexo_pdf");
                $em->persist($errorSistema);
                $em->flush();
            } catch(\Exception $logException) {}

            $this->addFlash('error','No fue posible crear el pdf.');
            //return $this->redirectToRoute('contrato_index');

        }
        $contratoId = $contratoAnexo->getContrato()->getId();
        
        $contratoRepository->actualizarEsVip($contratoId);
        
        if($contratoAnexo->getAceptaSuscripcion() and $contratoAnexo->getCancelaSuscripcion()==null){
            return $this->redirectToRoute('anexo_index',['id'=>$contratoAnexo->getContrato()->getId(),'inicio_suscripcion'=>true]);
        }else{
            return $this->redirectToRoute('anexo_index',['id'=>$contratoAnexo->getContrato()->getId()]);
        }
    }


    public function calularCuotas(ContratoAnexo $contratoAnexo){

        $entityManager = $this->getDoctrine()->getManager();

        //carga de Cuotas
        $countCuotas=$contratoAnexo->getNCuotas();
        $contrato=$contratoAnexo->getContrato();

        $fechaPrimerPago=$contratoAnexo->getFechaPrimerPago();
        $contrato->setFechaPrimerPago($contratoAnexo->getFechaPrimerPago());
        $contrato->setDiaPago($contratoAnexo->getDiasPago());
        $contrato->setCuotas($contratoAnexo->getNCuotas());
       
        $diaPago=$contratoAnexo->getDiasPago();
        $sumames=0;
        $numeroCuota=1;
        $isAbono=$contratoAnexo->getIsAbono();
        $isTotal=$contratoAnexo->getIsTotal();
        

        //Anulando cuotas anteriores
        $detalleCuotas=$contrato->getDetalleCuotas();
        foreach($detalleCuotas as $detalleCuota){
            $detalleCuota->setAnular(1);
            $entityManager->persist($detalleCuota);
            $entityManager->flush();
        }



        if($isAbono==true || $isTotal==true){
            $cuota=new Cuota();
            $cuota->setContrato($contrato);
            $cuota->setAnexo($contratoAnexo);
            $cuota->setNumero($numeroCuota);
            if($isTotal==true){
                $cuota->setFechaPago($contrato->getFechaPrimeraCuota());
                $cuota->setMonto($contratoAnexo->getmontoContrato());
            }else{
                $cuota->setFechaPago($contrato->getFechaPrimeraCuota());
                $cuota->setMonto($contratoAnexo->getAbono());
            }
            
            $entityManager->persist($cuota);
            $entityManager->flush();
            $numeroCuota++;

            $contrato->setProximoVencimiento($contrato->getFechaPrimeraCuota());
            $entityManager->persist($contrato);
            $entityManager->flush();
        }

        
        $primerPago=date("Y-m-".$diaPago,strtotime($fechaPrimerPago->format('Y-m-d')));
        if(date("n",strtotime($fechaPrimerPago->format('Y-m-d')))==2){
            if($diaPago==30)
                $primerPago=date("Y-m-28",strtotime($fechaPrimerPago->format('Y-m-d')));
        }

        $timePrimrePago=strtotime($primerPago);
        $timeFechaActual=strtotime(date("Y-m-d"));
        if($timeFechaActual>=$timePrimrePago){
            $sumames=1;
        }


        if($contratoAnexo->getValorCuota()!=0){
            for($i=0;$i<$countCuotas;$i++){
                $cuota=new Cuota();
        
                $i_aux=$i;
            
                $cuota->setContrato($contrato);
                $cuota->setAnexo($contratoAnexo);
                $cuota->setNumero($numeroCuota);

                $ts = mktime(0, 0, 0, date('m',$timePrimrePago) + $sumames+$i_aux, 1,date('Y',$timePrimrePago));
                
                $dia=$diaPago;
                if(date("n",$ts)==2){
                    if($diaPago==30){
                        $dia=date("d",mktime(0,0,0,date('m',$timePrimrePago)+ $sumames+$i_aux+1,1,date('Y',$timePrimrePago))-24);
                    }
                }
                $fechaCuota=date("Y-m-d", mktime(0,0,0,date('m',$timePrimrePago) + $sumames+$i_aux,$dia,date('Y',$timePrimrePago)));
                $cuota->setFechaPago(new \DateTime($fechaCuota));
                $cuota->setMonto($contratoAnexo->getValorCuota());
               if($numeroCuota==1 && $contrato->getIsAbono()==false && $contrato->getIsTotal()==false){
                    $contrato->setProximoVencimiento(new \DateTime($fechaCuota));
                    $entityManager->persist($contrato);
                    $entityManager->flush();
                }
                
                $entityManager->persist($cuota);
                $entityManager->flush();
                $numeroCuota++;
            }
        }




    }

    public function regenerarCuotasVirtualPos(Contrato $contrato,Configuracion $configuracion){
        $virtualPosLog = new VirtualPosLog();
        $entityManager = $this->getDoctrine()->getManager();
        $virtualPos =new VirtualPos($configuracion->getVirtualPosApiKey(),
                                    $configuracion->getVirtualPosSecretKey(),
                                    $configuracion->getVirtualPosPlan(),
                                    $configuracion->getVirtualPosUrl());

        // lo primero será anular los cargos que aun no se han cobrado.
        try{
            $response= $virtualPos->cancelarCargosFuturos($contrato->getSuscripcionId());
            $virtualPosLog->setExito(1);
            $virtualPosLog->setContrato($contrato);
            $virtualPosLog->setResponse(json_encode($response));
            $virtualPosLog->setRequest("");
            $virtualPosLog->setFechaRegistro(new \DateTime(date("Y-m-d H:i:s")));
            $entityManager->persist($virtualPosLog);
            $entityManager->flush();
        }catch(\Exception $e){
            $virtualPosLog->setExito(0);
            $virtualPosLog->setContrato($contrato);
            $virtualPosLog->setResponse($e->getMessage());
            $virtualPosLog->setRequest("");
            $virtualPosLog->setFechaRegistro(new \DateTime(date("Y-m-d H:i:s")));
            $entityManager->persist($virtualPosLog);
            $entityManager->flush();
        }

        //Seguno paso es crear las nuevas cuotas

        try{
            $detalleCuotas = $this->getDoctrine()->getRepository(Cuota::class)->findBy(["contrato"=>$contrato,"anular"=>null]);
            foreach ($detalleCuotas as $cuota) {
                $response = $virtualPos->crearCuota($cuota,$contrato->getSuscripcionId());
                $cuota->setInvoiceId($response["response"]["charge"]["id"]);
                $entityManager->persist($cuota);

                $virtualPosLogCuota = new VirtualPosLog();
                $virtualPosLogCuota->setExito(1);
                $virtualPosLogCuota->setContrato($contrato);
                $virtualPosLogCuota->setFechaRegistro(new \DateTime(date("Y-m-d")));
                $virtualPosLogCuota->setResponse(json_encode($response["response"]));
                $virtualPosLogCuota->setRequest($response["request"]);
                $entityManager->persist($virtualPosLogCuota);
                $entityManager->flush();
            }

        }catch(\Exception $e){
            $virtualPosLogCuota = new VirtualPosLog();
            $virtualPosLogCuota->setExito(0);
            $virtualPosLogCuota->setContrato($contrato);
            $virtualPosLogCuota->setFechaRegistro(new \DateTime(date("Y-m-d")));
            $virtualPosLogCuota->setResponse(json_encode($e->getMessage()));
            $virtualPosLogCuota->setRequest();
            $entityManager->persist($virtualPosLogCuota);
            $entityManager->flush();
        }



    }

    public function cancelarSuscripcion(Contrato $contrato,Configuracion $configuracion,Usuario $usuario)
    {
        $entityManager = $this->getDoctrine()->getManager();    
        if($contrato->getAceptaSuscripcion())
        {
            $suscripcionId=$contrato->getSuscripcionId();
              $virtualPosLog = new VirtualPosLog();
            try{
              
                $virtualPos =new VirtualPos($configuracion->getVirtualPosApiKey(),$configuracion->getVirtualPosSecretKey(),$configuracion->getVirtualPosPlan(),$configuracion->getVirtualPosUrl());
                if($suscripcionId!=""){
                    $response= $virtualPos->cancelarSuscripcion($suscripcionId);
                     $virtualPosLog->setExito(1);
                }else{
                    $response=["error"=>"no existe suscripcion activa"];
                     $virtualPosLog->setExito(0);
                }
               
                $virtualPosLog->setContrato($contrato);
                $virtualPosLog->setResponse(json_encode($response));
                $virtualPosLog->setRequest("");
                $virtualPosLog->setFechaRegistro(new \DateTime(date("Y-m-d H:i:s")));
                $entityManager->persist($virtualPosLog);
                $entityManager->flush();

                $contrato->setCancelaSuscripcion(1);
                $contrato->setUsuarioCancelaSuscripcion($usuario);
                $contrato->setEstadoSuscripcion("CANCELADA");
                $contrato->setSesionSuscripcionActiva(0);
                $contrato->setAceptaSuscripcion(0);

                $contrato->setSuscripcionId("");
                $entityManager->persist($contrato);
                $entityManager->flush();

                $historicoSuscripcion = new ContratoHistoricoSuscripcion();
                $historicoSuscripcion->setContrato($contrato);
                $historicoSuscripcion->setExito(true);
                $historicoSuscripcion->setFechaRegistro(new \DateTime(date("Y-m-d H:i:s")));
                $historicoSuscripcion->setObservacion("Usuario cancela suscripción de pago automático y se crea nuevo anexo");
                $historicoSuscripcion->setSuscripcionId("");
                $entityManager->persist($historicoSuscripcion);
                $entityManager->flush();


            }catch(\Exception $e)
            {
                $virtualPosLog->setExito(0);
                $virtualPosLog->setContrato($contrato);
                $virtualPosLog->setResponse($e->getMessage());
                $virtualPosLog->setRequest("");
                $virtualPosLog->setFechaRegistro(new \DateTime(date("Y-m-d H:i:s")));
                $entityManager->persist($virtualPosLog);
                $entityManager->flush();
            }
        }
    }

    public function crearSuscripcion(Contrato $contrato)
    {
        $entityManager = $this->getDoctrine()->getManager();    
        if($contrato->getAceptaSuscripcion()==null or ($contrato->getAceptaSuscripcion()==1 and $contrato->getCancelaSuscripcion()==1))
        {
            $historicoSuscripcion = new ContratoHistoricoSuscripcion();
            $historicoSuscripcion->setContrato($contrato);
            try{
                $contratoEstadoSuscripcion = $this->getDoctrine()->getRepository(ContratoEstadoSuscripcion::class)->find(1);

                $contrato->setAceptaSuscripcion(1);
                $contrato->setCancelaSuscripcion(null);
                $contrato->setSesionSuscripcion(uniqid());
                $contrato->setEstadoSuscripcion(null);
                $contrato->setSesionSuscripcionActiva(1);
                $contrato->setContratoEstadoSuscripcion($contratoEstadoSuscripcion);
                $entityManager->persist($contrato);
                $entityManager->flush();

                
                $historicoSuscripcion->setExito(true);
                $historicoSuscripcion->setFechaRegistro(new \DateTime(date("Y-m-d H:i:s")));
                $historicoSuscripcion->setObservacion("Usuario acepta suscripción de pago automático y se crea nuevo anexo");
                $historicoSuscripcion->setSuscripcionId("");
                
            }catch(\Exception $e)
            {
                $historicoSuscripcion->setExito(false);
                $historicoSuscripcion->setFechaRegistro(new \DateTime(date("Y-m-d H:i:s")));
                $historicoSuscripcion->setObservacion("Ha ocurrido un error: ".$e->getMessage());
                $historicoSuscripcion->setSuscripcionId("");
            }
            $entityManager->persist($historicoSuscripcion);
            $entityManager->flush();
        }

    }
}
