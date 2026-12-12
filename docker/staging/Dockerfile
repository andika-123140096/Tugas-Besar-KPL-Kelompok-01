FROM php:8.4-fpm-bookworm AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip supervisor libicu-dev libonig-dev libzip-dev libsqlite3-dev libjpeg62-turbo-dev libpng-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j$(nproc) bcmath gd intl mbstring pdo_mysql pdo_sqlite zip opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/php/entrypoint.sh /usr/local/bin/app-entrypoint
COPY docker/staging/php.ini /usr/local/etc/php/conf.d/staging.ini
COPY docker/staging/fpm.conf /usr/local/etc/php-fpm.d/zz-staging.conf
COPY docker/staging/supervisord.conf /etc/supervisor/conf.d/staging.conf
RUN chmod +x /usr/local/bin/app-entrypoint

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

FROM runtime AS test
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY docker/nginx/ /verification/docker/nginx/
COPY docker/staging/ /verification/docker/staging/
COPY docker-compose.staging.yml /verification/docker-compose.staging.yml
COPY .github/workflows/staging.yml /verification/.github/workflows/staging.yml
COPY warung-komok/.npmrc /verification/warung-komok/.npmrc
COPY warung-komok/composer.json warung-komok/composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY warung-komok/ ./
COPY --from=frontend /app/public/build ./public/build
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --optimize --no-interaction

FROM dependencies AS app
COPY --from=frontend /app/public/build ./public/build
RUN mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
ENTRYPOINT ["app-entrypoint"]
CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]

FROM nginx:1.28-alpine AS proxy
COPY --from=app /var/www/html/public /var/www/html/public
RUN rm /etc/nginx/conf.d/default.conf
COPY docker/staging/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY docker/staging/cloudflare.conf /etc/nginx/cloudflare.conf
COPY docker/staging/fastcgi.conf /etc/nginx/staging-fastcgi.conf
