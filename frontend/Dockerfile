FROM php:8.2-apache

# Copiar el proyecto a la carpeta pública de Apache
COPY . /var/www/html/

# Habilitar mod_rewrite de Apache (útil para rutas limpias en PHP)
RUN a2enmod rewrite

# Dar permisos a Apache sobre la carpeta
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80