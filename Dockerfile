FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) mysqli pdo pdo_mysql gd opcache \
    && a2enmod rewrite headers deflate expires \
    && rm -rf /var/lib/apt/lists/* \
    && printf "output_buffering = 4096\ndisplay_errors = Off\nlog_errors = On\nrealpath_cache_size = 4096K\nrealpath_cache_ttl = 600\nopcache.enable = 1\nopcache.memory_consumption = 128\nopcache.interned_strings_buffer = 16\nopcache.max_accelerated_files = 10000\nopcache.validate_timestamps = 0\nopcache.save_comments = 1\n" > /usr/local/etc/php/conf.d/finfriend.ini

RUN printf "<VirtualHost *:80>\n\tDocumentRoot /var/www/html/files\n\tDirectoryIndex index.php index.html\n\t<Directory /var/www/html/files>\n\t\tOptions -Indexes +FollowSymLinks\n\t\tAllowOverride All\n\t\tRequire all granted\n\t</Directory>\n</VirtualHost>\n" > /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /var/www/html/files/uploads /var/www/html/files/profile \
    && chown -R www-data:www-data /var/www/html/files/uploads /var/www/html/files/profile

EXPOSE 8080

CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/80/$PORT/g\" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
