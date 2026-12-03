#!/bin/sh
# Roda quando o container web inicia.
set -e

# A pasta vendor/ não vai para o Git. Se ainda não existir (primeira vez, ou volume novo), instala.
if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] vendor/ ausente: rodando composer install..."
    composer install --no-interaction --prefer-dist
fi

# Garante que o Apache (usuário www-data) consiga gravar logs, cache e sessões.
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec apache2-foreground
