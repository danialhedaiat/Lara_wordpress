FROM wordpress:7.1.5-php8.3-apache

WORKDIR /var/www/html

# The tracked WordPress tree and plugins are copied into the image. Local
# configuration and uploads are excluded by .dockerignore.
COPY --chown=www-data:www-data . /var/www/html/

EXPOSE 80
