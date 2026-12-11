<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Condonación de deuda: flag en contrato y marca/usuario en cuota.
 */
final class Version20261211120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Condonacion de deuda: contrato.condonado/fecha/usuario y cuota.is_condonacion/usuario_condonacion';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE contrato
            ADD condonado TINYINT(1) NOT NULL DEFAULT 0,
            ADD fecha_condonacion DATETIME DEFAULT NULL,
            ADD usuario_condonacion_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE contrato ADD CONSTRAINT FK_contrato_usuario_condonacion FOREIGN KEY (usuario_condonacion_id) REFERENCES usuario (id)');
        $this->addSql('CREATE INDEX IDX_contrato_usuario_condonacion ON contrato (usuario_condonacion_id)');

        $this->addSql('ALTER TABLE cuota
            ADD is_condonacion TINYINT(1) DEFAULT NULL,
            ADD usuario_condonacion_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE cuota ADD CONSTRAINT FK_cuota_usuario_condonacion FOREIGN KEY (usuario_condonacion_id) REFERENCES usuario (id)');
        $this->addSql('CREATE INDEX IDX_cuota_usuario_condonacion ON cuota (usuario_condonacion_id)');

        // Modulo para el permiso del boton (is_granted('view','btn_condonar')); se asigna por empresa/perfil desde la administracion de permisos
        $this->addSql("INSERT INTO modulo (nombre, ruta, nombre_alt, descripcion)
            SELECT 'btn_condonar', 'verpagos_index', 'Condonar deuda', 'Boton para condonar la deuda de un contrato'
            FROM DUAL
            WHERE NOT EXISTS (SELECT 1 FROM modulo WHERE nombre = 'btn_condonar')");
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql("DELETE p FROM privilegio p INNER JOIN modulo_per mp ON mp.id = p.modulo_per_id INNER JOIN modulo m ON m.id = mp.modulo_id WHERE m.nombre = 'btn_condonar'");
        $this->addSql("DELETE pt FROM privilegio_tipousuario pt INNER JOIN modulo_per mp ON mp.id = pt.modulo_per_id INNER JOIN modulo m ON m.id = mp.modulo_id WHERE m.nombre = 'btn_condonar'");
        $this->addSql("DELETE mp FROM modulo_per mp INNER JOIN modulo m ON m.id = mp.modulo_id WHERE m.nombre = 'btn_condonar'");
        $this->addSql("DELETE FROM modulo WHERE nombre = 'btn_condonar'");
        $this->addSql('ALTER TABLE cuota DROP FOREIGN KEY FK_cuota_usuario_condonacion');
        $this->addSql('DROP INDEX IDX_cuota_usuario_condonacion ON cuota');
        $this->addSql('ALTER TABLE cuota DROP is_condonacion, DROP usuario_condonacion_id');
        $this->addSql('ALTER TABLE contrato DROP FOREIGN KEY FK_contrato_usuario_condonacion');
        $this->addSql('DROP INDEX IDX_contrato_usuario_condonacion ON contrato');
        $this->addSql('ALTER TABLE contrato DROP condonado, DROP fecha_condonacion, DROP usuario_condonacion_id');
    }
}
