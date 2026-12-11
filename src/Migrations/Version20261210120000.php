<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Anexo tipo 4 (cambio de estrategia) con cambio de materia: guarda cuenta y materia anterior/nueva.
 */
final class Version20261210120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'contrato_anexo: cuenta y materia anterior/nueva (cambio de materia en anexo tipo 4)';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE contrato_anexo
            ADD cuenta_anterior_id INT DEFAULT NULL,
            ADD cuenta_nueva_id INT DEFAULT NULL,
            ADD materia_anterior_id INT DEFAULT NULL,
            ADD materia_nueva_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE contrato_anexo
            ADD CONSTRAINT FK_contrato_anexo_cuenta_ant FOREIGN KEY (cuenta_anterior_id) REFERENCES cuenta (id),
            ADD CONSTRAINT FK_contrato_anexo_cuenta_nue FOREIGN KEY (cuenta_nueva_id) REFERENCES cuenta (id),
            ADD CONSTRAINT FK_contrato_anexo_materia_ant FOREIGN KEY (materia_anterior_id) REFERENCES materia (id),
            ADD CONSTRAINT FK_contrato_anexo_materia_nue FOREIGN KEY (materia_nueva_id) REFERENCES materia (id)');
        $this->addSql('CREATE INDEX IDX_contrato_anexo_cuenta_ant ON contrato_anexo (cuenta_anterior_id)');
        $this->addSql('CREATE INDEX IDX_contrato_anexo_cuenta_nue ON contrato_anexo (cuenta_nueva_id)');
        $this->addSql('CREATE INDEX IDX_contrato_anexo_materia_ant ON contrato_anexo (materia_anterior_id)');
        $this->addSql('CREATE INDEX IDX_contrato_anexo_materia_nue ON contrato_anexo (materia_nueva_id)');
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE contrato_anexo
            DROP FOREIGN KEY FK_contrato_anexo_cuenta_ant,
            DROP FOREIGN KEY FK_contrato_anexo_cuenta_nue,
            DROP FOREIGN KEY FK_contrato_anexo_materia_ant,
            DROP FOREIGN KEY FK_contrato_anexo_materia_nue');
        $this->addSql('ALTER TABLE contrato_anexo
            DROP cuenta_anterior_id, DROP cuenta_nueva_id, DROP materia_anterior_id, DROP materia_nueva_id');
    }
}
