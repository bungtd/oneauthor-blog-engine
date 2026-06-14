# ──────────────────────────────────────────
# OneAuthor Blog Engine — PHP-FPM Dockerfile
# ──────────────────────────────────────────

FROM php:8.4-fpm-alpine

LABEL project="oneauthor_blog_engine"
LABEL service="oneauthor_app"

# System dependencies
RUN apk add --no-cache \
    bash \
    curl \
    git \
    unzip \
    libpq-dev \
    libzip-dev \
    icu-dev \
    oniguruma-dev \
    linux-headers \
    $PHPIZE_DEPS \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pdo_mysql \
        zip \
        intl \
        opcache \
        bcmath \
    && pecl install redis \
    && docker-php-ext-enable redis \
    # Install pgvector extension for PostgreSQL
    && pecl install pgvector \
    && docker-php-ext-enable pgvector \
    && apk del $PHPIZE_DEPS \
    && rm -rf /tmp/pear /var/cache/apk/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Working directory
WORKDIR /var/www/html

# Copy application files
COPY . .

# Install production dependencies
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --classmap-authoritative \
    && composer clear-cache

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

# PHP production configuration
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-oneauthor.ini

# Entrypoint
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

USER www-data

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
