FROM php:8.3-apache

# Pacotes do sistema: ferramentas e bibliotecas que o PHP e o Composer usam
RUN apt-get update && apt-get install -y --no-install-recommends \
        curl gnupg2 ca-certificates git unzip zip unixodbc-dev libzip-dev libicu-dev \
    && rm -rf /var/lib/apt/lists/*

# Driver ODBC da Microsoft (msodbcsql18), instalado pelo repositório oficial deles
RUN curl -sSL https://packages.microsoft.com/keys/microsoft.asc \
        | gpg --dearmor -o /usr/share/keyrings/microsoft.gpg \
    && echo "deb [arch=amd64,arm64 signed-by=/usr/share/keyrings/microsoft.gpg] https://packages.microsoft.com/debian/12/prod bookworm main" \
        > /etc/apt/sources.list.d/mssql-release.list \
    && apt-get update \
    && ACCEPT_EULA=Y apt-get install -y --no-install-recommends msodbcsql18 \
    && rm -rf /var/lib/apt/lists/*

# Extensões PHP: sqlsrv e pdo_sqlsrv (via PECL) e as que o Laravel pede (zip, intl)
RUN pecl install sqlsrv pdo_sqlsrv \
    && docker-php-ext-enable sqlsrv pdo_sqlsrv \
    && docker-php-ext-install zip intl

# Apache: servir a pasta public/ do Laravel e ativar reescrita de URLs
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf \
    && sed -ri "s!/var/www/!/var/www/html/public!g" /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && a2enmod rewrite

# Composer (gerenciador de pacotes do PHP) e Node (para compilar o Tailwind na etapa 4)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

# OPcache (cache de código) e ajustes de desempenho; script que instala o vendor/ se faltar
RUN docker-php-ext-install opcache
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Driver do PostgreSQL (pdo_pgsql): a demo online usa PostgreSQL, e assim dá para rodar os testes nele também.
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
CMD ["entrypoint.sh"]
