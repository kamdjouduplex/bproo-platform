# Build from apps/eau:
#   docker build -f deploy/docker/Dockerfile --target app -t bproo/eau:latest .

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader

FROM php:8.2-fpm-alpine AS app
RUN apk add --no-cache bash sqlite sqlite-libs icu-libs oniguruma \
    && apk add --no-cache --virtual .build icu-dev oniguruma-dev sqlite-dev \
    && docker-php-ext-install pdo_sqlite mbstring intl bcmath \
    && apk del .build

WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN rm -f bootstrap/cache/packages.php bootstrap/cache/services.php \
    && composer dump-autoload --optimize --no-dev --no-interaction --no-scripts \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database \
    && chown -R www-data:www-data storage bootstrap/cache database \
    && chmod +x deploy/docker/php-entrypoint.sh

ENTRYPOINT ["deploy/docker/php-entrypoint.sh"]
CMD ["php-fpm"]

FROM nginx:1.27-alpine AS web
COPY --from=app /var/www/html/public /var/www/html/public
COPY deploy/docker/nginx/default.conf /etc/nginx/conf.d/default.conf
