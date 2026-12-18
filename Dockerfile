FROM php:8.4-apache

RUN docker-php-ext-install mysqli

# Внешний JS-пример обращается к магазину по имени каталога.
RUN echo 'Alias /simple_shop_mvc+edit+session_registr+api/ /var/www/html/' >> /etc/apache2/apache2.conf

COPY simple_shop_mvc+edit+session_registr+api/ /var/www/html/
COPY api__shop/ /var/www/html/api__shop/
