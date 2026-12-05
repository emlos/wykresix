FROM php:8.5-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev unzip \
    && docker-php-ext-install intl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/start.sh /usr/local/bin/wykresix-start

WORKDIR /app

CMD ["sh", "/usr/local/bin/wykresix-start"]
