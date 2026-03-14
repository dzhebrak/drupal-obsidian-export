FROM php:8.5-cli

RUN apt-get update && apt-get install -y git unzip zip libxslt-dev

COPY --from=composer:2.8 /usr/bin/composer /usr/local/bin/composer

COPY . /app
WORKDIR /app

RUN composer install --no-interaction --prefer-dist --optimize-autoloader
CMD [ "php", "./export.php" ]