#!/bin/bash
set -Eeuo pipefail

# Configuration
SOURCE="/home/oloom/repositories/website"
APP="/home/oloom/application"
PUBLIC="/home/oloom/public_html"
PHP="/usr/local/bin/php"
COMPOSER="/home/oloom/tools/composer.phar"
STATE="/home/oloom/.last-deployed-commit"

# Error handling
trap 'echo "Deployment failed at line $LINENO"' ERR

# Safety checks
test -f "$APP/.env"
test -f "$SOURCE/public/build/manifest.json"
test -f "$SOURCE/deployment/index.php"
test -f "$STATE"
test -L "$APP/public"
test "$(readlink -f "$APP/public")" = "$PUBLIC"

# Get deployment versions
OLD_COMMIT="$(cat "$STATE")"
NEW_COMMIT="$(git -C "$SOURCE" rev-parse HEAD)"

git -C "$SOURCE" cat-file -e "$OLD_COMMIT^{commit}"

echo "Previous commit: $OLD_COMMIT"
echo "New commit: $NEW_COMMIT"

# Create temporary deletion list
DELETE_LIST="$(mktemp)"
trap 'rm -f -- "$DELETE_LIST"' EXIT

# Find deleted files
git -C "$SOURCE" diff \
    --no-renames --diff-filter=DT --name-only -z \
    "$OLD_COMMIT" "$NEW_COMMIT" -- \
    app artisan bootstrap composer.json composer.lock \
    config database lang nova nova-components \
    resources routes public > "$DELETE_LIST"

# Maintenance mode
cd "$APP"
"$PHP" artisan down

# Remove deleted tracked files
echo "Checking deleted files..."

while IFS= read -r -d '' file; do

    case "$file" in
        bootstrap/cache|bootstrap/cache/*|\
        public/.htaccess|public/index.php|\
        public/reindex.php|\
        public/.user.ini|public/php.ini|\
        public/.well-known|public/.well-known/*|\
        public/storage|public/storage/*|\
        public/vendor|public/vendor/*)
            continue
            ;;

        public/*)
            root="$PUBLIC"
            target="$PUBLIC/${file#public/}"
            ;;

        *)
            root="$APP"
            target="$APP/$file"
            ;;
    esac

    # Prevent deletion through symbolic links
    parent="$(dirname "$target")"

    while [[ "$parent" != "$root" ]]; do
        if [[ -L "$parent" ]]; then
            echo "Unsafe symlink: $parent"
            exit 1
        fi

        parent="$(dirname "$parent")"
    done

    # Remove file
    echo "Removing: $target"
    rm -f -- "$target"

    # Remove empty directories
    parent="$(dirname "$target")"

    while [[ "$parent" != "$root" ]]; do
        rmdir -- "$parent" 2>/dev/null || break
        parent="$(dirname "$parent")"
    done

done < "$DELETE_LIST"

# Update backend
echo "Updating backend..."

git -C "$SOURCE" archive "$NEW_COMMIT" \
    app artisan bootstrap composer.json composer.lock \
    config database lang nova nova-components resources routes |
    tar --exclude='bootstrap/cache' \
        -xf - -C "$APP"

# Update public files
echo "Updating public files..."

git -C "$SOURCE" archive "$NEW_COMMIT" public |
    tar --strip-components=1 \
        --exclude='public/.htaccess' \
        --exclude='public/index.php' \
        --exclude='public/reindex.php' \
        --exclude='public/.user.ini' \
        --exclude='public/php.ini' \
        --exclude='public/.well-known' \
        --exclude='public/storage' \
        --exclude='public/vendor' \
        -xf - -C "$PUBLIC"

# Production index
cp "$SOURCE/deployment/index.php" "$PUBLIC/index.php"

# Install dependencies
echo "Installing dependencies..."

cd "$APP"

"$PHP" "$COMPOSER" install \
    --no-dev --prefer-dist --optimize-autoloader \
    --no-interaction --no-scripts

# Refresh Laravel
echo "Refreshing Laravel..."

"$PHP" artisan config:clear
"$PHP" artisan route:clear
"$PHP" artisan view:clear
"$PHP" artisan package:discover
"$PHP" artisan nova:publish

# Database migrations
echo "Running migrations..."

"$PHP" artisan migrate --force --no-interaction

# Enable website
"$PHP" artisan up

# Save successfully deployed commit
STATE_TMP="$(mktemp "$STATE.XXXXXX")"
printf '%s\n' "$NEW_COMMIT" > "$STATE_TMP"
mv -f -- "$STATE_TMP" "$STATE"

echo "Deployment successful"
echo "Deployed commit: $NEW_COMMIT"