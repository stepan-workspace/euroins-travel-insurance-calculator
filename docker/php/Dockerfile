
FROM php:8.4-fpm-bookworm

# Системные зависимости для PHP-расширений
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Установка PHP-расширений
RUN docker-php-ext-install -j"$(nproc)" \
    intl \
    opcache \
    zip

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Настройки PHP
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

RUN mkdir -p /var/www/html/var \
    && chown -R www-data:www-data /var/www/html/var

# Рабочая директория
WORKDIR /var/www/html

# Подготовка директории Symfony
RUN mkdir -p var \
    && chown -R www-data:www-data var

EXPOSE 9000

CMD ["php-fpm"]