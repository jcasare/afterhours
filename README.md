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
pnpm services                        # Postgres, Redis, Mailpit (http://localhost:8025)
pnpm install                         # also builds design tokens

cd apps/api
cp .env.example .env && php artisan key:generate
php artisan migrate --seed           # schema + KNUST campus
php artisan staff:create             # first admin account
cd ../..

cp apps/web/.env.example apps/web/.env
cp apps/mobile/.env.example apps/mobile/.env
```

## Develop

Two terminals:

```bash
pnpm dev          # API + queue + logs, web (http://localhost:3000), token and API-type watchers
pnpm dev:mobile   # Expo, kept separate so its keyboard shortcuts (a, i, r) work
```

Everything reloads on save:

| You edit | What updates |
| --- | --- |
| PHP in `apps/api` | Next request runs the new code. `.env` changes restart the server. The queue worker reloads per job |
| `apps/web` | Nuxt hot module replacement |
| `apps/mobile` | Expo Fast Refresh |
| `packages/design-tokens/tokens/*.json` | Tokens rebuild, then web and mobile restyle live |
| `docs/api/openapi.yaml` | API client types regenerate, and TypeScript in both apps sees them |

In local development, sign-in codes are filled in automatically (`AUTH_EXPOSE_CODES`). They are also in Mailpit (email) and the `logs` output (SMS).

## Workflow

- Change an endpoint: update `docs/api/openapi.yaml` in the same branch, then `pnpm api:types`.
- Tests: `cd apps/api && ./vendor/bin/pest`, `pnpm typecheck` at the root.
- One branch per phase or feature, merged to `main` after review. Progress is tracked in `PROGRESS.md`.
