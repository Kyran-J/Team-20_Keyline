# ---------------------------------------------------------------------
# Dockerfile
# Builds the Keyline web server: PHP 8.3 running inside Apache.
# You do not run this file yourself. docker-compose.yml uses it when
# you type:  docker compose up
# ---------------------------------------------------------------------

FROM php:8.3-apache

# PDO MySQL lets PHP talk to the MySQL database.
RUN docker-php-ext-install pdo_mysql

# Use PHP's safer "production" settings, and stop PHP and Apache
# telling visitors which versions they run.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf "expose_php = Off\n" > "$PHP_INI_DIR/conf.d/keyline.ini" \
 && printf "ServerTokens Prod\nServerSignature Off\n" > /etc/apache2/conf-available/keyline.conf \
 && a2enconf keyline

# Only the public/ folder is reachable from the browser.
# includes/ and database/ stay private on the server.
ENV APACHE_DOCUMENT_ROOT=/var/www/keyline/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY . /var/www/keyline
