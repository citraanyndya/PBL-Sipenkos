FROM dunglas/frankenphp:php8.3

RUN install-php-extensions pdo_pgsql pgsql

COPY Caddyfile /etc/caddy/Caddyfile
COPY . /app/public

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]