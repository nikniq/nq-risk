# NQ Risk

Laravel foundation for a turn-based, territorial strategy game. The web document root is `public_html/`; application code, configuration, and dependencies must remain outside the web root.

## Requirements

- PHP 8.3+
- Composer
- SQLite for local development (or another Laravel-supported database)

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Open the URL printed by `artisan serve`. For a web server deployment, point its document root at the repository's `public_html/` directory, not the repository root.

Configure a working mail transport in `.env` to send registration verification emails. For local development, `MAIL_MAILER=log` writes the verification link to `storage/logs/laravel.log`.

## Authentication

- Email and password registration, sign-in, sign-out, and signed email verification are included.
- Unverified email accounts cannot access the campaign lobby.
- Google OAuth uses Laravel Socialite. Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI`; register that exact callback URL with Google.
- Nikniq OAuth uses the included generic OAuth 2.0 provider with PKCE. Configure its OAuth client and endpoints in `.env` as shown below. The user-info endpoint must return a JSON object with verified email, a stable subject ID, and a name (or configure the JSON paths).
- Provider identities are linked by provider subject ID. A provider login is not silently linked to an existing password account by matching email; instead, signed-in users connect Google or Nikniq from their profile.
- Sign-in buttons appear only for providers that are fully configured. Failed or expired callbacks return to the sign-in page with a message.
- Accounts created through a provider have no password until the user sets one on their profile. The last sign-in method can't be disconnected.

```dotenv
APP_NAME="NQ Risk"
APP_URL=https://your-game.example

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"

NIKNIQ_CLIENT_ID=
NIKNIQ_CLIENT_SECRET=
NIKNIQ_REDIRECT_URI="${APP_URL}/auth/nikniq/callback"
# Either the OpenID issuer (endpoints are discovered and cached for a day)…
NIKNIQ_ISSUER=
# …or the three endpoints directly (these win over discovery).
NIKNIQ_AUTHORIZATION_URL=
NIKNIQ_TOKEN_URL=
NIKNIQ_USER_URL=
NIKNIQ_SCOPES="openid profile email"
NIKNIQ_USER_ID_PATH=sub
NIKNIQ_EMAIL_PATH=email
NIKNIQ_NAME_PATH=name
NIKNIQ_EMAIL_VERIFIED_PATH=email_verified
```

The Nikniq authorization endpoint must support OAuth 2.0 authorization-code flow and PKCE. The token endpoint accepts standard authorization-code form fields and returns JSON; the user endpoint accepts a bearer token. Only configure trusted HTTPS endpoints.

## Profile and admin

- `/profile`: service record (campaigns, wins, losses, win rate, favourite map), name and email (a new email must be verified again), password, connected sign-ins, and account deletion.
- `/admin` (admins only): overview counts, searchable user list, per-user record and actions (verify email, grant/revoke admin, suspend, delete), and a filterable campaign list with delete. Suspended users are signed out on their next request. Admins can't suspend, demote or delete themselves.
- Grant the first admin from the server: `php artisan user:admin you@example.com` (add `--revoke` to remove).

## The game

Single-player campaigns against 1–4 AI commanders. Choose a map when starting:

- **World** — 36 territories on six continents, sea routes (dashed) and a Pacific crossing.
- **Shattered Realms** — 24 territories in five fictional realms.
- **Frontier** — 18 territories in four lands, for short games.

Maps are data files in `app/Game/Maps/{id}.php` (regions, territories with x/y, borders, optional land outlines and starting armies); add a file to add a map. Maps without outlines get an island drawn around each region.

- **Reinforce:** one army per 3 territories (min 3) plus continent bonuses (North America 5, South America 2, Europe 5, Africa 3, Asia 7, Oceania 2). Trade sets of 3 cards (three of a kind, one of each, or any with a wild) for 4, 6, 8, 10, 12, 15, then +5 armies. Holding 5+ cards forces a trade.
- **Attack:** up to 3 attacking dice vs up to 2 defending; highest dice compared, defender wins ties. Blitz repeats until conquest or exhaustion. Conquering earns one card per turn; eliminating a player takes their cards.
- **Fortify:** one move between territories connected through your own lands, which ends the turn.

All rules run server-side in `app/Game/Engine.php` (state stored as JSON on the `games` table); the AI lives in `app/Game/Ai.php` and maps are loaded by `app/Game/Map.php`.

## Rule variants

Optional for solo and multiplayer campaigns, chosen in the lobby:

- **★ Capitals:** each player's strongest starting territory becomes their capital. Holding every capital at once wins immediately, even with rivals still alive. Capitals are fortified (+1 on the defender's best die), and losing yours doesn't knock you out. The AI values capitals highly.
- **Neutral armies** (2-player games only): a grey third side deals in with 2 armies per territory. It never attacks, reinforces or takes a turn, but it blocks the way. You win by knocking out your one real rival.
- **Secret missions:** each real player gets a hidden goal: hold two regions (35–55% of the map), hold 60% of all territories, or (3+ players) eliminate a named rival. If that rival falls to someone else, the goal becomes the 60% one. Completing it wins at once. Your mission and progress show on the board, and everyone's is revealed at the end.
- **Fog of war:** you only see army counts on your territories and their neighbours. Hidden counts are stripped on the server, so they never reach the browser. The fog lifts when the game ends or you're eliminated.

## AI difficulty

`php artisan game:tournament` plays AI-only games and reports how often a reference player (a Normal AI standing in for the human) beats each level. Run it after changing `app/Game/Ai.php`; a unit test also guards the ordering. Current calibration, 3 players (2 AI opponents, the lobby default):

| Opponents | Player wins |
|---|---|
| Easy | ~72% |
| Normal | ~33% (fair share) |
| Hard | ~22% |

Hard's edge comes from focusing on the human and only fighting other AIs at good odds. Pure aggression made AIs maul each other and the game *easier* — the tournament caught that.

## Multiplayer

- **Table talk:** seated players can chat in the game (300 characters per message, 20 messages a minute). Chat polls on its own, and the page won't auto-reload while you're typing.

- **Turn emails:** the player whose turn it is gets an email in slow games (no time limit, or 30 minutes or more), at most once every 10 minutes per game. It's sent after the response, so no queue worker is needed. Players can switch it off on their profile.

From the lobby, **Play with friends** creates a waiting room with an invite link and code (2–5 human seats, optionally plus AI). Friends join with an account or as guests; the host starts once at least two players are in. Only the player whose turn it is can move; AI seats play automatically between human turns.

Open boards poll `GET /games/{id}/version` every few seconds and reload when another player moves, so no websocket server is needed. If someone disappears, the host can hand their seat to the AI; a player who leaves mid-game is replaced by the AI too.

## Operations

- `./cx.sh` — local menu: tests, lint, deploy over SSH, what's-live, migrations, caches, health, logs, artisan, maintenance mode. Configure with `CX_REMOTE` (SSH alias, default `nq-risk`), `CX_REMOTE_APP` (default `www/nq-risk`) and `CX_APP_URL`, or a git-ignored `vars.sh`.
- `./deploy.sh` — run on the server: `git pull --ff-only`, `composer install` when the lockfile changes, migrate, `optimize`, verify. Pass a seeder class to also run it.

## Validation

```bash
php artisan test
```
