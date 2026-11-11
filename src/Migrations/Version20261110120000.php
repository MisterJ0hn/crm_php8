<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261110120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Crea tabla api_llamado_resultadista para log de crear_lead Resultadistas';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql("CREATE TABLE api_llamado_resultadista (
            id INT AUTO_INCREMENT NOT NULL,
            telefono VARCHAR(50) DEFAULT NULL,
            agenda_id INT DEFAULT NULL,
            json_request LONGTEXT DEFAULT NULL,
            json_response LONGTEXT DEFAULT NULL,
            fecha_registro DATETIME DEFAULT NULL,
            exito TINYINT(1) DEFAULT NULL,
            mensaje_error LONGTEXT DEFAULT NULL,
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");

        $this->addSql("INSERT INTO `usuario` ( `usuario_tipo_id`, `username`, `username_original`, `password`, `nombre`, `estado`, `fecha_activacion`, `correo`, `token`, `empresa_actual`, `categoria_id`, `status_id`, `fecha_no_disponible`, `whatsapp`, `telefono`, `rut`, `direccion`, `sexo`, `tipo_documento_id`, `color`, `password_ant`, `lunes`, `lunes_start`, `lunes_end`, `martes`, `martes_start`, `martes_end`, `miercoles`, `miercoles_start`, `miercoles_end`, `jueves`, `jueves_start`, `jueves_end`, `viernes`, `viernes_start`, `viernes_end`, `sabado`, `sabado_start`, `sabado_end`, `domingo`, `domingo_start`, `domingo_end`, `sobrecupo`, `lotes`, `toku_id`, `fecha_nacimiento`, `fecha_aviso`, `estado_cartera`, `encriptar_descarga`, `password_encriptacion`, `password_expiracion`) VALUES
(15, 'resultadistas001', NULL, '$2y$04$Z3KnPti0SJ6F443kfDSMQ.mSGHmO4VSVwOv23Jxt6MWtTFDTF2JJG', 'Integración Resultadistas', 1, '2026-06-04 00:00:00', 'Resultadistas@Resultadistas.cl', NULL, 1, NULL, NULL, NULL, '(+56 1) 1111 1111', '(+56 1) 1111 1111', '11.111.111-1', '.', 'Masculino', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[]', NULL, '2026-06-04', NULL, NULL, NULL, NULL, '2026-06-04 17:31:09')");
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('DROP TABLE api_llamado_resultadista');
    }
}
