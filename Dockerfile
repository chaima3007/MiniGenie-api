FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    git zip unzip libicu-dev libpq-dev libzip-dev libonig-dev \
    && docker-php-ext-install intl pdo pdo_mysql opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-interaction

EXPOSE 9000
CMD ["php-fpm"]
