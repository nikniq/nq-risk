#!/bin/bash
#================================================================
# NQ Risk — LOCAL command-line assistant.
#
#   ./cx.sh                         interactive menu
#   ./cx.sh 20                      run an option directly
#   ./cx.sh 33 "migrate:status"     …with a parameter
#
# Runs on your LOCAL machine only. Its server counterpart is deploy.sh.
#
# Settings (CX_* environment variables, or a git-ignored vars.sh):
#   CX_REMOTE       SSH alias or user@host            (default: nq-risk)
#   CX_REMOTE_APP   app root on the server, from ~    (default: www/nq-risk)
#   CX_APP_URL      public URL for health checks      (default: APP_URL in .env)
#   CX_SKIP_TESTS=1 deploy without the local test gate
#================================================================

cd "$(dirname "$0")" || exit 1
[ -f ./vars.sh ] && source ./vars.sh

REMOTE="${CX_REMOTE:-${REMOTE:-nq-risk}}"
REMOTE_APP="${CX_REMOTE_APP:-${REMOTE_APP:-www/nq-risk}}"
APP_URL="${CX_APP_URL:-${APP_URL:-$(grep -E '^APP_URL=' .env 2>/dev/null | cut -d= -f2- | tr -d '"')}}"
SELECTION="${1:-}"
PARAM2="${2:-}"

remote()      { ssh "$REMOTE" "cd ~/$REMOTE_APP && $*"; }
remote_tty()  { ssh -t "$REMOTE" "cd ~/$REMOTE_APP && $*"; }
banner()      { printf '%s\n%s\n%s\n' "===========================================================" "$1" "==========================================================="; }
need_param()  { [ -n "$PARAM2" ] || read -r -p "$1: " PARAM2; }
confirm()     { echo "⚠ $1"; read -r -p "Type 'yes' to continue: " reply; [ "$reply" = "yes" ] || { echo "Skipped."; exit 0; }; }
log_history() { mkdir -p ./log; printf '%s  %s\n' "$(date '+%Y-%m-%d %H:%M')" "$1" >> ./log/history.log; }

# Tests + style must pass before anything ships.
gate() {
  [ "${CX_SKIP_TESTS:-0}" = 1 ] && { echo "⚠ CX_SKIP_TESTS=1 — skipping the test gate"; return 0; }
  echo "→ tests"; php artisan test --compact || { echo "✗ tests failed — not deploying"; exit 1; }
  echo "→ style"; ./vendor/bin/pint --test >/dev/null || { echo "✗ Pint found style issues (run option 11) — not deploying"; exit 1; }
}

# Refuse to deploy work that is not on GitHub, since the server pulls from there.
require_pushed() {
  if [ -n "$(git status --porcelain)" ]; then
    echo "⚠ Uncommitted local changes will NOT deploy:"; git status --short; echo
  fi
  git fetch -q origin 2>/dev/null
  if [ -n "$(git log --oneline @{u}.. 2>/dev/null)" ]; then
    echo "⚠ Unpushed commits will NOT deploy:"; git log --oneline @{u}..
    confirm "Deploy what is on GitHub anyway?"
  fi
}

if [ -z "$SELECTION" ]; then
  cat <<MENU
=============================================================
NQ Risk — $REMOTE:~/$REMOTE_APP  ($APP_URL)
-------------------------------------------------------------
LOCAL
 10 : TEST: run the test suite
 11 : LINT: fix code style with Pint
 12 : SERVE: run the app locally
 13 : PUSH: push the current branch to GitHub
 14 : PRE-FLIGHT: tests + style, as the deploy gate runs them
ROUTINE
 20 : DEPLOY: test gate, then pull/backup/migrate/cache/verify on the server
 21 : DEPLOY + run one seeder class
 22 : WHAT'S LIVE: compare server HEAD with local
 23 : MIGRATIONS: status on the server
 24 : CACHES: rebuild (optimize)
 25 : CACHES: clear everything
 26 : COMPOSER: install production dependencies
 27 : ROLLBACK: code back to the previous deploy  [confirms]
 28 : HISTORY: recent deploys on the server
DIAGNOSE
 30 : HEALTH: $APP_URL and /up
 31 : LOGS: tail the Laravel log
 32 : LOGS: recent errors
 33 : ARTISAN: run a command on the server
 34 : CONFIG: server pre-flight (mail, OAuth, debug, permissions)
 35 : DISK: storage, logs and backups sizes
QUEUE
 50 : QUEUE: list failed jobs
 51 : QUEUE: retry all failed jobs
 52 : QUEUE: process the queue now (until empty)
BACKUP
 90 : BACKUP: database on the server now
 91 : BACKUP: download the latest server backup to ./backups
MAINTENANCE
 70 : MAINTENANCE MODE: on  [site goes down]
 71 : MAINTENANCE MODE: off
 74 : LOGS: truncate the server log  [confirms]
 00 : CONNECT: ssh to $REMOTE
 qq : Quit
=============================================================
MENU
  read -r -p "Selection: " SELECTION
fi

case "$SELECTION" in
  10) banner "TEST"; php artisan test ;;
  11) banner "LINT"; ./vendor/bin/pint ;;
  12) banner "SERVE"; php artisan serve ;;
  13) banner "PUSH"; git status --short; git push -u origin "$(git branch --show-current)" ;;
  14) banner "PRE-FLIGHT"; gate && echo "✓ ready to deploy" ;;

  20) banner "DEPLOY"; gate; require_pushed
      remote_tty "./deploy.sh" && log_history "Deployed $(git log --oneline -1 origin/main)" ;;
  21) banner "DEPLOY + SEEDER"; need_param "Seeder class"; gate; require_pushed
      remote_tty "./deploy.sh $PARAM2" && log_history "Deployed with seeder $PARAM2" ;;
  22) banner "WHAT'S LIVE"
      LOCAL_HEAD=$(git rev-parse HEAD); SERVER_HEAD=$(remote "git rev-parse HEAD" | tr -d '\r')
      echo "local : $(git log --oneline -1)"; echo "server: $(remote 'git log --oneline -1')"
      if [ "$LOCAL_HEAD" = "$SERVER_HEAD" ]; then echo "✓ server matches local HEAD"
      else echo "✗ server differs — local commits not live:"; git log --oneline "$SERVER_HEAD"..HEAD 2>/dev/null; fi ;;
  23) banner "MIGRATIONS"; remote "php artisan migrate:status" ;;
  24) banner "CACHES: rebuild"; remote "php artisan optimize" ;;
  25) banner "CACHES: clear"; remote "php artisan optimize:clear" ;;
  26) banner "COMPOSER"; remote_tty "composer install --no-dev --optimize-autoloader --no-interaction" ;;
  27) banner "ROLLBACK"; remote "cat storage/app/deploy/previous_head 2>/dev/null | xargs -I{} git log --oneline -1 {}" | sed 's/^/back to: /'
      confirm "Roll the server's code back? Migrations are not reversed."
      remote_tty "./deploy.sh --rollback" && log_history "Rolled back" ;;
  28) banner "DEPLOY HISTORY"; remote "tail -n 15 storage/app/deploy/history.log 2>/dev/null || echo 'no deploys recorded yet'" ;;

  30) banner "HEALTH: $APP_URL"
      [ -n "$APP_URL" ] || { echo "Set CX_APP_URL or APP_URL in .env"; exit 1; }
      curl -sS -o /dev/null -w 'home  : %{http_code} in %{time_total}s\n' --max-time 25 "$APP_URL" || echo "✗ no response"
      curl -sS -o /dev/null -w 'up    : %{http_code}\n' --max-time 25 "$APP_URL/up" || echo "✗ no response"
      curl -sS -o /dev/null -w 'login : %{http_code}\n' --max-time 25 "$APP_URL/login" || echo "✗ no response"
      curl -sS -o /dev/null -w '.env  : %{http_code} (must not be 200)\n' --max-time 25 "$APP_URL/.env" ;;
  31) banner "LOGS (Ctrl-C to stop)"; remote_tty "tail -n 40 -f storage/logs/laravel.log" ;;
  32) banner "RECENT ERRORS"; remote "grep -nE '\.(ERROR|CRITICAL|ALERT|EMERGENCY):' storage/logs/laravel.log | tail -n 25" ;;
  33) banner "ARTISAN"; need_param "artisan command (e.g. migrate:status)"; remote_tty "php artisan $PARAM2" ;;
  34) banner "CONFIG"; remote "./deploy.sh --check && php artisan about --only=environment,drivers" ;;
  35) banner "DISK"; remote "du -sh storage/logs storage/backups storage/framework database 2>/dev/null; df -h . | tail -1" ;;

  50) banner "FAILED JOBS"; remote "php artisan queue:failed" ;;
  51) banner "RETRY FAILED"; remote "php artisan queue:retry all" ;;
  52) banner "PROCESS QUEUE"; remote "php artisan queue:work --stop-when-empty --tries=3" ;;

  90) banner "BACKUP"; remote "./deploy.sh --backup" && log_history "Backed up database" ;;
  91) banner "DOWNLOAD BACKUP"
      LATEST=$(remote "ls -1t storage/backups/db-* 2>/dev/null | head -1" | tr -d '\r')
      [ -n "$LATEST" ] || { echo "No backups on the server. Run option 90 first."; exit 1; }
      mkdir -p ./backups && scp "$REMOTE:$REMOTE_APP/$LATEST" ./backups/ && chmod 600 "./backups/$(basename "$LATEST")" \
        && echo "✓ saved ./backups/$(basename "$LATEST")" ;;

  70) banner "MAINTENANCE ON"; confirm "This takes $APP_URL offline."; remote "php artisan down --retry=60" && log_history "Maintenance on" ;;
  71) banner "MAINTENANCE OFF"; remote "php artisan up" && log_history "Maintenance off" ;;
  74) banner "TRUNCATE LOG"; confirm "This discards the server's Laravel log."; remote ": > storage/logs/laravel.log" && log_history "Truncated log" ;;
  00) ssh -t "$REMOTE" "cd ~/$REMOTE_APP; exec \$SHELL -l" ;;
  qq|q) exit 0 ;;
  *) echo "Unknown selection: $SELECTION"; exit 1 ;;
esac
