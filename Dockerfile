FROM php:8.2-apache

# Instalar extensiones de MySQL (PDO y MySQLi)
RUN docker-php-ext-install pdo_mysql mysqli \
    && a2enmod rewrite

# Permitir .htaccess en /var/www/html
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html

# Crear carpetas de uploads con permisos para Apache
RUN mkdir -p /var/www/html/uploads/avatares /var/www/html/uploads/comprobantes \
    && chown -R www-data:www-data /var/www/html/uploads

# Escuchar en el puerto dinámico de Railway ($PORT)
CMD sh -c 'PORT=${PORT:-8080}; sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf; sed -i "s/:80/:${PORT}/" /etc/apache2/sites-available/000-default.conf; apache2-foreground'
