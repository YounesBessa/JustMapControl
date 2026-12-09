# Production-like image of the API (PHP 8.4 + Apache). Used by ../compose.demo.yaml.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction

FROM php:8.4-apache
# OPcache is built into PHP 8.5+ (installing it there fails), so only install it on older versions.
RUN docker-php-ext-install pdo_mysql \
    && if php -r 'exit(PHP_VERSION_ID < 80500 ? 0 : 1);'; then docker-php-ext-install opcache; fi \
    && a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride None\n    FallbackResource /index.php\n</Directory>\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/symfony.conf
ENV APP_ENV=prod APP_DEBUG=0
WORKDIR /var/www/html
COPY --from=vendor /app ./
COPY docker/entrypoint.sh /usr/local/bin/api-entrypoint
RUN chmod +x /usr/local/bin/api-entrypoint && mkdir -p var && chown -R www-data:www-data var
ENTRYPOINT ["api-entrypoint"]
CMD ["apache2-foreground"]
