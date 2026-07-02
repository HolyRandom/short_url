FROM php:8.4-apache

# --- Системные пакеты и PHP-расширения, необходимые для Laravel + Filament ----
RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev \
        libzip-dev \
        libonig-dev \
        unzip \
        git \
        default-mysql-client \
    && docker-php-ext-install -j"$(nproc)" \
        intl \
        pdo_mysql \
        bcmath \
        zip \
        mbstring \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# --- Apache: отдаём каталог public/ Laravel и разрешаем правила .htaccess ------
RUN a2enmod rewrite
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

# --- Composer -----------------------------------------------------------------
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Сначала устанавливаем PHP-зависимости (кешируется, пока не изменятся composer.json/lock) из
# зафиксированного lock-файла — детерминированно, без повторного разрешения.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader

# Копируем приложение (vendor/.env исключены через .dockerignore) и формируем
# оптимизированный автозагрузчик (заодно выполняется обнаружение пакетов).
COPY . .
RUN composer dump-autoload --optimize \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
# Убираем возможные переносы строк CRLF (если файл был выгружен в Windows) и
# делаем скрипт исполняемым.
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
