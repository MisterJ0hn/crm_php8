<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Configuracion del FTP al que el comando EnvioCsvResumenAFtp envia el csv de resumen causas.
 */
final class Version20260819120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Agrega campos ftp a configuracion para envio de csv resumen causas';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE configuracion
            ADD ftp_host VARCHAR(255) DEFAULT NULL,
            ADD ftp_puerto INT DEFAULT NULL,
            ADD ftp_usuario VARCHAR(255) DEFAULT NULL,
            ADD ftp_clave VARCHAR(255) DEFAULT NULL,
            ADD ftp_directorio VARCHAR(255) DEFAULT NULL,
            ADD ftp_ssl TINYINT(1) DEFAULT NULL,
            ADD ftp_pasivo TINYINT(1) DEFAULT NULL');
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE configuracion
            DROP ftp_host,
            DROP ftp_puerto,
            DROP ftp_usuario,
            DROP ftp_clave,
            DROP ftp_directorio,
            DROP ftp_ssl,
            DROP ftp_pasivo');
    }
}
