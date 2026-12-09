# Deployment guide

CargoTrace is a PHP/Laravel + MySQL app, so it needs a host that runs PHP and a database. **Netlify cannot run it** (static sites only).
This repo ships a `Dockerfile` that works on Railway, Render, Fly.io or any Docker host.

## 0. Repository and local setup

The public source repository is [AnandaElfira15/cargotrace-uas](https://github.com/AnandaElfira15/cargotrace-uas). Clone it with:

```bash
git clone https://github.com/AnandaElfira15/cargotrace-uas.git
cd cargotrace-uas
composer install
```

For changes in an existing clone, review `git status`, commit the intended files, and push to `main`. Do not run `git init` or replace the existing `origin` remote.
`.env` is git-ignored; never commit secrets. Generate an app key once and keep it for the host:
```bash
php artisan key:generate --show      # prints base64:...
```

## Option A - Railway (easiest, has MySQL)

1. railway.app → **New Project → Deploy from GitHub repo** → pick `cargotrace`. Railway detects the `Dockerfile` (`railway.json`).
2. In the same project: **+ New → Database → MySQL**.
3. Open the web service → **Variables** and add:

| Variable | Value |
|---|---|
| `APP_KEY` | the `base64:...` from `key:generate --show` |
| `APP_URL` | `https://<your-service>.up.railway.app` (set after step 4) |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
| `DB_DATABASE` | `${{MySQL.MYSQLDATABASE}}` |
| `DB_USERNAME` | `${{MySQL.MYSQLUSER}}` |
| `DB_PASSWORD` | `${{MySQL.MYSQLPASSWORD}}` |
| `SEED_DEMO` | `true` (loads demo data once) |
| `SHOW_DEMO_ACCOUNTS` | `true` (shows demo logins on the landing page; set `false` for real use) |

4. **Settings → Networking → Generate Domain** to get the public URL; put it in `APP_URL` and redeploy.
5. The container migrates the database on every start and seeds the demo data only when no shipments exist.

## Option B - Render + external MySQL

Render has no managed MySQL. Create a MySQL 8 database elsewhere (Aiven, TiDB Cloud, a Railway MySQL with public networking...), then
Render → **New → Blueprint** → select the repo (`render.yaml`) and fill the `sync: false` variables. Free instances sleep when idle (first request is slow).

## Option C - VPS (Ubuntu + Nginx/Apache)

See *Deployment* in the README: PHP 8.3, MySQL 8, document root `public/`, `composer install --no-dev`, `.env`, `php artisan migrate --force`, `php artisan config:cache route:cache view:cache`.

## Making it findable on Google

1. Open `https://<your-domain>/` - the public landing page has title, description, canonical, Open Graph tags, JSON-LD, `/sitemap.xml` and `/robots.txt`.
2. Add the site in **Google Search Console** (URL-prefix property), verify ownership (HTML tag or DNS), then use **URL inspection → Request indexing** and submit `https://<your-domain>/sitemap.xml`.
3. Indexing takes days to weeks and is not guaranteed. A custom domain, a link from your GitHub README / LinkedIn / portfolio, and the repo's *About → website* field all help.
4. The app itself is behind login, so only the landing, login and register pages can be indexed.

## Checklist for a public demo

- [ ] `APP_DEBUG=false`, `APP_ENV=production` (the Dockerfile sets both)
- [ ] `APP_KEY` set; `APP_URL` is the real https URL
- [ ] Change demo passwords or set `SHOW_DEMO_ACCOUNTS=false` once you stop showing demo logins
- [ ] README top section has the live URL and demo accounts (recruiters look there first)
