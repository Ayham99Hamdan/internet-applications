FROM php:8.2-fpm
RUN apt-get update && apt-get install -y \
    $PHPIZE_DEPS \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libxml2-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql bcmath pcntl gd zip mbstring exif sockets \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*
RUN pecl install redis \
    && docker-php-ext-enable redis
RUN pecl install protobuf grpc \
    && docker-php-ext-enable protobuf grpc
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www
COPY composer.json composer.lock ./

RUN composer install --no-interaction --prefer-dist --no-scripts

COPY . .
RUN composer dump-autoload --optimize
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
