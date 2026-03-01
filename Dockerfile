FROM php:8.4-fpm

RUN apt-get update && apt-get install -y \
    git zip unzip curl libpq-dev libonig-dev \
    && docker-php-ext-install pdo pdo_pgsql mbstring \
    && pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

CMD ["php-fpm"]
