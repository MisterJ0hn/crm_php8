<?php

namespace App\Controller;

use App\Repository\AgendaObservacionRepository;
use App\Repository\AgendaRepository;
use DateInterval;
use DatePeriod;
use DateTime;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/informe_seguimiento')]
class InformeSeguimientoController extends BaseController
{
    #[Route(path: '/', name: 'informe_seguimiento_index', methods: ['GET'])]
    public function index(Request $request,
                            AgendaRepository $agendaRepository,
                            AgendaObservacionRepository $agendaObservacionRepository,
                            PaginatorInterface $paginator): Response
    {
        $this->denyAccessUnlessGranted('view','informe_seguimiento');

        $user=$this->getUser();

        $aux_fecha = explode(' - ', (string) $request->query->get('bFecha', ''));
        if (count($aux_fecha) === 2 && strtotime($aux_fecha[0]) && strtotime($aux_fecha[1])) {
            $dateInicio = date('Y-m-d', strtotime($aux_fecha[0]));
            $dateFin    = date('Y-m-d', strtotime($aux_fecha[1]));
        } else {
            $dateInicio = date('Y-m-d', strtotime('-11 days'));
            $dateFin    = date('Y-m-d');
        }

        $inicio       = new DateTime($dateInicio);
        $finExclusivo = (new DateTime($dateFin))->modify('+1 day');
        $empresa      = $user->getEmpresaActual();

        /**
         * Seguimiento por día: 1 consulta agrupada, sin tablas temporales.
         * Se rellenan en PHP los días sin datos con ceros.
         */
        $porFecha = [];
        foreach ($agendaRepository->findSeguimientoPorDia($empresa, $inicio, $finExclusivo) as $row) {
            $porFecha[(string) $row['fecha']] = $row;
        }

        $seguimientos = [];
        foreach (new DatePeriod($inicio, new DateInterval('P1D'), $finExclusivo) as $dia) {
            $row = $porFecha[$dia->format('Y-m-d')] ?? null;
            $seguimientos[] = [
                0 => ['fechaCarga' => $dia],
                1 => (int) ($row['sinAtencion'] ?? 0),
                2 => (int) ($row['a24h'] ?? 0),
                3 => (int) ($row['a48h'] ?? 0),
                4 => (int) ($row['masDe48h'] ?? 0),
            ];
        }
        $qdias = count($seguimientos);

        $infSeguimientos = $paginator->paginate(
            $seguimientos,
            $request->query->getInt('page', 1),
            6
        );

        /**
         * Abogados agendados / prospectos: 2 consultas agrupadas.
         */
        $informes = [];
        foreach ($agendaObservacionRepository->findResumenAgendadosPorAbogado($inicio, $finExclusivo) as $row) {
            $informes[] = [
                0 => ['abogado' => $row[0]],  // Usuario (o null si fue eliminado)
                'agendados' => (int) $row['agendados'],
                'prospectos' => (int) $row['prospectos'],
            ];
        }
        $totales = $agendaObservacionRepository->totalesAgendados($inicio, $finExclusivo);

        /**
         * No califica
         */
        $criterioAvanzado = [
            ['a.fechaCarga', '<=', "'$dateFin 23:59:59'"],
            ['a.fechaCarga', '>=', "'$dateInicio'"],
        ];
        $nocalifica = $agendaRepository->findByNocalifica(['status' => 9], null, null, $criterioAvanzado);
        $nocalificaNull = $agendaRepository->findByNocalificaSubStatusNulls(['status' => 9], null, null, $criterioAvanzado);

        $totalLeads = $agendaRepository->countLeadsPeriodo($empresa, $inicio, $finExclusivo);

        return $this->render('informe_seguimiento/index.html.twig', [
            'pagina' => 'Jefatura',
            'infSeguimientos'=>$infSeguimientos,
            'infSeguimientosGraf'=>$seguimientos,
            'total_agendado'=>$totales['agendados'],
            'total_prospectos'=>$totales['prospectos'],
            'informeAgendados'=>$informes,
            'nocalifica'=>$nocalifica,
            'nocalificaNull'=>$nocalificaNull,
            'total_leads'=>$totalLeads,
            'dateInicio'=>$dateInicio,
            'dateFin'=>$dateFin,
            'qdias'=>$qdias
        ]);
    }
}
