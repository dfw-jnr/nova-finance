# NOVA Finance: PHP 8.3 + Apache, SQLite by default.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev

FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql opcache && a2enmod rewrite \
    && echo 'ServerName localhost' > /etc/apache2/conf-enabled/servername.conf
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf
WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/nova-entrypoint
RUN chmod +x /usr/local/bin/nova-entrypoint \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs database/data \
    && chown -R www-data:www-data storage bootstrap/cache database
ENV APP_ENV=production APP_DEBUG=false DB_CONNECTION=sqlite DB_DATABASE=/var/www/html/database/data/nova.sqlite \
    SESSION_DRIVER=database CACHE_STORE=database LOG_CHANNEL=stderr
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s CMD curl -fsS http://localhost/up || exit 1
ENTRYPOINT ["nova-entrypoint"]
CMD ["apache2-foreground"]
