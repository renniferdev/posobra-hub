#!/bin/sh
# Roda quando o container de PRODUÇÃO inicia (Render): prepara o banco e sobe o Apache.
set -e

cd /var/www/html

# Sem chave de criptografia o Laravel não funciona (sessões e cookies). Falha cedo e com mensagem clara.
if [ -z "$APP_KEY" ]; then
    echo "[entrypoint] ERRO: a variável APP_KEY não está definida. Gere uma com: php artisan key:generate --show"
    exit 1
fi

# O Render envia a porta em PORT. O Apache lê ${PORT} (veja a configuração feita no Dockerfile.prod).
export PORT="${PORT:-10000}"
echo "[entrypoint] Apache vai escutar na porta ${PORT}"

# Migrations e, só se o banco estiver vazio (e DEMO_MODE=true), os dados fictícios.
# Tenta algumas vezes: o banco gratuito do Neon "dorme" e pode levar alguns segundos para acordar.
tentativa=1
until php artisan banco:preparar --no-interaction; do
    if [ "$tentativa" -ge 10 ]; then
        echo "[entrypoint] ERRO: não foi possível preparar o banco depois de $tentativa tentativas. Confira DB_URL / DB_* nas variáveis."
        exit 1
    fi
    echo "[entrypoint] banco indisponível (tentativa $tentativa de 10). Nova tentativa em 5 s..."
    tentativa=$((tentativa + 1))
    sleep 5
done

# Caches de produção. Precisam rodar AGORA (e não no build) porque leem as variáveis de ambiente do Render.
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
