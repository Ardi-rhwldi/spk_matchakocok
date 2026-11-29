FROM php:8.2-apache

# Install ekstensi PDO MySQL dan SQLite
RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html/

# Pastikan folder sessions & database dapat ditulis oleh www-data
RUN mkdir -p /var/www/html/sessions /var/www/html/database \
    && chown -R www-data:www-data /var/www/html/sessions /var/www/html/database \
    && chmod -R 775 /var/www/html/sessions /var/www/html/database

EXPOSE 80
