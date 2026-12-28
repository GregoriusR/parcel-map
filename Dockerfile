# The official PHP image with Apache already built in.
FROM php:8.5-apache

# pdo_pgsql: PHP talks to PostgreSQL. zip: PHP opens the ČÚZK archives.
# libpq-dev and libzip-dev are the C libraries these two extensions are compiled against.
# unzip lets Composer unpack packages.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev unzip \
    && docker-php-ext-install pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/*

# Development settings: errors are shown instead of hidden.
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Composer is copied from its own official image.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# The code is not copied into the image. compose.yaml mounts it to /var/www/html.
