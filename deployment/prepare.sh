#!/bin/bash
set -euo pipefail

SOURCE="/home/oloom/repositories/website"
DEST="/home/oloom/application"
PHP="/usr/local/bin/php"
COMPOSER="/home/oloom/tools/composer.phar"

mkdir "$DEST"
cd "$SOURCE"

git archive HEAD \
    app artisan bootstrap composer.json composer.lock \
    config database lang nova nova-components \
    public resources routes storage |
    tar -xf - -C "$DEST"

cd "$DEST"

"$PHP" "$COMPOSER" install \
    --no-dev --prefer-dist --optimize-autoloader \
    --no-interaction --no-scripts

echo "Preparation successful"