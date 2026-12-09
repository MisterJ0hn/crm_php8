<?php

namespace App\Command;

use App\Security\Cifrado;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Backfill único: cifra (AES-256-GCM) nombre_cliente, email_cliente y telefono_cliente
 * de "agenda" y calcula nombre_cliente_hash / email_cliente_hash / telefono_cliente_hash.
 *
 * Usa DBAL directo (no el ORM) y es idempotente: correrlo dos veces no vuelve a cifrar
 * lo ya cifrado. Requiere la migración Version20261117120000.
 */
#[AsCommand(name: 'app:cifrar-datos-agenda', description: 'Cifra (backfill) nombre/email/telefono de cliente en agenda y calcula sus hashes')]
class CifrarDatosAgendaCommand extends Command
{
    private Connection $conexion;

    public function __construct(EntityManagerInterface $em)
    {
        $this->conexion = $em->getConnection();
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Se procesa en lotes por id (keyset) para no cargar toda la tabla en memoria.
        $total = (int) $this->conexion->fetchOne('SELECT COUNT(*) FROM agenda');
        $io->text(sprintf('agenda: %d filas encontradas.', $total));
        $progreso = $io->createProgressBar($total);
        $actualizadas = 0;
        $ultimoId = 0;
        $tamanoLote = 1000;
        $cantidad = 0;

        do {
            $filas = $this->conexion->fetchAllAssociative(
                'SELECT id, nombre_cliente, email_cliente, telefono_cliente,
                        nombre_cliente_hash, email_cliente_hash, telefono_cliente_hash
                 FROM agenda WHERE id > ? ORDER BY id ASC LIMIT ' . $tamanoLote,
                [$ultimoId]
            );

            $this->conexion->beginTransaction();
            foreach ($filas as $fila) {
                $ultimoId = (int) $fila['id'];
                $nombre = $this->obtenerPlano($fila['nombre_cliente']);
                $email = $this->obtenerPlano($fila['email_cliente']);
                $telefono = $this->obtenerPlano($fila['telefono_cliente']);

                $datos = [
                    'nombre_cliente' => Cifrado::pareceCifrado($fila['nombre_cliente']) ? null : Cifrado::encrypt($nombre),
                    'email_cliente' => Cifrado::pareceCifrado($fila['email_cliente']) ? null : Cifrado::encrypt($email),
                    'telefono_cliente' => Cifrado::pareceCifrado($fila['telefono_cliente']) ? null : Cifrado::encrypt($telefono),
                    'nombre_cliente_hash' => $fila['nombre_cliente_hash'] ?? Cifrado::hash($nombre, 'nombre'),
                    'email_cliente_hash' => $fila['email_cliente_hash'] ?? Cifrado::hash($email, 'correo'),
                    'telefono_cliente_hash' => $fila['telefono_cliente_hash'] ?? Cifrado::hash($telefono, 'telefono'),
                ];

                $datos = array_filter($datos, static fn ($valor) => $valor !== null);

                if (!empty($datos)) {
                    $this->conexion->update('agenda', $datos, ['id' => $fila['id']]);
                    $actualizadas++;
                }

                $progreso->advance();
            }
            $this->conexion->commit();
            $cantidad = count($filas);
            unset($filas);
        } while ($cantidad === $tamanoLote);

        $progreso->finish();
        $io->newLine(2);
        $io->success(sprintf('Backfill de agenda finalizado. Filas actualizadas: %d.', $actualizadas));

        return 0;
    }

    private function obtenerPlano(?string $valor): ?string
    {
        return Cifrado::pareceCifrado($valor) ? Cifrado::decrypt($valor) : $valor;
    }
}
