FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev unzip git \
    && docker-php-ext-install pdo_pgsql zip opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN useradd -m -u 1000 cupi

WORKDIR /app

COPY --chown=cupi:cupi composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY --chown=cupi:cupi . .
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R cupi:cupi /app \
    && sed -i 's/\r$//' docker/start.sh \
    && chmod +x docker/start.sh

USER cupi

ENV PORT=7860 \
    PHP_CLI_SERVER_WORKERS=4

EXPOSE 7860

CMD ["docker/start.sh"]
