FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd mysqli pdo_mysql \
    && (a2dismod mpm_event mpm_worker || true) \
    && rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php-custom.ini /usr/local/etc/php/conf.d/99-rootify.ini
COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY BACKEND/ /var/www/html/ROOTIFY/BACKEND/
COPY WEBSITE/ /var/www/html/ROOTIFY/WEBSITE/
COPY docker/bootstrap_db.php /usr/local/bin/bootstrap_db.php
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN printf '<?php header("Location: /ROOTIFY/WEBSITE/index.php", true, 302); exit;\n' > /var/www/html/index.php \
    && printf '<?php require "/var/www/html/ROOTIFY/BACKEND/api/health.php";\n' > /var/www/html/health.php \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /var/www/html/ROOTIFY/BACKEND/uploads/clinical_images /var/www/html/ROOTIFY/BACKEND/uploads/profiles \
    && chown -R www-data:www-data /var/www/html/ROOTIFY/BACKEND/uploads \
    && chmod -R 775 /var/www/html/ROOTIFY/BACKEND/uploads \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
