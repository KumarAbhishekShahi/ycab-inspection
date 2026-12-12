# Local development only — production runs on cPanel shared hosting.
FROM php:8.2-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql gd \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

# Mirror typical cPanel limits so surprises show up locally
RUN { \
  echo 'upload_max_filesize=8M'; \
  echo 'post_max_size=10M'; \
  echo 'max_execution_time=60'; \
  echo 'memory_limit=256M'; \
  echo 'max_file_uploads=20'; \
} > /usr/local/etc/php/conf.d/ycab.ini

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf
