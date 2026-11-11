<?php

namespace App\Command;

use App\Repository\ConfiguracionRepository;
use App\Repository\ContratoRepository;
use App\Repository\UsuarioGrupoRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'EnvioContratoConsultorAFtp', description: 'Genera los csv de contrato consultor (prime, preferente, morosos) y los envia al ftp configurable en configuraciones')]
class EnvioContratoConsultorAFtpCommand extends Command
{
    // Civil
    private const CUENTAS_CIVIL = '1,2,3,10';

    private const TABS = ['prime', 'preferente', 'morosos'];

    private $configuracionRepository;
    private $contratoRepository;
    private $usuarioGrupoRepository;

    public function __construct(
        ConfiguracionRepository $configuracionRepository,
        ContratoRepository $contratoRepository,
        UsuarioGrupoRepository $usuarioGrupoRepository
    ) {
        $this->configuracionRepository = $configuracionRepository;
        $this->contratoRepository = $contratoRepository;
        $this->usuarioGrupoRepository = $usuarioGrupoRepository;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Genera los csv pero no los sube al ftp')
            ->addOption('empresa', null, InputOption::VALUE_REQUIRED, 'Id de la empresa a exportar (por defecto todas)')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $empresa = $input->getOption('empresa');
        $empresa = $empresa !== null ? (int) $empresa : null;

        $configuracion = $this->configuracionRepository->find(1);
        if (!$configuracion) {
            $io->error('No existe la configuración (id=1).');
            return 1;
        }
        if (!$dryRun && (!$configuracion->getFtpConsultorHost() || !$configuracion->getFtpConsultorUsuario())) {
            $io->error('Falta configurar host y usuario del FTP Contrato Consultor en Configuración.');
            return 1;
        }

        // nombreRemoto => archivoLocal
        $archivos = [];

        try {
            foreach (self::TABS as $tab) {
                $archivoLocal = tempnam(sys_get_temp_dir(), 'consultor_');
                $nombreRemoto = 'ContratoConsultor_' . $tab . '_' . date('Ymd') . '.csv';
                $archivos[$nombreRemoto] = $archivoLocal;

                $total = $this->generarCsv($archivoLocal, $tab, $empresa, $configuracion->getDeudaMinima());
                $io->note(sprintf('CSV %s generado con %d filas: %s', $tab, $total, $archivoLocal));
            }

            if ($dryRun) {
                $io->success('Dry-run: no se subió al FTP. Los archivos temporales se conservan en las rutas indicadas.');
                $archivos = [];
                return 0;
            }

            $error = $this->subirAFtp($configuracion, $archivos);
            if ($error !== null) {
                $io->error($error);
                return 1;
            }

            $io->success(sprintf('Archivos %s enviados a %s', implode(', ', array_keys($archivos)), $configuracion->getFtpConsultorHost()));
            return 0;
        } finally {
            foreach ($archivos as $archivoLocal) {
                if (file_exists($archivoLocal)) {
                    unlink($archivoLocal);
                }
            }
        }
    }

    /**
     * Misma regla de negocio que ContratoConsultorController::tabData / tabExport, sin filtros de buscador
     * (companias civil y rango de fechas de los ultimos 24 meses).
     *
     * @return int cantidad de filas escritas
     */
    private function generarCsv(string $archivoLocal, string $tab, ?int $empresa, ?int $deudaMinima): int
    {
        $dateInicio = date('Y-m-d', mktime(0, 0, 0, date('m'), date('d'), date('Y')) - 60 * 60 * 24 * 30 * 24);
        $dateFin = date('Y-m-d');
        $otros = "c.fechaCreacion BETWEEN '$dateInicio' AND '$dateFin 23:59:59'";

        // Cuota pendiente: no anulada y con saldo
        $cuotaPendienteCond = "(cuo.anular IS NULL OR cuo.anular = false) AND (cuo.pagado IS NULL OR cuo.monto > cuo.pagado)";
        $enVencimientoCond = "DATEDIFF(CURRENT_DATE(), cuo.fechaPago) >= v.valMin AND (v.valMax IS NULL OR DATEDIFF(CURRENT_DATE(), cuo.fechaPago) <= v.valMax) AND v.id IN (1, 2)";

        if ($tab === 'morosos') {
            $tabCondicion = "EXISTS (
                SELECT cuo.id FROM App\\Entity\\Cuota cuo, App\\Entity\\Vencimiento v
                WHERE cuo.contrato = c AND $cuotaPendienteCond AND $enVencimientoCond
            )";
        } elseif ($tab === 'prime') {
            $tabCondicion = "NOT EXISTS (
                SELECT cuo.id FROM App\\Entity\\Cuota cuo
                WHERE cuo.contrato = c AND $cuotaPendienteCond
            ) AND c.fechaDesiste IS NULL";
        } else {
            $tabCondicion = "EXISTS (
                SELECT cuo.id FROM App\\Entity\\Cuota cuo
                WHERE cuo.contrato = c AND $cuotaPendienteCond
            ) AND NOT EXISTS (
                SELECT cu2.id FROM App\\Entity\\Cuota cu2, App\\Entity\\Vencimiento v2
                WHERE cu2.contrato = c AND (cu2.anular IS NULL OR cu2.anular = false)
                AND (cu2.pagado IS NULL OR cu2.monto > cu2.pagado+" . (int) $deudaMinima . ")
                AND DATEDIFF(CURRENT_DATE(), cu2.fechaPago) >= v2.valMin
                AND (v2.valMax IS NULL OR DATEDIFF(CURRENT_DATE(), cu2.fechaPago) <= v2.valMax)
            ) AND c.fechaDesiste IS NULL";
        }

        $fecha = "(datediff(now(),c.fechaCreacion)/30 <= c.vigencia
                    OR EXISTS(SELECT ca FROM App\\Entity\\ContratoAnexo ca WHERE ca.contrato=c and datediff(now(),ca.fechaCreacion)/30 <= ca.vigencia)
                )";

        $otros = "($otros) AND $tabCondicion AND $fecha";

        $query = $this->contratoRepository->findConsultorQuery(null, $empresa, self::CUENTAS_CIVIL, null, $otros);

        $fh = fopen($archivoLocal, 'w');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Folio', 'Grupo', 'Cliente', 'Email','Consultor','Tramitador']);
        $total = 0;
        foreach ($query->toIterable() as $contrato) {
            $cliente = $contrato->getCliente();
            $usuarioGrupo=null;
            if($contrato->getGrupo() != null){
                $usuarioGrupo =$this->usuarioGrupoRepository->findOneBy(['grupo'=>$contrato->getGrupo()->getId()]);
            }
           
            fputcsv($fh, [
                $contrato->getFolio(),
                $contrato->getGrupo() ? $contrato->getGrupo()->getId() : '',
                $cliente ? $cliente->getNombre() : '',
                $cliente ? $cliente->getCorreo() : '',
                $usuarioGrupo ? $usuarioGrupo->getUsuario()->getNombre(): '',
                $contrato->getTramitador()? $contrato->getTramitador()->getNombre():''
            ]);
            $total++;
        }
        fclose($fh);

        return $total;
    }

    /**
     * @param array<string,string> $archivos nombreRemoto => archivoLocal
     * @return string|null mensaje de error, o null si se subieron todos correctamente
     */
    private function subirAFtp($configuracion, array $archivos): ?string
    {
        $host = $configuracion->getFtpConsultorHost();
        $puerto = $configuracion->getFtpConsultorPuerto() ?: 21;

        $conn = $configuracion->getFtpConsultorSsl()
            ? @ftp_ssl_connect($host, $puerto, 30)
            : @ftp_connect($host, $puerto, 30);
        if (!$conn) {
            return sprintf('No se pudo conectar a %s:%d', $host, $puerto);
        }

        try {
            if (!@ftp_login($conn, $configuracion->getFtpConsultorUsuario(), (string) $configuracion->getFtpConsultorClave())) {
                return 'Credenciales FTP inválidas.';
            }
            ftp_pasv($conn, (bool) $configuracion->getFtpConsultorPasivo());

            if ($configuracion->getFtpConsultorDirectorio() && !@ftp_chdir($conn, $configuracion->getFtpConsultorDirectorio())) {
                return sprintf('No existe el directorio remoto %s', $configuracion->getFtpConsultorDirectorio());
            }
            foreach ($archivos as $nombreRemoto => $archivoLocal) {
                if (!@ftp_put($conn, $nombreRemoto, $archivoLocal, FTP_BINARY)) {
                    return sprintf('Falló la subida de %s al FTP.', $nombreRemoto);
                }
            }
            return null;
        } finally {
            ftp_close($conn);
        }
    }
}
