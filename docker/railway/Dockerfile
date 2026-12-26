FROM php:8.4-fpm-bookworm AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        gettext-base \
        git \
        nginx \
        supervisor \
        unzip \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libsqlite3-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j$(nproc) bcmath gd intl mbstring pdo_mysql pdo_sqlite zip opcache \
    && rm -rf /var/lib/apt/lists/* \
    && rm -f /etc/nginx/sites-enabled/default /etc/nginx/sites-available/default \
    && ln -sf /dev/stdout /var/log/nginx/access.log \
    && ln -sf /dev/stderr /var/log/nginx/error.log

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/railway/php.ini /usr/local/etc/php/conf.d/railway.ini
COPY docker/railway/fpm.conf /usr/local/etc/php-fpm.d/zz-railway.conf
COPY docker/railway/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY docker/railway/fastcgi.conf /etc/nginx/railway-fastcgi.conf
COPY docker/railway/supervisord.conf /etc/supervisor/conf.d/railway.conf
COPY docker/railway/entrypoint.sh /usr/local/bin/railway-entrypoint
RUN chmod +x /usr/local/bin/railway-entrypoint

WORKDIR /var/www/html

FROM node:22-bookworm-slim AS frontend
RUN npm install --global npm@11.10.0
WORKDIR /app
COPY warung-komok/.npmrc warung-komok/package.json warung-komok/package-lock.json ./
RUN npm ci
COPY warung-komok/ ./
RUN npm run build

FROM runtime AS dependencies
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY warung-komok/composer.json warung-komok/composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY warung-komok/ ./
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-interaction

FROM dependencies AS app
COPY --from=frontend /app/public/build ./public/build
RUN mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 8080
ENTRYPOINT ["railway-entrypoint"]
CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
