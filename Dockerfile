FROM php:8.3-apache

# Install required PHP extensions and CA certificates for TLS cloud MySQL (TiDB, Aiven, RDS).
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Harden PHP runtime defaults for production containers.
RUN { \
      echo 'expose_php = Off'; \
      echo 'display_errors = Off'; \
      echo 'log_errors = On'; \
      echo 'error_log = /dev/stderr'; \
      echo 'upload_max_filesize = 8M'; \
      echo 'post_max_size = 16M'; \
      echo 'memory_limit = 256M'; \
      echo 'session.cookie_httponly = 1'; \
      echo 'session.use_strict_mode = 1'; \
      echo 'date.timezone = UTC'; \
    } > /usr/local/etc/php/conf.d/repairtrack.ini

# Allow .htaccess defense-in-depth rules inside /var/www/html and disable directory listing.
RUN { \
      echo '<Directory /var/www/html>'; \
      echo '    Options -Indexes +FollowSymLinks'; \
      echo '    AllowOverride All'; \
      echo '    Require all granted'; \
      echo '</Directory>'; \
    } > /etc/apache2/conf-available/repairtrack.conf \
    && a2enconf repairtrack

# Create private evidence storage directories OUTSIDE the web document root.
# Mount a persistent disk/volume at /var/lib/repairtrack in cloud deployments.
RUN mkdir -p /var/lib/repairtrack/intake /var/lib/repairtrack/inventory-evidence \
    && chown -R www-data:www-data /var/lib/repairtrack \
    && chmod 700 /var/lib/repairtrack /var/lib/repairtrack/intake /var/lib/repairtrack/inventory-evidence

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html

# Ensure runtime storage outbox dir exists and is writable by www-data.
RUN mkdir -p /var/www/html/storage \
    && chown -R www-data:www-data /var/www/html/storage \
    && chmod 750 /var/www/html/storage

ENV REPAIRTRACK_FORCE_SECURE_COOKIES=1 \
    REPAIRTRACK_INTAKE_STORAGE_PATH=/var/lib/repairtrack/intake \
    REPAIRTRACK_INVENTORY_EVIDENCE_PATH=/var/lib/repairtrack/inventory-evidence \
    PORT=80

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD php -r '$p = getenv("PORT") ?: "80"; $s = @file_get_contents("http://127.0.0.1:" . $p . "/index.php"); exit($s === false ? 1 : 0);'

# Respect dynamic $PORT (Render, Railway, Cloud Run, Fly.io) cleanly at startup.
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
