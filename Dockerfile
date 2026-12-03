FROM php:8.2-apache

# Install MySQL extensions
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Enable Apache modules
RUN a2enmod rewrite headers

# Configure Apache DocumentRoot overrides
RUN sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Production PHP defaults
RUN { \
    echo "display_errors=Off"; \
    echo "log_errors=On"; \
    echo "error_log=/dev/stderr"; \
    echo "upload_max_filesize=10M"; \
    echo "post_max_size=12M"; \
    echo "session.cookie_httponly=1"; \
    echo "session.use_strict_mode=1"; \
} > /usr/local/etc/php/conf.d/swiftway.ini

WORKDIR /var/www/html
COPY . /var/www/html

RUN chmod +x /var/www/html/docker-entrypoint.sh \
    && chown -R www-data:www-data /var/www/html

EXPOSE 8080
ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
