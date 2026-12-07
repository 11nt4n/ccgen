FROM node:22-bookworm-slim AS assets
WORKDIR /build
COPY package*.json ./
RUN npm ci
COPY resources/ resources/
COPY vite.config.js ./
RUN mkdir -p public
RUN npm run build

FROM php:8.3-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip poppler-utils libzip-dev libonig-dev libxml2-dev libpng-dev libsqlite3-dev libcurl4-openssl-dev libicu-dev \
    && docker-php-ext-install pdo_mysql pdo_sqlite zip mbstring gd curl intl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/ccgen.conf \
    && a2enconf ccgen \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --optimize-autoloader
COPY . .
COPY --from=assets /build/public/build public/build
RUN composer dump-autoload --optimize --no-scripts \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/ccgen-uploads.ini
COPY docker/php/entrypoint.sh /usr/local/bin/ccgen-entrypoint
RUN chmod +x /usr/local/bin/ccgen-entrypoint
ENTRYPOINT ["/usr/local/bin/ccgen-entrypoint"]
CMD ["apache2-foreground"]
