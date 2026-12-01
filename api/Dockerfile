# Imagem só para desenvolvimento local (a publicação é na Vercel).
FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev unzip \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-scripts --prefer-dist
COPY . .
RUN composer dump-autoload --optimize

EXPOSE 8080
CMD ["sh", "-c", "php bin/migrar.php --semear && php -S 0.0.0.0:8080 -t public"]
