FROM php:8.4-apache

# sodium and pdo_sqlite are part of the official image
RUN set -eux; \
    a2enmod headers; \
    { \
      echo 'ServerTokens Prod'; \
      echo 'ServerSignature Off'; \
      echo '<VirtualHost *:80>'; \
      echo '  DocumentRoot /var/www/app/public'; \
      echo '  <Directory /var/www/app/public>'; \
      echo '    AllowOverride None'; \
      echo '    Require all granted'; \
      echo '    FallbackResource /index.php'; \
      echo '    Options -Indexes'; \
      echo '  </Directory>'; \
      echo '  Header always set X-Content-Type-Options nosniff'; \
      echo '  Header always set Referrer-Policy same-origin'; \
      echo '  <LocationMatch "^/assets/">'; \
      echo '    Header set Cache-Control "public, max-age=31536000, immutable"'; \
      echo '  </LocationMatch>'; \
      echo '</VirtualHost>'; \
    } > /etc/apache2/sites-available/000-default.conf; \
    { \
      echo 'expose_php = Off'; \
      echo 'display_errors = Off'; \
      echo 'log_errors = On'; \
      echo 'session.cookie_httponly = 1'; \
      echo 'session.use_strict_mode = 1'; \
    } > /usr/local/etc/php/conf.d/pyp.ini

COPY --chown=root:root . /var/www/app
RUN mkdir -p /var/www/app/data && chown -R www-data:www-data /var/www/app/data && chmod 700 /var/www/app/data

ENV PYP_DATA_DIR=/var/www/app/data
VOLUME ["/var/www/app/data"]
EXPOSE 80

HEALTHCHECK --interval=30s --timeout=3s CMD php -r 'exit(@file_get_contents("http://127.0.0.1/api/v1/health") ? 0 : 1);'
