
FROM php:8.5-apache

# Install required system packages
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Install MySQL extension
RUN docker-php-ext-install mysqli

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy project files
COPY . .

# Install project dependencies
RUN composer install --no-interaction --prefer-dist

# Enable Apache rewrite
RUN a2enmod rewrite \
    && printf '<Directory /var/www/html>\nAllowOverride All\n</Directory>\n' \
    > /etc/apache2/conf-available/credentia.conf \
    && a2enconf credentia

# Configure upload directory
RUN mkdir -p uploads/profiles \
    && chown -R www-data:www-data uploads

# Expose Apache port
EXPOSE 80

# Start Apache
CMD ["apache2-foreground"]
