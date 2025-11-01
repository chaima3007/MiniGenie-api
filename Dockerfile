FROM php:8.2-cli

# Installer dépendances système
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libonig-dev libxml2-dev libzip-dev \
    && docker-php-ext-install pdo pdo_mysql

# Copier Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN git config --global --add safe.directory /var/www/html
RUN composer install --optimize-autoloader --no-scripts
RUN php bin/console cache:clear --no-warmup || true

EXPOSE 8000
# Serveur web intégré de PHP pour le dev
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
