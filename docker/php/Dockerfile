FROM php:8.5-cli

RUN apt-get update \
    && apt-get install -y git unzip libicu-dev libpq-dev \
    && docker-php-ext-install intl pdo_pgsql \
    && pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
