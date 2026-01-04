FROM php:8.3-fpm

RUN apt-get update && apt-get install -y \
        git unzip libpq-dev libzip-dev zlib1g-dev \
        libonig-dev libxml2-dev \
    && pecl install redis xdebug \
    && docker-php-ext-enable redis \
    && docker-php-ext-install pdo pdo_pgsql zip mbstring bcmath \
    && apt-get clean && rm -rf /var/lib/apt/lists/*


RUN sed -i 's/^listen = .*/listen = 9000/' /usr/local/etc/php-fpm.d/www.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer




WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts

CMD ["php-fpm"]
