<?php

namespace App\Controller;

use App\Entity\Contrato;
use App\Entity\Modulo;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Recibe un Excel con el folio en la primera columna y devuelve el mismo Excel
 * con los datos del cliente (nombre, RUT, correo, teléfono) en las columnas B a E.
 *
 * Requiere el módulo "Completar_Folios" registrado en BD (tabla modulo + modulo_per)
 * con permiso 'view' para los usuarios autorizados, ya que expone datos personales.
 */
#[Route(path: '/completar_folios')]
class CompletarFoliosController extends BaseController
{
    private const MODULO = 'Completar_Folios';
    private const MAX_FILAS = 20000;

    #[Route(path: '/', name: 'completar_folios_index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $this->verificarAcceso();

        if (!$request->isMethod('POST')) {
            return $this->render('completar_folios/index.html.twig', ['error' => null]);
        }

        if (!$this->isCsrfTokenValid('completar_folios', (string) $request->request->get('_token'))) {
            return $this->render('completar_folios/index.html.twig', ['error' => 'Token inválido, recargue la página.'], new Response('', 400));
        }

        $archivo = $request->files->get('archivo');
        if (!$archivo || !$archivo->isValid() || !in_array(strtolower($archivo->getClientOriginalExtension()), ['xlsx', 'xls'], true)) {
            return $this->render('completar_folios/index.html.twig', ['error' => 'Suba un archivo Excel (.xlsx o .xls).'], new Response('', 400));
        }

        try {
            $spreadsheet = IOFactory::load($archivo->getPathname());
        } catch (\Throwable $e) {
            return $this->render('completar_folios/index.html.twig', ['error' => 'No se pudo leer el Excel.'], new Response('', 400));
        }
        $sheet = $spreadsheet->getActiveSheet();
        $ultima = $sheet->getHighestDataRow();
        if ($ultima > self::MAX_FILAS) {
            return $this->render('completar_folios/index.html.twig', ['error' => 'Máximo ' . self::MAX_FILAS . ' filas.'], new Response('', 400));
        }

        $conEncabezado = (bool) $request->request->get('encabezado');
        $primera = $conEncabezado ? 2 : 1;

        // 1. Leer folios de la columna A
        $folios = [];
        for ($r = $primera; $r <= $ultima; $r++) {
            $f = $this->normalizarFolio($sheet->getCell('A' . $r)->getValue());
            if ($f !== '') {
                $folios[$f] = true;
            }
        }

        // 2. Buscar contratos por folio (en lotes) y quedarse con el primero por folio
        $porFolio = [];
        $em = $this->getDoctrine()->getManager();
        foreach (array_chunk(array_keys($folios), 500) as $lote) {
            $contratos = $em->createQueryBuilder()
                ->select('c', 'cl')
                ->from(Contrato::class, 'c')
                ->leftJoin('c.cliente', 'cl')
                ->where('c.folio IN (:folios)')
                ->setParameter('folios', $lote)
                ->orderBy('c.id', 'ASC')
                ->getQuery()
                ->getResult();
            foreach ($contratos as $c) {
                $key = $this->normalizarFolio($c->getFolio());
                if (!isset($porFolio[$key])) {
                    $porFolio[$key] = $c;
                }
            }
        }

        // 3. Escribir columnas B..E
        if ($conEncabezado) {
            foreach (['B' => 'Cliente', 'C' => 'RUT', 'D' => 'Correo', 'E' => 'Teléfono'] as $col => $titulo) {
                $sheet->setCellValue($col . '1', $titulo);
            }
        }
        for ($r = $primera; $r <= $ultima; $r++) {
            $f = $this->normalizarFolio($sheet->getCell('A' . $r)->getValue());
            if ($f === '') {
                continue;
            }
            $cliente = isset($porFolio[$f]) ? $porFolio[$f]->getCliente() : null;
            if (!$cliente) {
                $sheet->setCellValue('B' . $r, isset($porFolio[$f]) ? 'Sin cliente' : 'Folio no encontrado');
                continue;
            }
            $sheet->setCellValue('B' . $r, $cliente->getNombre());
            // Como texto explícito para no perder ceros ni convertir el RUT/teléfono en números
            $sheet->setCellValueExplicit('C' . $r, (string) $cliente->getRut(), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $r, (string) $cliente->getCorreo(), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E' . $r, (string) $cliente->getTelefono(), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }

        $nombre = 'folios_completados_' . date('Ymd_His') . '.xlsx';
        $response = new StreamedResponse(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        });
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $nombre . '"');
        $response->headers->set('Cache-Control', 'no-store');
        return $response;
    }

    private function verificarAcceso(): void
    {
        // PrincipalVoter falla si el Modulo no existe, por eso se verifica antes.
        $modulo = $this->getDoctrine()->getRepository(Modulo::class)->findOneBy(['nombre' => self::MODULO]);
        if (!$modulo) {
            throw $this->createAccessDeniedException('El módulo ' . self::MODULO . ' no está registrado.');
        }
        $this->denyAccessUnlessGranted('view', self::MODULO);
    }

    private function normalizarFolio(mixed $valor): string
    {
        if ($valor === null) {
            return '';
        }
        if (is_float($valor) && floor($valor) == $valor) {
            $valor = (int) $valor; // 1234.0 -> 1234
        }
        return trim((string) $valor);
    }
}
