#!/bin/bash
set -euo pipefail

SOURCE="/home/oloom/repositories/website"
APP="/home/oloom/application"
PUBLIC="/home/oloom/public_html"
PHP="/usr/local/bin/php"
COMPOSER="/home/oloom/tools/composer.phar"

trap 'echo "Deployment failed at line $LINENO"' ERR

# Safety checks
test -f "$APP/.env"
test -f "$SOURCE/public/build/manifest.json"
test -L "$APP/public"
test "$(readlink -f "$APP/public")" = "$PUBLIC"

# Maintenance mode
cd "$APP"
"$PHP" artisan down

# Update backend
git -C "$SOURCE" archive HEAD \
    app artisan bootstrap composer.json composer.lock \
    config database lang nova nova-components resources routes |
    tar --exclude='bootstrap/cache' -xf - -C "$APP"

# Update public files
git -C "$SOURCE" archive HEAD public |
    tar --strip-components=1 \
        --exclude='public/.htaccess' \
        --exclude='public/index.php' \
        --exclude='public/reindex.php' \
        --exclude='public/storage' \
        -xf - -C "$PUBLIC"

cp "$SOURCE/deployment/index.php" "$PUBLIC/index.php"

# Install dependencies
"$PHP" "$COMPOSER" install \
    --no-dev --prefer-dist --optimize-autoloader \
    --no-interaction --no-scripts

# Refresh Laravel
"$PHP" artisan config:clear
"$PHP" artisan route:clear
"$PHP" artisan view:clear
"$PHP" artisan package:discover
"$PHP" artisan nova:publish

# Database migrations
"$PHP" artisan migrate --force --no-interaction

# Enable website
"$PHP" artisan up

echo "Deployment successful"