<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Pagos con dispositivo POS (Virtualpos Cloud to Cloud):
 *  - configuracion: c2c_url, c2c_api_key, c2c_webhook_secret
 *  - pago_tipo.codigo + tipo "Dispositivo POS"
 *  - tablas pos_dispositivo y pos_operacion
 */
final class Version20261209120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Pagos con dispositivo POS (Virtualpos Cloud to Cloud)';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE configuracion ADD c2c_url VARCHAR(255) DEFAULT NULL, ADD c2c_api_key VARCHAR(255) DEFAULT NULL, ADD c2c_webhook_secret VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE pago_tipo ADD codigo VARCHAR(50) DEFAULT NULL');

        $this->addSql('CREATE TABLE pos_dispositivo (
            id INT AUTO_INCREMENT NOT NULL,
            empresa_id INT DEFAULT NULL,
            nombre VARCHAR(255) NOT NULL,
            serial VARCHAR(100) NOT NULL,
            estado TINYINT(1) NOT NULL,
            INDEX IDX_pos_dispositivo_empresa (empresa_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE pos_operacion (
            id INT AUTO_INCREMENT NOT NULL,
            contrato_id INT NOT NULL,
            usuario_id INT NOT NULL,
            pos_dispositivo_id INT NOT NULL,
            pago_tipo_id INT NOT NULL,
            pago_id INT DEFAULT NULL,
            monto INT NOT NULL,
            fecha_pago DATETIME NOT NULL,
            external_payment_id VARCHAR(100) NOT NULL,
            payment_request_id VARCHAR(100) DEFAULT NULL,
            status VARCHAR(20) NOT NULL,
            result_payload JSON DEFAULT NULL,
            error_payload JSON DEFAULT NULL,
            ultimo_event_id VARCHAR(100) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE INDEX UNIQ_pos_operacion_external (external_payment_id),
            UNIQUE INDEX UNIQ_pos_operacion_pago (pago_id),
            INDEX idx_pos_operacion_status (status),
            INDEX IDX_pos_operacion_contrato (contrato_id),
            INDEX IDX_pos_operacion_usuario (usuario_id),
            INDEX IDX_pos_operacion_pos (pos_dispositivo_id),
            INDEX IDX_pos_operacion_tipo (pago_tipo_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE pos_dispositivo ADD CONSTRAINT FK_pos_dispositivo_empresa FOREIGN KEY (empresa_id) REFERENCES empresa (id)');
        $this->addSql('ALTER TABLE pos_operacion
            ADD CONSTRAINT FK_pos_operacion_contrato FOREIGN KEY (contrato_id) REFERENCES contrato (id),
            ADD CONSTRAINT FK_pos_operacion_usuario FOREIGN KEY (usuario_id) REFERENCES usuario (id),
            ADD CONSTRAINT FK_pos_operacion_pos FOREIGN KEY (pos_dispositivo_id) REFERENCES pos_dispositivo (id),
            ADD CONSTRAINT FK_pos_operacion_tipo FOREIGN KEY (pago_tipo_id) REFERENCES pago_tipo (id),
            ADD CONSTRAINT FK_pos_operacion_pago FOREIGN KEY (pago_id) REFERENCES pago (id)');

        // Tipo de pago "Dispositivo POS" (sin comprobante). El orden/empresa se ajustan desde el CRUD de tipos.
        $this->addSql("INSERT INTO pago_tipo (nombre, orden, estado, is_boucher, codigo) VALUES ('Dispositivo POS', 99, 1, 0, 'pos_cloud')");
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('DROP TABLE pos_operacion');
        $this->addSql('DROP TABLE pos_dispositivo');
        $this->addSql("DELETE FROM pago_tipo WHERE codigo = 'pos_cloud'");
        $this->addSql('ALTER TABLE pago_tipo DROP codigo');
        $this->addSql('ALTER TABLE configuracion DROP c2c_url, DROP c2c_api_key, DROP c2c_webhook_secret');
    }
}
