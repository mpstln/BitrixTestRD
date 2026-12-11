FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
    libzip-dev libicu-dev libxml2-dev libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) gd mysqli pdo_mysql zip intl mbstring opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

RUN { \
    echo 'memory_limit = 512M'; \
    echo 'upload_max_filesize = 64M'; \
    echo 'post_max_size = 64M'; \
    echo 'max_input_vars = 10000'; \
    echo 'short_open_tag = On'; \
    echo 'output_buffering = 4096'; \
} > /usr/local/etc/php/conf.d/bitrix.ini

RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

COPY --chown=www-data:www-data bitrix /var/www/html/bitrix
COPY --chown=www-data:www-data upload /var/www/html/upload
COPY --chown=www-data:www-data . /var/www/html/

RUN sed -i "s/'localhost'/'db'/g" /var/www/html/bitrix/.settings.php \
    && rm -f /var/www/html/*.sql