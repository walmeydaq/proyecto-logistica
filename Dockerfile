# Imagen personalizada del servidor web de Logística Integral Perú
# Base oficial: Apache + PHP 8.4
FROM php:8.4-apache

LABEL maintainer="Equipo de Desarrollo - Logística Integral Perú" \
      description="Servidor web Apache + PHP 8.4 con extensión mysqli" \
      version="1.0"

# Instala la extensión mysqli durante la construcción de la imagen
# (así cualquier contenedor creado desde esta imagen ya la tiene)
RUN docker-php-ext-install mysqli \
    && docker-php-ext-enable mysqli

# Directorio de trabajo dentro del contenedor
WORKDIR /var/www/html

# Copia el código fuente a la imagen
# (en desarrollo, el bind mount de compose.yaml lo reemplaza por ./www)
COPY www/ /var/www/html/

# Puerto interno del servidor Apache
EXPOSE 80
