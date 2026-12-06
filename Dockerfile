FROM php:8.2-apache
RUN apt-get update && apt-get install -y --no-install-recommends $PHPIZE_DEPS libssl-dev libcurl4-openssl-dev curl unzip \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb \
    && docker-php-ext-install curl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . /var/www/html/
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && chown -R www-data:www-data /var/www/html
EXPOSE 80
CMD ["apache2-foreground"]
