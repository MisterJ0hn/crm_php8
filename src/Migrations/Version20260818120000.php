<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Traza de cada llamado a la api de soporte (api-soporte.codifica.cl): que se envio,
 * que respondio y con que usuario, para poder diagnosticar sin depender del panel
 * de osTicket ni de reproducir el problema en vivo.
 */
final class Version20260818120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Crea la tabla soporte_log para trazar los llamados a la api de soporte';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('CREATE TABLE soporte_log (
            id INT AUTO_INCREMENT NOT NULL,
            usuario_id INT DEFAULT NULL,
            fecha_registro DATETIME NOT NULL,
            metodo VARCHAR(10) DEFAULT NULL,
            ruta VARCHAR(255) DEFAULT NULL,
            request LONGTEXT DEFAULT NULL,
            response LONGTEXT DEFAULT NULL,
            codigo_http INT DEFAULT NULL,
            exito TINYINT(1) DEFAULT NULL,
            INDEX IDX_SOPORTE_LOG_USUARIO (usuario_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE soporte_log ADD CONSTRAINT FK_SOPORTE_LOG_USUARIO FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('DROP TABLE soporte_log');
    }
}
