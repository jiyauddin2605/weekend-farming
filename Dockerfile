FROM php:8.2-apache

# Install MySQL extension
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli

# Copy project files to the server
COPY . /var/www/html/

EXPOSE 80