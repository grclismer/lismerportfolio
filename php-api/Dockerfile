FROM composer:2 AS dependencies

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

FROM php:8.3-apache

RUN a2enmod rewrite
COPY php-api/apache-contact.conf /etc/apache2/conf-available/contact-api.conf
RUN a2enconf contact-api

WORKDIR /var/www/html
COPY --from=dependencies /app/vendor ./vendor/
COPY php-api/contact.php ./php-api/contact.php
COPY php-api/.htaccess ./.htaccess
EXPOSE 80
