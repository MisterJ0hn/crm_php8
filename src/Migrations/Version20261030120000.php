<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Historial de cambios de estrategia (servicio) por causa, generado por el anexo tipo 4.
 */
final class Version20261030120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Crea tabla causa_estrategia_historial para el anexo de cambio de estrategia';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('CREATE TABLE causa_estrategia_historial (
            id INT AUTO_INCREMENT NOT NULL,
            causa_id INT NOT NULL,
            anexo_id INT NOT NULL,
            materia_estrategia_anterior_id INT DEFAULT NULL,
            materia_estrategia_nueva_id INT DEFAULT NULL,
            usuario_id INT DEFAULT NULL,
            fecha_registro DATETIME NOT NULL,
            INDEX IDX_CEH_CAUSA (causa_id),
            INDEX IDX_CEH_ANEXO (anexo_id),
            INDEX IDX_CEH_ANTERIOR (materia_estrategia_anterior_id),
            INDEX IDX_CEH_NUEVA (materia_estrategia_nueva_id),
            INDEX IDX_CEH_USUARIO (usuario_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE causa_estrategia_historial
            ADD CONSTRAINT FK_CEH_CAUSA FOREIGN KEY (causa_id) REFERENCES causa (id),
            ADD CONSTRAINT FK_CEH_ANEXO FOREIGN KEY (anexo_id) REFERENCES contrato_anexo (id),
            ADD CONSTRAINT FK_CEH_ANTERIOR FOREIGN KEY (materia_estrategia_anterior_id) REFERENCES materia_estrategia (id),
            ADD CONSTRAINT FK_CEH_NUEVA FOREIGN KEY (materia_estrategia_nueva_id) REFERENCES materia_estrategia (id),
            ADD CONSTRAINT FK_CEH_USUARIO FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('DROP TABLE causa_estrategia_historial');
    }
}
