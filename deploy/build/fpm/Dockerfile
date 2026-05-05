FROM cyberiastudio/php:8.4-fpm AS base

USER root

RUN apt-get update && apt-get install -y nginx \
    libgd-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev

RUN docker-php-ext-configure gd \
        --with-jpeg \
        --with-webp \
        --with-freetype \
    && docker-php-ext-install -j$(nproc) gd

# RUN curl -fsSL https://deb.nodesource.com/setup_lts.x | bash - \
#    && apt-get install -y nodejs

COPY --chmod=755 --chown=www-data:www-data "./deploy/build/fpm/conf.d/php.ini" "$PHP_INI_DIR/php.ini"
COPY --chmod=755 --chown=www-data:www-data "./deploy/build/fpm/conf.d/www.conf" "/usr/local/etc/php-fpm.d/www.conf"
COPY --chmod=755 --chown=www-data:www-data "./deploy/build/fpm/nginx/default.conf" "/etc/nginx/conf.d/default.conf"
COPY --chmod=755 --chown=www-data:www-data "./deploy/build/fpm/nginx/nginx.conf" "/etc/nginx/nginx.conf"
COPY --chmod=755 --chown=www-data:www-data "./deploy/build/fpm/entrypoint.sh" "/entrypoint.sh"
COPY --chmod=755 --chown=www-data:www-data "./deploy/build/fpm/docker-entrypoint.d/*" "/docker-entrypoint.d/"

RUN touch /var/run/nginx.pid  \
    && mkdir -p /var/cache/nginx  \
    && chown -R www-data:www-data /var/lib/nginx  \
    /etc/nginx/nginx.conf  \
    /var/cache/nginx \
    /var/run/nginx.pid \
    /entrypoint.sh \
    /docker-entrypoint.d

WORKDIR /var/www

FROM base AS deploy

COPY --chmod=755 --chown=www-data:www-data composer.* package*.json ./

RUN composer install --no-interaction --no-scripts --no-autoloader # && npm install

COPY --chmod=755 --chown=www-data:www-data . .

RUN composer dump-autoload --optimize && composer run-script post-autoload-dump #    && npm run build

RUN chown -R www-data:www-data /var/www && \
    chmod -R 755 /var/www && \
    chmod -R 777 /var/www/bootstrap/cache /var/www/storage

VOLUME ["/var/www/storage"]

EXPOSE 80

USER www-data

ENTRYPOINT ["/entrypoint.sh"]

FROM base AS local

EXPOSE 80

VOLUME ["/var/www"]

USER www-data

ENTRYPOINT ["/entrypoint.sh"]
