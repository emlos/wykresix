#!/bin/sh
set -eu

if [ -z "${APP_SECRET:-}" ] && ! grep -q '^APP_SECRET=.' .env.local 2>/dev/null; then
    php -r 'echo "\nAPP_SECRET=", bin2hex(random_bytes(32)), "\n";' >> .env.local
fi

composer install --no-interaction --prefer-dist
php bin/console doctrine:migrations:migrate --no-interaction
exec php -S 0.0.0.0:8000 -t public
