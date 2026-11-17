<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Cifrado de nombre_cliente, email_cliente y telefono_cliente en "agenda" (igual que cliente):
 *  - Ensancha las 3 columnas a VARCHAR(512), porque el valor cifrado+base64 ocupa más
 *    que el texto plano original.
 *  - Agrega nombre_cliente_hash / email_cliente_hash / telefono_cliente_hash (HMAC-SHA256)
 *    para poder seguir buscando por igualdad exacta.
 *
 * Solo cambia el esquema. El backfill de los datos existentes se hace con el comando
 * app:cifrar-datos-agenda, que debe correrse después de desplegar esto.
 */
final class Version20261117120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Ensancha agenda.nombre/email/telefono_cliente para cifrado y agrega sus columnas hash';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE agenda
            MODIFY nombre_cliente VARCHAR(512) DEFAULT NULL,
            MODIFY email_cliente VARCHAR(512) DEFAULT NULL,
            MODIFY telefono_cliente VARCHAR(512) DEFAULT NULL,
            ADD nombre_cliente_hash CHAR(64) DEFAULT NULL,
            ADD email_cliente_hash CHAR(64) DEFAULT NULL,
            ADD telefono_cliente_hash CHAR(64) DEFAULT NULL');

        $this->addSql('CREATE INDEX IDX_agenda_nombre_cliente_hash ON agenda (nombre_cliente_hash)');
        $this->addSql('CREATE INDEX IDX_agenda_email_cliente_hash ON agenda (email_cliente_hash)');
        $this->addSql('CREATE INDEX IDX_agenda_telefono_cliente_hash ON agenda (telefono_cliente_hash)');
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('DROP INDEX IDX_agenda_nombre_cliente_hash ON agenda');
        $this->addSql('DROP INDEX IDX_agenda_email_cliente_hash ON agenda');
        $this->addSql('DROP INDEX IDX_agenda_telefono_cliente_hash ON agenda');

        $this->addSql('ALTER TABLE agenda
            DROP nombre_cliente_hash,
            DROP email_cliente_hash,
            DROP telefono_cliente_hash,
            MODIFY nombre_cliente VARCHAR(255) DEFAULT NULL,
            MODIFY email_cliente VARCHAR(255) DEFAULT NULL,
            MODIFY telefono_cliente VARCHAR(255) DEFAULT NULL');
    }
}
