FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libfreetype6-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" mysqli gd curl opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY . .

RUN mkdir -p /var/www/html/assets/gambar/profil \
    && touch /var/www/html/midtrans_debug.log \
    && chown -R www-data:www-data /var/www/html/assets /var/www/html/midtrans_debug.log

RUN { \
    echo "date.timezone = Asia/Jakarta"; \
    echo "upload_max_filesize = 10M"; \
    echo "post_max_size = 12M"; \
    echo "expose_php = Off"; \
    } > /usr/local/etc/php/conf.d/beautyland.ini

RUN { \
    echo '<FilesMatch "^(\.env.*|composer\.(json|lock)|.*\.log|.*\.sql)$">'; \
    echo '    Require all denied'; \
    echo '</FilesMatch>'; \
    echo '<DirectoryMatch "^/var/www/html/(database|includes|vendor)/">'; \
    echo '    Require all denied'; \
    echo '</DirectoryMatch>'; \
    } > /etc/apache2/conf-available/beautyland-security.conf \
    && a2enconf beautyland-security

EXPOSE 80
