<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Servicios que atiende cada tramitador, para asignar contratos segun el servicio de la causa.
 */
final class Version20261008120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Crea usuario_estrategia (servicios por tramitador)';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('CREATE TABLE usuario_estrategia (
            id INT AUTO_INCREMENT NOT NULL,
            usuario_id INT NOT NULL,
            estrategia_juridica_id INT NOT NULL,
            INDEX IDX_USUARIO_ESTRATEGIA_USUARIO (usuario_id),
            INDEX IDX_USUARIO_ESTRATEGIA_ESTRATEGIA (estrategia_juridica_id),
            UNIQUE INDEX uq_usuario_estrategia (usuario_id, estrategia_juridica_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE usuario_estrategia ADD CONSTRAINT FK_USUARIO_ESTRATEGIA_USUARIO FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE usuario_estrategia ADD CONSTRAINT FK_USUARIO_ESTRATEGIA_ESTRATEGIA FOREIGN KEY (estrategia_juridica_id) REFERENCES estrategia_juridica (id)');
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('DROP TABLE usuario_estrategia');
    }
}
