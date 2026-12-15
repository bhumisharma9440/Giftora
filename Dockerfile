FROM php:8.3-apache

# Install PDO MySQL extension (pdo, pdo_sqlite, sqlite3, fileinfo are built into php:8.3-apache)
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure runtime SQLite database and product upload folders are writable by Apache
RUN mkdir -p /var/www/html/database /var/www/html/uploads/products \
    && chown -R www-data:www-data /var/www/html/database /var/www/html/uploads \
    && chmod -R 775 /var/www/html/database /var/www/html/uploads

# Dynamically bind Apache to Render's $PORT (defaults to 80 locally)
CMD sh -c 'PORT=${PORT:-80}; sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf; sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf; apache2-foreground'
