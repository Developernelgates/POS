# Builds the POS for hosts that run containers, such as Render.
FROM php:8.4-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev unzip \
 && docker-php-ext-install pdo_pgsql opcache \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr LOG_LEVEL=warning \
    DB_CONNECTION=pgsql SESSION_DRIVER=database SESSION_LIFETIME=720 SESSION_ENCRYPT=true \
    SESSION_SECURE_COOKIE=true CACHE_STORE=database QUEUE_CONNECTION=sync COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html
COPY . .

RUN mkdir -p bootstrap/cache public/uploads/menu storage/logs storage/app/private \
      storage/framework/cache/data storage/framework/sessions storage/framework/views \
 && composer install --no-dev --optimize-autoloader --no-interaction \
 && chown -R www-data:www-data storage bootstrap/cache public/uploads \
 && cp apache.conf /etc/apache2/sites-available/000-default.conf

CMD ["bash", "start.sh"]
