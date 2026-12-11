FROM alpine:3.22

RUN apk add --no-cache ca-certificates curl git \
        php84 php84-fpm php84-bcmath php84-ctype php84-curl php84-dom php84-exif php84-fileinfo php84-gd \
        php84-iconv php84-intl php84-mbstring php84-opcache php84-openssl php84-pcntl \
        php84-pdo_pgsql php84-pecl-redis php84-pgsql php84-phar php84-posix php84-session \
        php84-simplexml php84-sodium php84-tokenizer php84-xml php84-xmlwriter php84-zip \
    && ln -s /usr/bin/php84 /usr/local/bin/php \
    && (grep -q '^www-data:' /etc/group || addgroup -g 82 -S www-data) \
    && (id -u www-data >/dev/null 2>&1 || adduser -u 82 -D -S -G www-data www-data)

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY server/composer.json server/composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-autoloader --no-scripts
COPY server/ /var/www/html/

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --no-interaction --optimize \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

COPY infra/php/zz-app.ini /etc/php84/conf.d/99-app.ini
COPY infra/php/www.conf /etc/php84/php-fpm.d/www.conf
COPY --chmod=0755 infra/php/start-fpm.sh /usr/local/bin/kolabriva-fpm

ENV FPM_MAX_CHILDREN=8

EXPOSE 9000
CMD ["/usr/sbin/php-fpm84", "-F", "-O"]
