FROM docker.abrha.net/library/wordpress:7.1.5-php8.3-apache

ARG TARGETARCH

# The Boom theme contains ionCube-encoded PHP. Install the Linux Loader for
# this PHP version and container architecture; the host's Windows DLLs cannot
# be used inside this Linux image.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends ca-certificates curl tar; \
    case "${TARGETARCH:-amd64}" in \
      amd64) loader_archive="ioncube_loaders_lin_x86-64.tar.gz" ;; \
      arm64) loader_archive="ioncube_loaders_lin_aarch64.tar.gz" ;; \
      *) echo "Unsupported ionCube target architecture: ${TARGETARCH}" >&2; exit 1 ;; \
    esac; \
    curl --fail --location --silent --show-error \
      "https://downloads.ioncube.com/loader_downloads/${loader_archive}" \
      --output /tmp/ioncube-loaders.tar.gz; \
    tar -xzf /tmp/ioncube-loaders.tar.gz -C /tmp; \
    install -m 0644 /tmp/ioncube/ioncube_loader_lin_8.3.so \
      "$(php-config --extension-dir)/ioncube_loader_lin_8.3.so"; \
    echo "zend_extension=$(php-config --extension-dir)/ioncube_loader_lin_8.3.so" \
      > /usr/local/etc/php/conf.d/00-ioncube.ini; \
    php -m | grep -qi '^ionCube Loader$'; \
    rm -rf /tmp/ioncube /tmp/ioncube-loaders.tar.gz /var/lib/apt/lists/*

WORKDIR /var/www/html

# The tracked WordPress tree and plugins are copied into the image. Local
# configuration and uploads are excluded by .dockerignore.
COPY --chown=www-data:www-data . /var/www/html/

# Keep the root rewrite rules explicit in the image and reject the malformed
# SyncBasalam boundary that previously caused Apache to return HTTP 500.
COPY --chown=www-data:www-data .htaccess /var/www/html/.htaccess
RUN ! grep -Fq '</IfModule># BEGIN SyncBasalam Async' /var/www/html/.htaccess

EXPOSE 80
