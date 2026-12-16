FROM php:8.2-apache

# Añadir Composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Instalar dependencias del sistema y extensiones PHP necesarias
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    libzip-dev libonig-dev \
    default-mysql-client \
    && docker-php-ext-install pdo pdo_mysql zip mbstring \
    && a2enmod rewrite \
    && echo "upload_max_filesize = 20M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 20M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && rm -rf /var/lib/apt/lists/*

# Copiar nuestra configuración de Apache con AllowOverride All
COPY 000-default.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
