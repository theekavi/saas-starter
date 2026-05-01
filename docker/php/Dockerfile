FROM php:8.3-fpm-alpine

# System deps
RUN apk add --no-cache \
        bash \
        git \
        curl \
        zip \
        unzip \
        libpq-dev \
        postgresql-dev \
        oniguruma-dev \
        libxml2-dev \
        libzip-dev \
        autoconf \
        gcc \
        g++ \
        make

# PHP extensions
RUN docker-php-ext-install \
        pdo \
        pdo_pgsql \
        pgsql \
        mbstring \
        bcmath \
        zip

# Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .

EXPOSE 9000

CMD ["php-fpm"]
