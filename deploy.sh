#!/usr/bin/env bash
# NQ Risk — production deploy. Run ON the server, from the app root:
#
#   ./deploy.sh                 # pull + composer (if lockfile moved) + migrate + caches + verify
#   ./deploy.sh SomeSeeder      # …and run one seeder class
#
# The web server's document root must be this repo's public_html/ directory.
# Its local counterpart is cx.sh (option 20 runs this script over SSH).

set -euo pipefail
cd "$(dirname "$0")"

if [ ! -f .env ]; then
    echo "✗ .env is missing. Copy .env.example, fill it in, and run: php artisan key:generate"
    exit 1
fi

echo "→ git pull"
LOCK_BEFORE=$(git rev-parse HEAD:composer.lock 2>/dev/null || echo none)
git pull --ff-only
LOCK_AFTER=$(git rev-parse HEAD:composer.lock 2>/dev/null || echo none)

if [ "$LOCK_BEFORE" != "$LOCK_AFTER" ] || [ ! -d vendor ]; then
    echo "→ composer install"
    composer install --no-dev --optimize-autoloader --no-interaction
fi

echo "→ migrate"
php artisan migrate --force

if [ -n "${1:-}" ]; then
    echo "→ db:seed --class=$1"
    php artisan db:seed --class="$1" --force
fi

echo "→ cache config/routes/views"
php artisan optimize

echo "→ verify"
php artisan migrate:status --pending 2>/dev/null | grep -q Pending && { echo "✗ migrations still pending"; exit 1; }
php artisan route:list --path=games >/dev/null
[ -f public_html/index.php ] || { echo "✗ public_html/index.php missing"; exit 1; }

echo "✓ deployed $(git log --oneline -1)"
