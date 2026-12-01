#!/bin/bash
set -euo pipefail

BASE="/home/oloom"
APP="$BASE/application"
LIVE="$BASE/public_html"
NEXT="$BASE/public_html-next"
OLD="$BASE/public_html-backup"
SOURCE="$BASE/repositories/website"
PHP="/usr/local/bin/php"

trap 'echo "Deployment failed at line $LINENO"' ERR

# Safety checks
test ! -e "$OLD"
test ! -e "$APP/storage-before-cutover"
test ! -e "$APP/public-before-cutover"
test -f "$NEXT/build/manifest.json"
test -L "$NEXT/storage"
"$PHP" -l "$NEXT/index.php"

# Maintenance mode
cd "$LIVE"
"$PHP" artisan down

# Synchronize production storage
mv "$APP/storage" "$APP/storage-before-cutover"
git -C "$SOURCE" archive HEAD storage | tar -xf - -C "$APP"
cp -a "$LIVE/storage/." "$APP/storage/"

# Preserve environment
cp -p "$LIVE/.env" "$APP/.env"
chmod 600 "$APP/.env"

# HTTPS redirect
{
    printf 'RewriteEngine On\n'
    printf 'RewriteCond %%{SERVER_PORT} 80\n'
    printf 'RewriteRule ^(.*)$ https://bagheraloloom.com/$1 [R,L]\n\n'
    cat "$NEXT/.htaccess"
} > "$NEXT/.htaccess.new"

mv "$NEXT/.htaccess.new" "$NEXT/.htaccess"

# Keep administrative script private until reviewed
if [ -f "$NEXT/reindex.php" ]; then
    mv "$NEXT/reindex.php" "$APP/reindex.php.disabled"
fi

# Configure Laravel public path
mv "$APP/public" "$APP/public-before-cutover"
ln -s "$LIVE" "$APP/public"

# Switch public directory
cd "$BASE"
mv "$LIVE" "$OLD"

if ! mv "$NEXT" "$LIVE"; then
    mv "$OLD" "$LIVE"
    exit 1
fi

# Refresh Laravel
cd "$APP"
"$PHP" artisan config:clear
"$PHP" artisan route:clear
"$PHP" artisan view:clear
"$PHP" artisan package:discover

# Database migrations
"$PHP" artisan migrate --force --no-interaction

# Enable website
"$PHP" artisan up

echo "Cutover successful"