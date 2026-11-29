FROM php:8.2-apache

# Install ekstensi PDO MySQL dan SQLite
RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Default ke SQLite siap pakai (bisa di-override di Environment Variables jika memakai MySQL eksternal)
ENV DB_DRIVER=sqlite

WORKDIR /var/www/html
COPY . /var/www/html/

# Pastikan data awal & perhitungan perdana ELECTRE sudah terisi serta izin folder tulis aktif
RUN php tests/seed_first_run.php \
    && mkdir -p /var/www/html/sessions /var/www/html/database \
    && chown -R www-data:www-data /var/www/html/sessions /var/www/html/database \
    && chmod -R 775 /var/www/html/sessions /var/www/html/database

EXPOSE 80

# Gunakan port dinamis dari Render / Railway / Cloud ($PORT) atau fallback port 80
CMD ["sh", "-c", "if [ -n \"$PORT\" ] && [ \"$PORT\" != \"80\" ]; then sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT}/g\" /etc/apache2/sites-available/000-default.conf; fi && apache2-foreground"]
