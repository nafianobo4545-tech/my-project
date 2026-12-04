# Optional container deployment; mi-linux serves public/ with its existing PHP/Apache.
FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's/Listen 80/Listen 3000/' /etc/apache2/ports.conf \
    && sed -ri 's/:80>/:3000>/' /etc/apache2/sites-available/*.conf
WORKDIR /var/www/html
COPY . .
RUN chown -R www-data:www-data /var/www/html
# Supply config/config.local.php as a private read-only runtime mount.
# Never bake database credentials into this image.
EXPOSE 3000
CMD ["apache2-foreground"]
