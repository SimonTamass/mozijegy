FROM php:8.3-cli

WORKDIR /app
RUN docker-php-ext-install pdo pdo_sqlite
COPY . .

EXPOSE 8000
CMD ["sh", "-c", "php scripts/migrate.php --seed && php -S 0.0.0.0:8000 -t public public/router.php"]
