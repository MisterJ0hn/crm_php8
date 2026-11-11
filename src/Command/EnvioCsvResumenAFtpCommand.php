<?php

namespace App\Command;


use Symfony\Component\Console\Attribute\AsCommand;
use App\Repository\AgendaRepository;
use App\Repository\ConfiguracionRepository;
use App\Repository\VwClientesActivosFinalRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'EnvioCsvResumenAFtp', description: 'Comando para enviar csv de resumen causas a ftp configurable en configuraciones')]
class EnvioCsvResumenAFtpCommand extends Command
{
    // Civil
    private const CUENTAS_CIVIL = '1,2,3,10';

    private $configuracionRepository;
    private $vwClientesActivosFinalRepository;
    private $agendaRepository;

    public function __construct(
        ConfiguracionRepository $configuracionRepository,
        VwClientesActivosFinalRepository $vwClientesActivosFinalRepository,
        AgendaRepository $agendaRepository
    ) {
        $this->configuracionRepository = $configuracionRepository;
        $this->vwClientesActivosFinalRepository = $vwClientesActivosFinalRepository;
        $this->agendaRepository = $agendaRepository;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Genera el csv pero no lo sube al ftp')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');

        $configuracion = $this->configuracionRepository->find(1);
        if (!$configuracion) {
            $io->error('No existe la configuración (id=1).');
            return 1;
        }
        if (!$dryRun && (!$configuracion->getFtpHost() || !$configuracion->getFtpUsuario())) {
            $io->error('Falta configurar host y usuario FTP en Configuración.');
            return 1;
        }

        $listado = $this->vwClientesActivosFinalRepository->findByCuentas(self::CUENTAS_CIVIL, 'clientesAlDiaVIP');

        $archivoLocal = tempnam(sys_get_temp_dir(), 'resumen_');
        $nombreRemoto = 'ResumenCivil_ClientesAlDiaVIP_' . date('Ymd') . '.csv';

        try {
            $fh = fopen($archivoLocal, 'w');
            fwrite($fh, "\xEF\xBB\xBF");
            fputcsv($fh, ['Materia', 'AgendaId', 'Folio', 'FechaCto', 'Tramitador', 'Cerrador', 'Activo', 'Moroso', 'VIP', 'Rol/Rit', 'C.Finalizada', 'Telefono Cliente', 'Ult.Observacion']);
            foreach ($listado as $fila) {
                $agenda = $this->agendaRepository->find($fila->getAgendaId());
                $contrato = $agenda ? $agenda->getContrato() : null;
                $cliente = $contrato ? $contrato->getCliente() : null;
                $fechaCto = $fila->getFechaCto();
                fputcsv($fh, [
                    $fila->getCuentaNombre(),
                    $fila->getAgendaId(),
                    $fila->getFolio(),
                    $fechaCto instanceof \DateTimeInterface ? $fechaCto->format('d-m-Y H:i:s') : $fechaCto,
                    $fila->getTramitador(),
                    $fila->getCerrador(),
                    $fila->getActivo(),
                    $fila->getMoroso(),
                    $fila->getVip(),
                    '',
                    $fila->getCausaFinalizada(),
                    $cliente ? $cliente->getTelefono() : '',
                    $fila->getDiasUltObservacion(),
                ]);
            }
            fclose($fh);

            $io->note(sprintf('CSV generado con %d filas: %s', count($listado), $archivoLocal));

            if ($dryRun) {
                $io->success('Dry-run: no se subió al FTP. El archivo temporal se conserva en la ruta indicada.');
                $archivoLocal = null;
                return 0;
            }

            $error = $this->subirAFtp($configuracion, $archivoLocal, $nombreRemoto);
            if ($error !== null) {
                $io->error($error);
                return 1;
            }

            $io->success(sprintf('Archivo %s enviado a %s', $nombreRemoto, $configuracion->getFtpHost()));
            return 0;
        } finally {
            if ($archivoLocal && file_exists($archivoLocal)) {
                unlink($archivoLocal);
            }
        }
    }

    /**
     * @return string|null mensaje de error, o null si se subió correctamente
     */
    private function subirAFtp($configuracion, string $archivoLocal, string $nombreRemoto): ?string
    {
        $host = $configuracion->getFtpHost();
        $puerto = $configuracion->getFtpPuerto() ?: 21;

        $conn = $configuracion->getFtpSsl()
            ? @ftp_ssl_connect($host, $puerto, 30)
            : @ftp_connect($host, $puerto, 30);
        if (!$conn) {
            return sprintf('No se pudo conectar a %s:%d', $host, $puerto);
        }

        try {
            if (!@ftp_login($conn, $configuracion->getFtpUsuario(), (string) $configuracion->getFtpClave())) {
                return 'Credenciales FTP inválidas.';
            }
            ftp_pasv($conn, (bool) $configuracion->getFtpPasivo());

            if ($configuracion->getFtpDirectorio() && !@ftp_chdir($conn, $configuracion->getFtpDirectorio())) {
                return sprintf('No existe el directorio remoto %s', $configuracion->getFtpDirectorio());
            }
            if (!@ftp_put($conn, $nombreRemoto, $archivoLocal, FTP_BINARY)) {
                return 'Falló la subida del archivo al FTP.';
            }
            return null;
        } finally {
            ftp_close($conn);
        }
    }
}
