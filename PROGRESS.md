# Progress Log

Spec: [PLAN.md](PLAN.md) (text of the original blueprint .docx in `docs/`).

## 2026-11-22 · Phase 0 (branch `phase-0/discovery`)

Decisions: launch campus KNUST. MVP is API + Expo mobile + Nuxt public club/event pages. Filament for staff admin, organiser tools in Nuxt.

Done:

- pnpm monorepo: `apps/api` (Laravel 12, Sanctum, Filament 4, Pest, predis), `apps/web` (Nuxt 4), `apps/mobile` (Expo SDK 58), `packages/api-client` (openapi-typescript + openapi-fetch).
- Versioned API at `/api/v1`, `GET /meta` serves the brand name from `APP_NAME` so no client hardcodes it. Pest test passing.
- Nuxt `useApi` / `useAppMeta` composables. Expo `app.config.ts` reads name, slug and bundle IDs from env.
- `docker-compose.yml` for Postgres 17, Redis 7, Mailpit.
- Docs: ARCHITECTURE, ERD, PERMISSIONS, NAVIGATION, BACKLOG, DESIGN, `docs/api/openapi.yaml`.
- Verified: `./vendor/bin/pest` and `pnpm -r typecheck` pass.

Known gaps:

- Docker and local Postgres/Redis were not running, so migrations have not run against Postgres yet. Tests use in-memory SQLite.
- Node 24.7 is below Nuxt's supported 24.11. Upgrade Node.
- Filament panel is installed but `User` does not implement `FilamentUser` yet (backlog 1.8).
- KNUST student email domain unconfirmed.

## Next

Phase 1 on branch `phase-1/foundation`, starting with backlog 1.1 (campus model + KNUST seed) and 1.2 (auth).
