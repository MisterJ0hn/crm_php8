<?php

namespace App\Service;

use ApiPlatform\Core\Bridge\Symfony\Bundle\Test\Response;
use App\Entity\AderesoLog;
use App\Entity\Agenda;
use App\Entity\MovatecLog;
use App\Entity\ResponseEnvio;
use App\Entity\ResponseLogin;
use App\Repository\ConfiguracionRepository;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use Symfony\Component\DependencyInjection\ContainerInterface;

class Adereso{
    public $url = "https://";
    public $apiKey= "";

    const HSM_PARAMETRO_NO_INFORMADO = "No informado";

    //JRM: texto con que se identifican en adereso_log los casos en que el formulario no trae alguna de las respuestas
    const LOG_PARAMETROS_NO_INFORMADOS = "PARAMETROS NO INFORMADOS";

    //JRM: fragmentos (normalizados) que identifican cada pregunta del formulario,
    //en el orden en que la plantilla de whatsapp espera los parameters. El formulario
    //ha usado distintas redacciones para la misma pregunta, por eso cada posicion
    //acepta varias alternativas: basta con que la respuesta venga en cualquiera de ellas.
    const HSM_PREGUNTAS = [
        ["monto total aproximado de sus deudas", "monto total de su deuda"],
        ["instituciones distintas les debe dinero", "entidad le debe principalmente"],
        ["hace cuanto dejo de pagar", "tiempo lleva sin pagar sus cuotas"],
    ];

    private $container;
    private $configuracionRepository;


    public function __construct(ContainerInterface $container, ConfiguracionRepository $configuracionRepository){
        $this->container = $container;
        $this->configuracionRepository = $configuracionRepository;

    }

    /**
     * Normaliza el texto de una pregunta para poder compararla: minusculas, sin acentos y sin signos
     */
    private function normalizarPregunta($pregunta){
        $pregunta = mb_strtolower($pregunta, 'UTF-8');
        $pregunta = strtr($pregunta, [
            'á'=>'a', 'é'=>'e', 'í'=>'i', 'ó'=>'o', 'ú'=>'u', 'ü'=>'u', 'ñ'=>'n',
            '¿'=>' ', '?'=>' ', '¡'=>' ', '!'=>' ', '('=>' ', ')'=>' ', ','=>' ',
            '.'=>' ', ':'=>' ', ';'=>' ',
        ]);

        return trim(preg_replace('/\s+/', ' ', $pregunta));
    }

    /**
     * Convierte el html de obs_formulario (<strong>pregunta</strong>:respuesta<br>)
     * en un arreglo [pregunta_normalizada => respuesta]
     */
    private function parsearObsFormulario($obsFormulario){
        $respuestas = [];
        if($obsFormulario == null || trim($obsFormulario) == ""){
            return $respuestas;
        }

        preg_match_all('/<strong>(.*?)<\/strong>\s*:\s*(.*?)(?=<br\s*\/?>|$)/is', $obsFormulario, $matches, PREG_SET_ORDER);
        foreach($matches as $match){
            $pregunta = trim(strip_tags(html_entity_decode($match[1], ENT_QUOTES, 'UTF-8')));
            $respuesta = trim(strip_tags(html_entity_decode($match[2], ENT_QUOTES, 'UTF-8')));
            if($pregunta == ""){
                continue;
            }
            $respuestas[$this->normalizarPregunta($pregunta)] = $respuesta;
        }

        return $respuestas;
    }

    /**
     * Devuelve los parameters de los hsm en el orden de self::HSM_PREGUNTAS.
     * Si una respuesta no viene o esta vacia se usa self::HSM_PARAMETRO_NO_INFORMADO.
     */
    private function getParametrosFormulario($agenda){
        $respuestas = $agenda ? $this->parsearObsFormulario($agenda->getObsFormulario()) : [];
        $parametros = [];
        $parametros[] = $agenda->getNombreCliente();
        $noInformados = [];
        foreach(self::HSM_PREGUNTAS as $alternativas){
            $valor = self::HSM_PARAMETRO_NO_INFORMADO;
            foreach($respuestas as $pregunta => $respuesta){
                if($respuesta == ""){
                    continue;
                }
                foreach($alternativas as $fragmento){
                    if(strpos($pregunta, $fragmento) !== false){
                        $valor = $respuesta;
                        break 2;
                    }
                }
            }
            if($valor == self::HSM_PARAMETRO_NO_INFORMADO){
                $noInformados[] = $alternativas[0];
            }
            $parametros[] = $valor;
        }

        if(count($noInformados) > 0){
            $this->logParametrosNoInformados($agenda, $noInformados);
        }

        return $parametros;
    }

    /**
     * Registra en adereso_log los casos en que el obs_formulario no trae alguna de las respuestas
     * que necesitan los hsm, para poder revisar despues que llego desde el formulario.
     * Se graba con exito nulo para no confundirlo con los envios a la api.
     */
    private function logParametrosNoInformados($agenda, $noInformados){
        $entityManager = $this->container->get('doctrine')->getManager();

        $log = new AderesoLog();
        $log->setFechaRegistro(new \DateTime(date("Y-m-d H:i")));
        if($agenda){
            $log->setAgenda($agenda);
            $log->setRequest($agenda->getObsFormulario());
        }
        $log->setResponse(self::LOG_PARAMETROS_NO_INFORMADOS.": ".implode(" / ", $noInformados));
        $log->setExito(null);

        $entityManager->persist($log);
        $entityManager->flush();
    }

    public function iniciar_conversacion($agendaId){
        $entityManager=$this->container->get('doctrine')->getManager();
       
        /*
        $configuracion = $this->configuracionRepository->find(1);

        $em=$this->container->get('doctrine');
        $agenda=$em->getRepository(Agenda::class)->find($agendaId);

        $log =new AderesoLog();
        $log->setFechaRegistro(new \DateTime(date("Y-m-d H:i")));
        if($agenda){
            $log->setAgenda($agenda);
        }
        $responseEnvio = new ResponseEnvio();
                
        $client = new \GuzzleHttp\Client(); 
        try {
            if($configuracion->getAderesoUrl() != null){
                $this->url=$configuracion->getAderesoUrl();
            }
            if($configuracion->getAderesoApiKey() != null){
                $this->apiKey=$configuracion->getAderesoApiKey();
            }
           
            //JRM: los parameters salen de las respuestas del formulario guardadas en obs_formulario
            $parametros = $this->getParametrosFormulario($agenda);
            $header = [
                "type" => "text",
                "text" => $agenda->getNombreCliente(),
            ];

            $payload = [
                "account" => "56931417655",
                "phone" => str_replace("+","",$agenda->getTelefonoCliente()),
                "department_id" => 4236,
                "agent_email" => $agenda->getAgendador()->getCorreo(),
                "should_reply_bot" => false,
                "second_delay_minutes" => 2,
                "third_delay_minutes" => 4,
                "first_hsm" => [
                    "name" => "bienvenida_lead_ad",
                    "parameters" => $parametros,
                ],
                "second_hsm" => [
                    "name" => "seguimiento_no_contesta_asistencia_deudores",                    
                    "parameters" => $parametros,
                ],
                "third_hsm" => [
                    "name" => "seguimiento_2_no_contesta",
                    "parameters" => $parametros,
                ],
            ];
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $log->setRequest($body);
            $response = $client->request('POST',$this->url.'/messages/send-triple-hsm', 
            [
            'body'=>$body,
            'headers' =>[
                'Content-Type' => 'application/json',
                'Authorization' => 'Key '.$this->apiKey,
                ],
            ]);
           
            if($response->getStatusCode()==200){                
                $log->setExito(1);                    
                $log->setResponse($response->getBody());                            
            }else{
                $log->setExito(0);                    
                $log->setResponse($response->getBody());                            
            }
            $entityManager->persist($log);
            $entityManager->flush();        
            return $response->getBody();
        } catch (Exception $e) {
            //throw $th;
            
            $responseEnvio->setExito(0);
            $responseEnvio->setMensaje( $e->getMessage());
            $log->setExito(0);                    
            $log->setResponse($e->getMessage());
            $entityManager->persist($log);
            $entityManager->flush();      
            return $e->getMessage();
        }        */
        return "Desactivado";
    }

    public function reasingar_ticket($agendaId)
    {
        /*$entityManager=$this->container->get('doctrine')->getManager();       
        $configuracion = $this->configuracionRepository->find(1);
        $em=$this->container->get('doctrine');
        $agenda=$em->getRepository(Agenda::class)->find($agendaId);
        $log =new AderesoLog();
        $log->setFechaRegistro(new \DateTime(date("Y-m-d H:i")));
        if($agenda){
            $log->setAgenda($agenda);
        }
        $responseEnvio = new ResponseEnvio();
        $client = new \GuzzleHttp\Client(); 
        try{
            if($configuracion->getAderesoUrl() != null){
                    $this->url=$configuracion->getAderesoUrl();
            }
            if($configuracion->getAderesoApiKey() != null){
                $this->apiKey=$configuracion->getAderesoApiKey();
            }
            $body='{
                    "agent_email": "'.$agenda->getAbogado()->getCorreo().'",
                    "include_manual_assignment": true,
                    "department_id": 4237
                    }';
            $log->setRequest($body);
            $response = $client->request('POST',$this->url.'/v2/ticket/'.$agenda->getAderesoTicketId().'/reassign/', 
            [
            'body'=>$body,
            'headers' =>[
                'Content-Type' => 'application/json',
                'Authorization' => 'Key '.$this->apiKey,
                ],
            ]);
            if($response->getStatusCode()==200){                
                $log->setExito(1);                    
                $log->setResponse($response->getBody());                            
            }else{
                $log->setExito(0);                    
                $log->setResponse($response->getBody());                            
            }
            $entityManager->persist($log);
            $entityManager->flush();        
            return $response->getBody();
        }catch(\Exception $e){
            $responseEnvio->setExito(0);
            $responseEnvio->setMensaje( $e->getMessage());
            $log->setExito(0);                    
            $log->setResponse($e->getMessage());
            $entityManager->persist($log);
            $entityManager->flush();      
            return $e->getMessage();
        }
            */
        return "Desactivado";
    }
    

}