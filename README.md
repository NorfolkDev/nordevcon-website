# nor(DEV):con website

The Norfolk Developers Conference site: Laravel 13, Blade + Alpine, Tailwind 4, with a small
Filament panel at `/admin` for managing sponsors. Data lives in SQLite.

- **Schedule & speakers** come from Sessionize (`config/variables.php` → `sessionize_id`), cached with
  `Cache::flexible`: fresh for 15 minutes, then served stale and refreshed in the background for up to
  a week. If Sessionize is down, visitors keep getting the last good copy. Locally the cache is bypassed.
- **Sponsors** are managed in the admin panel; logos are stored on the `public` disk.
- **Sponsor enquiries** go to HubSpot, protected by Cloudflare Turnstile.
- **Per-year content** (dates, ticket tiers, the offer modal, timelines) lives in `config/variables.php`,
  `config/tickets.php`, `config/offer.php` and the views.

## Local development

Either way, `.env` needs `DB_CONNECTION=sqlite` (plus the keys below).

**Docker** (no local PHP/Node needed). `compose.override.yml` bind-mounts the working tree and runs Vite
in its own container. It serves on port 80 (and Vite on 5173), like Sail; override them with `APP_PORT` /
`VITE_PORT` if another project is using them.

```bash
docker compose run --rm app composer install   # vendor/ lives in the bind-mounted tree
docker compose up -d
docker compose exec app php artisan make:filament-user
```

The site is at http://localhost (set `APP_URL=http://localhost`). The database is `storage/app/database.sqlite`.
To try the production image itself, run `docker compose -f compose.yml up --build`.

**Native** (PHP 8.3+, Node 24):

```bash
composer install && npm install
php artisan key:generate
php artisan migrate && php artisan storage:link
php artisan make:filament-user
composer run dev
```

Extra `.env` keys on top of Laravel's defaults:

```dotenv
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=

# Only needed once, for `php artisan sponsors:import-airtable`
AIRTABLE_ID=
AIRTABLE_API_KEY=
```

Tests: `php artisan test` (Sessionize is faked from `tests/Fixtures`).

## Deploying (Dokploy)

The `Dockerfile` builds a single `serversideup/php` FrankenPHP image listening on port **8080**
(plain HTTP; Traefik terminates TLS). Health check: `/up`.

1. **Persistent storage**: mount a volume at `/var/www/html/storage/app`. It holds both the SQLite
   database (`storage/app/database.sqlite`) and uploaded sponsor logos (`storage/app/public`).
   Use a *named volume* rather than a bind mount, so Docker seeds it with `www-data` ownership.
2. **Environment**: at least `APP_KEY`, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`,
   `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`. `DB_CONNECTION`/`DB_DATABASE` are preset in the image.
3. On boot the container creates the database file if missing, runs migrations, links storage and
   caches config and routes.
4. First deploy only:

   ```bash
   php artisan make:filament-user
   php artisan sponsors:import-airtable   # one-off: copies sponsors + logos from Airtable/S3
   ```

## Archiving a year

Past years are archived as static copies by the separate archiver. After each conference: run it, then
update the config files above (and clear out sponsors in `/admin`) for the next year.
