FROM php:8.3-apache

# Install system dependencies for SQLite & PDO extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure runtime database and uploads folders are writable by Apache
RUN mkdir -p /var/www/html/database /var/www/html/uploads/products \
    && chown -R www-data:www-data /var/www/html/database /var/www/html/uploads

EXPOSE 80
