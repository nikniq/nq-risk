#!/bin/bash
#================================================================
# NQ Risk — LOCAL command-line assistant.
#
#   ./cx.sh            # interactive menu
#   ./cx.sh 20         # run an option directly
#   ./cx.sh 33 "migrate:status"   # …with a second parameter
#
# Runs on your LOCAL machine only. Its server counterpart is deploy.sh.
#
# Settings (override with CX_* environment variables or a git-ignored vars.sh):
#   CX_REMOTE      SSH alias or user@host            (default: nq-risk)
#   CX_REMOTE_APP  app root on the server, from ~    (default: www/nq-risk)
#   CX_APP_URL     public URL for health checks      (default: read from .env APP_URL)
#================================================================

[ -f ./vars.sh ] && source ./vars.sh

REMOTE="${CX_REMOTE:-${REMOTE:-nq-risk}}"
REMOTE_APP="${CX_REMOTE_APP:-${REMOTE_APP:-www/nq-risk}}"
APP_URL="${CX_APP_URL:-${APP_URL:-$(grep -E '^APP_URL=' .env 2>/dev/null | cut -d= -f2- | tr -d '"')}}"
SELECTION="${1:-}"
PARAM2="${2:-}"

remote()     { ssh "$REMOTE" "cd ~/$REMOTE_APP && $*"; }
remote_tty() { ssh -t "$REMOTE" "cd ~/$REMOTE_APP && $*"; }
banner()     { echo "==========================================================="; echo "$1"; echo "==========================================================="; }
need_param() { [ -n "$PARAM2" ] || read -r -p "$1: " PARAM2; }
confirm()    { echo "⚠ $1"; read -r -p "Type 'yes' to continue: " reply; [ "$reply" = "yes" ] || { echo "Skipped."; exit 0; }; }
log_history() { mkdir -p ./log; printf '%s  %s\n' "$(date '+%Y-%m-%d %H:%M')" "$1" >> ./log/history.log; }

if [ -z "$SELECTION" ]; then
  cat <<MENU
=============================================================
NQ Risk — acting on $REMOTE:~/$REMOTE_APP  ($APP_URL)
-------------------------------------------------------------
LOCAL
 10 : TEST: run the test suite
 11 : LINT: run Pint (fix code style)
 12 : SERVE: run the app locally (http://127.0.0.1:8000)
 13 : PUSH: push the current branch to GitHub
ROUTINE
 20 : DEPLOY: pull + migrate + caches on the server
 21 : DEPLOY + run one seeder class
 22 : WHAT'S LIVE: compare server HEAD with local
 23 : MIGRATIONS: status on the server
 24 : CACHES: rebuild (optimize)
 25 : CACHES: clear everything
DIAGNOSE
 30 : HEALTH: $APP_URL and /up
 31 : LOGS: tail the Laravel log
 32 : LOGS: recent errors
 33 : ARTISAN: run a command on the server
MAINTENANCE
 70 : MAINTENANCE MODE: on  [site goes down]
 71 : MAINTENANCE MODE: off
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

  20)
    banner "DEPLOY"
    [ -n "$(git status --porcelain)" ] && { echo "⚠ Uncommitted local changes will NOT deploy:"; git status --short; echo; }
    if [ -n "$(git log --oneline @{u}.. 2>/dev/null)" ]; then
      echo "⚠ Unpushed commits will NOT deploy:"; git log --oneline @{u}..
      confirm "Deploy anyway?"
    fi
    remote_tty "./deploy.sh" && log_history "Deployed $(git log --oneline -1)"
    ;;
  21) banner "DEPLOY + SEEDER"; need_param "Seeder class"; remote_tty "./deploy.sh $PARAM2" && log_history "Deployed with seeder $PARAM2" ;;
  22)
    banner "WHAT'S LIVE"
    LOCAL_HEAD=$(git rev-parse HEAD); SERVER_HEAD=$(remote "git rev-parse HEAD" | tr -d '\r')
    echo "local : $(git log --oneline -1)"; echo "server: $(remote 'git log --oneline -1')"
    [ "$LOCAL_HEAD" = "$SERVER_HEAD" ] && echo "✓ server matches local HEAD" || echo "✗ server differs from local HEAD"
    ;;
  23) banner "MIGRATIONS"; remote "php artisan migrate:status" ;;
  24) banner "CACHES: rebuild"; remote "php artisan optimize" ;;
  25) banner "CACHES: clear"; remote "php artisan optimize:clear" ;;

  30)
    banner "HEALTH: $APP_URL"
    curl -sS -o /dev/null -w 'home : %{http_code} in %{time_total}s\n' --max-time 25 "$APP_URL" || echo "✗ no response"
    curl -sS -o /dev/null -w 'up   : %{http_code}\n' --max-time 25 "$APP_URL/up" || echo "✗ no response"
    ;;
  31) banner "LOGS (Ctrl-C to stop)"; remote_tty "tail -n 40 -f storage/logs/laravel.log" ;;
  32) banner "RECENT ERRORS"; remote "grep -nE '\.(ERROR|CRITICAL|ALERT|EMERGENCY):' storage/logs/laravel.log | tail -n 25" ;;
  33) banner "ARTISAN"; need_param "artisan command (e.g. migrate:status)"; remote_tty "php artisan $PARAM2" ;;

  70) banner "MAINTENANCE ON"; confirm "This takes $APP_URL offline."; remote "php artisan down" && log_history "Maintenance on" ;;
  71) banner "MAINTENANCE OFF"; remote "php artisan up" && log_history "Maintenance off" ;;
  00) ssh -t "$REMOTE" "cd ~/$REMOTE_APP; exec \$SHELL -l" ;;
  qq|q) exit 0 ;;
  *) echo "Unknown selection: $SELECTION"; exit 1 ;;
esac
