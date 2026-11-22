# AFTERHOURS

Campus social, clubs, events and lifestyle platform. Ghana first, launching at KNUST.

The product name is configured per app (`APP_NAME`), not hardcoded.

## Layout

| Path | What |
| --- | --- |
| `apps/api` | Laravel 12 API (`/api/v1`) and Filament admin (`/admin`) |
| `apps/web` | Nuxt 4: public club/event pages, organiser tools |
| `apps/mobile` | Expo app (Android first) |
| `packages/api-client` | Typed client generated from `docs/api/openapi.yaml` |
| `docs/` | Architecture, ERD, permissions, navigation, backlog, design |

## Requirements

PHP 8.2+, Composer, Node 24.11+, pnpm 10, Docker.

## Setup

```bash
docker compose up -d                 # Postgres, Redis, Mailpit (http://localhost:8025)
pnpm install

cd apps/api
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan db:seed                  # KNUST campus
php artisan staff:create             # first admin account
composer run dev                     # API, queue worker (sends codes) and logs

cd ../web && cp .env.example .env && pnpm dev          # http://localhost:3000
cd ../mobile && cp .env.example .env && pnpm start     # Expo
```

## Workflow

- Change an endpoint: update `docs/api/openapi.yaml` in the same branch, then `pnpm api:types`.
- Tests: `cd apps/api && ./vendor/bin/pest`, `pnpm typecheck` at the root.
- One branch per phase or feature, merged to `main` after review. Progress is tracked in `PROGRESS.md`.
