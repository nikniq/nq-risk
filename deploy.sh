#!/usr/bin/env bash
# NQ Risk — production deploy. Run ON the server, from the app root.
#
#   ./deploy.sh                 pull → backup DB (if migrations pending) → composer → migrate → cache → verify
#   ./deploy.sh SomeSeeder      …and run one seeder class afterwards
#   ./deploy.sh --rollback      return the code to the commit before the last deploy
#   ./deploy.sh --backup        back up the database only
#   ./deploy.sh --check         pre-flight checks only, change nothing
#
# If any step after the pull fails, the code is reset to the previous commit
# and the site is brought back up. Migrations are NOT reversed automatically:
# restore from the backup this script took (storage/backups/) if needed.
#
# The web server's document root must be this repo's public_html/ directory.
# Its local counterpart is cx.sh (option 20 runs this script over SSH).

set -Eeuo pipefail
cd "$(dirname "$0")"

STATE_DIR=storage/app/deploy
BACKUP_DIR=storage/backups
KEEP_BACKUPS=10
mkdir -p "$STATE_DIR" "$BACKUP_DIR"

say()  { echo "→ $*"; }
warn() { echo "⚠ $*"; }
die()  { echo "✗ $*" >&2; exit 1; }
env_value() { { grep -E "^$1=" .env 2>/dev/null || true; } | tail -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

preflight() {
    [ -f .env ] || die ".env is missing. Copy .env.example, fill it in, then: php artisan key:generate"
    [ -n "$(env_value APP_KEY)" ] || die "APP_KEY is empty. Run: php artisan key:generate"
    [ -f public_html/index.php ] || die "public_html/index.php is missing"
    command -v php >/dev/null || die "php is not on PATH"

    [ "$(env_value APP_ENV)" = "production" ] || warn "APP_ENV is '$(env_value APP_ENV)', not production"
    [ "$(env_value APP_DEBUG)" = "false" ] || warn "APP_DEBUG is not false — stack traces would be public"
    [ "$(env_value MAIL_MAILER)" != "log" ] || warn "MAIL_MAILER=log — verification emails will not be delivered"
    [ -n "$(env_value GOOGLE_CLIENT_ID)" ] || warn "Google sign-in is not configured"
    [ -n "$(env_value NIKNIQ_CLIENT_ID)" ] || warn "Nikniq sign-in is not configured"
    [ -w storage ] && [ -w bootstrap/cache ] || die "storage/ and bootstrap/cache/ must be writable"
    return 0
}

backup_db() {
    local stamp file driver
    stamp=$(date +%Y%m%d-%H%M%S)
    driver=$(env_value DB_CONNECTION)
    case "$driver" in
        sqlite)
            local db; db=$(env_value DB_DATABASE); db=${db:-database/database.sqlite}
            [ -f "$db" ] || { warn "no SQLite file at $db, skipping backup"; return 0; }
            file="$BACKUP_DIR/db-$stamp.sqlite.gz"
            if command -v sqlite3 >/dev/null; then
                sqlite3 "$db" ".backup '$BACKUP_DIR/tmp.sqlite'" && gzip -c "$BACKUP_DIR/tmp.sqlite" > "$file" && rm -f "$BACKUP_DIR/tmp.sqlite"
            else
                gzip -c "$db" > "$file"
            fi ;;
        mysql|mariadb)
            file="$BACKUP_DIR/db-$stamp.sql.gz"
            MYSQL_PWD="$(env_value DB_PASSWORD)" mysqldump --single-transaction --no-tablespaces \
                -h "$(env_value DB_HOST)" -P "$(env_value DB_PORT)" -u "$(env_value DB_USERNAME)" \
                "$(env_value DB_DATABASE)" | gzip > "$file" ;;
        *)
            warn "no backup routine for DB_CONNECTION=$driver"; return 0 ;;
    esac
    chmod 600 "$file"
    say "backup: $file ($(du -h "$file" | cut -f1))"
    # Keep the newest $KEEP_BACKUPS.
    ls -1t "$BACKUP_DIR"/db-* 2>/dev/null | tail -n +$((KEEP_BACKUPS + 1)) | xargs -r rm -f
}

case "${1:-}" in
    --check)  preflight; echo "✓ pre-flight passed"; exit 0 ;;
    --backup) preflight; backup_db; exit 0 ;;
    --rollback)
        PREV=$(cat "$STATE_DIR/previous_head" 2>/dev/null) || die "no previous deploy recorded"
        say "rolling code back to $(git log --oneline -1 "$PREV")"
        git reset --hard "$PREV"
        composer install --no-dev --optimize-autoloader --no-interaction
        php artisan optimize
        php artisan queue:restart
        echo "✓ rolled back. Migrations were not reversed; restore a backup from $BACKUP_DIR if the schema changed."
        exit 0 ;;
esac

preflight

PREV_HEAD=$(git rev-parse HEAD)
LOCK_BEFORE=$(git rev-parse HEAD:composer.lock 2>/dev/null || echo none)
WENT_DOWN=0

on_failure() {
    echo "✗ deploy failed — restoring $(git log --oneline -1 "$PREV_HEAD")" >&2
    git reset --hard "$PREV_HEAD" >/dev/null
    composer install --no-dev --optimize-autoloader --no-interaction >/dev/null 2>&1 || true
    php artisan optimize >/dev/null 2>&1 || true
    [ "$WENT_DOWN" = 1 ] && php artisan up || true
    echo "  If migrations ran, check them: php artisan migrate:status (backups in $BACKUP_DIR)" >&2
}

say "git pull"
git pull --ff-only
trap on_failure ERR

if [ "$(git rev-parse HEAD)" = "$PREV_HEAD" ]; then
    say "already up to date at $(git log --oneline -1)"
fi

if [ "$LOCK_BEFORE" != "$(git rev-parse HEAD:composer.lock 2>/dev/null || echo none)" ] || [ ! -d vendor ]; then
    say "composer install"
    composer install --no-dev --optimize-autoloader --no-interaction
fi

PENDING=$(php artisan migrate:status --pending 2>/dev/null || true)
if grep -q Pending <<<"$PENDING"; then
    backup_db
    say "maintenance mode on while migrating"
    php artisan down --retry=15
    WENT_DOWN=1
    php artisan migrate --force
    php artisan up
    WENT_DOWN=0
else
    say "no pending migrations"
fi

if [ -n "${1:-}" ]; then
    say "db:seed --class=$1"
    php artisan db:seed --class="$1" --force
fi

say "cache config/routes/views"
php artisan optimize

say "restart queue workers"
php artisan queue:restart

say "verify"
php artisan route:list --path=games >/dev/null
APP_URL=$(env_value APP_URL)
if [ -n "$APP_URL" ] && command -v curl >/dev/null; then
    CODE=$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "$APP_URL/up" || echo 000)
    [ "$CODE" = 200 ] || { echo "✗ $APP_URL/up returned $CODE" >&2; false; }
fi

trap - ERR
[ "$(git rev-parse HEAD)" != "$PREV_HEAD" ] && echo "$PREV_HEAD" > "$STATE_DIR/previous_head"
echo "$(date '+%Y-%m-%d %H:%M') $(git log --oneline -1)" >> "$STATE_DIR/history.log"
echo "✓ deployed $(git log --oneline -1)"
