<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Configuracion del FTP al que el comando EnvioContratoConsultorAFtp envia los csv de contrato consultor.
 */
final class Version20261026120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Agrega campos ftp_consultor a configuracion para envio de csv contrato consultor';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE configuracion
            ADD ftp_consultor_host VARCHAR(255) DEFAULT NULL,
            ADD ftp_consultor_puerto INT DEFAULT NULL,
            ADD ftp_consultor_usuario VARCHAR(255) DEFAULT NULL,
            ADD ftp_consultor_clave VARCHAR(255) DEFAULT NULL,
            ADD ftp_consultor_directorio VARCHAR(255) DEFAULT NULL,
            ADD ftp_consultor_ssl TINYINT(1) DEFAULT NULL,
            ADD ftp_consultor_pasivo TINYINT(1) DEFAULT NULL');
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE configuracion
            DROP ftp_consultor_host,
            DROP ftp_consultor_puerto,
            DROP ftp_consultor_usuario,
            DROP ftp_consultor_clave,
            DROP ftp_consultor_directorio,
            DROP ftp_consultor_ssl,
            DROP ftp_consultor_pasivo');
    }
}
