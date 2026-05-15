FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip curl librdkafka-dev \
        libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && pecl install rdkafka redis \
    && docker-php-ext-enable rdkafka redis \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

WORKDIR /var/www

# Create Laravel app
RUN composer create-project laravel/laravel /var/www --no-interaction

COPY app_custom/ /var/www/
COPY docker/app/entrypoint.sh /var/www/docker/app/entrypoint.sh

RUN chown -R www-data:www-data /var/www

EXPOSE 8000

ENTRYPOINT ["/var/www/docker/app/entrypoint.sh"]
