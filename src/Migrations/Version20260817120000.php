<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Modulo "soporte": tickets a la mesa de ayuda de Codifica (api-soporte.codifica.cl).
 *
 * Agrega a "configuracion" la url y la api key del servicio, y registra el modulo
 * en la tabla "modulo". La fila en "modulo" es necesaria porque PrincipalVoter
 * resuelve los permisos buscando el modulo por nombre.
 */
final class Version20260817120000 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Agrega credenciales de la API de soporte y registra el modulo soporte';
    }

    public function up(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('ALTER TABLE configuracion
            ADD soporte_url VARCHAR(255) DEFAULT NULL,
            ADD soporte_api_key VARCHAR(255) DEFAULT NULL');

        //INSERT ... SELECT con NOT EXISTS para que la migracion se pueda repetir sin duplicar el modulo
        $this->addSql("INSERT INTO modulo (nombre, ruta, nombre_alt, descripcion)
            SELECT 'soporte', 'soporte_index', 'Soporte', 'Tickets de soporte a Codifica'
            FROM DUAL
            WHERE NOT EXISTS (SELECT 1 FROM modulo WHERE nombre = 'soporte')");
    }

    public function down(Schema $schema) : void
    {
        $this->abortIf($this->connection->getDatabasePlatform()->getName() !== 'mysql', 'Migration can only be executed safely on \'mysql\'.');

        //los privilegios cuelgan de modulo_per, asi que se limpian antes de borrar el modulo
        $this->addSql("DELETE p FROM privilegio p
            INNER JOIN modulo_per mp ON mp.id = p.modulo_per_id
            INNER JOIN modulo m ON m.id = mp.modulo_id
            WHERE m.nombre = 'soporte'");
        $this->addSql("DELETE pt FROM privilegio_tipousuario pt
            INNER JOIN modulo_per mp ON mp.id = pt.modulo_per_id
            INNER JOIN modulo m ON m.id = mp.modulo_id
            WHERE m.nombre = 'soporte'");
        $this->addSql("DELETE me FROM menu me
            INNER JOIN modulo m ON m.id = me.modulo_id
            WHERE m.nombre = 'soporte'");
        $this->addSql("DELETE mp FROM modulo_per mp
            INNER JOIN modulo m ON m.id = mp.modulo_id
            WHERE m.nombre = 'soporte'");
        $this->addSql("DELETE FROM modulo WHERE nombre = 'soporte'");

        $this->addSql('ALTER TABLE configuracion
            DROP soporte_url,
            DROP soporte_api_key');
    }
}
