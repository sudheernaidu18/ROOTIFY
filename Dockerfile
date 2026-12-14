FROM php:8.2-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
        nginx \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd mysqli pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php-custom.ini /usr/local/etc/php/conf.d/99-rootify.ini
COPY docker/php-fpm-env.conf /usr/local/etc/php-fpm.d/zz-rootify.conf
COPY docker/nginx.conf /etc/nginx/sites-available/default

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
    && nginx -t

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
