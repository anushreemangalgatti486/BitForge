FROM php:8.2-apache

# Install required PHP extensions for MySQL
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Configure Apache to run on port 8080 (Required for Cloud Run)
RUN sed -i 's/80/${PORT}/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf
RUN a2enmod rewrite

# Set environment variable for Cloud Run port
ENV PORT=8080

# Copy application files to the Apache web root
COPY . /var/www/html/

# Set correct permissions
RUN chown -R www-data:www-data /var/www/html/ \
    && chmod -R 755 /var/www/html/
