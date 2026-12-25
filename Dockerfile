FROM dunglas/frankenphp:php8.3

RUN install-php-extensions pdo_pgsql pgsql

COPY php-custom.ini /usr/local/etc/php/conf.d/zz-custom.ini
COPY Caddyfile /etc/caddy/Caddyfile
COPY . /app/public

RUN rm -f /app/public/Dockerfile /app/public/Caddyfile /app/public/php-custom.ini

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]