# Despliegue en VPS con Docker

Requisitos del VPS: Docker + plugin compose, puertos 80/443 abiertos y un dominio apuntando a la IP.

```bash
cp .env.docker.example .env.docker      # completar secretos, dominio y credenciales de BD
mkdir -p config/firebase                # copiar aquí el JSON de credenciales Firebase
docker compose --env-file .env.docker up -d --build
```

Servicios: `web` (Caddy, HTTPS automático), `php` (php-fpm 8.3), `db` (MySQL 8), `scheduler` (cron, `docker/crontab`).

## Primera vez: restaurar la base de datos
```bash
docker compose --env-file .env.docker exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < respaldo.sql
docker compose --env-file .env.docker exec php php bin/console doctrine:migrations:status
```

## Archivos subidos
`public/build` (contratos, pagos, audios, logos) vive en el volumen `public_build`. Copiar los existentes:
```bash
docker cp ./public/build/. $(docker compose --env-file .env.docker ps -q php):/var/www/html/public/build/
```

## Actualizar
```bash
docker compose --env-file .env.docker up -d --build
```
