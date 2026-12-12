# CampusEvent Frontend

Vue 3 single-page application for CampusEvent: public event discovery, student
account, registration and simulated payment, e-ticket display, check-in, and
role-aware dashboards/reports. The Laravel API lives in [`../backend`](../backend).

## Stack

- Vue 3 (`<script setup>` SFCs)
- Vite 8
- Vue Router
- Pinia
- Axios (cookie-based Sanctum session)
- `qrcode` for ticket rendering

## Requirements

- Node.js 24 (verified) and npm
- Vite 8 requires a modern Node.js release; Node 20.19+ or 22.12+ are the
  documented floor for Vite, but only Node 24 has been used in this repository.
- The backend running on `http://localhost:8001` (see
  [`../backend/README.md`](../backend/README.md))

## Local setup

```sh
cd frontend
npm install
npm run dev
```

The dev server runs on `http://localhost:5173`. `vite.config.js` proxies `/api`
and `/sanctum` to `http://localhost:8001`; keep that port in sync with
`php artisan serve --port=8001` in the backend.

Authentication uses Sanctum's cookie-based SPA flow. Axios is configured with
`withCredentials` and `withXSRFToken` in `src/services/api.js`; the app does not
store auth tokens in `localStorage`.

## Production build

```sh
npm run build
npm run preview   # local preview of dist/
```

The build output is `dist/`. Serve it from a static web server or CDN and point
the same origin (or the configured API origin) at the Laravel backend. The API
base path is `/api/v1`, so a reverse proxy should forward `/api` and `/sanctum`
to Laravel. See [`../docs/DEPLOYMENT.md`](../docs/DEPLOYMENT.md).

## Project structure

- `src/views/` — pages grouped by domain (auth, events, registrations, payments,
  tickets, check-in, organizations, reports)
- `src/components/navigation/` — one role-aware global navbar for Student, Staff,
  CIO, and Admin contexts
- `src/components/` — reusable UI and domain components
- `src/layouts/` — single global application layout
- `src/components/navigation/` — global role-aware navbar and mobile account menu
- `src/router/` — routes and role guards
- `src/stores/` — Pinia auth and app state
- `src/services/` — Axios API client
- `src/utils/` — formatting, categories, labels
- `src/style.css` — design tokens and global styles

## Testing and checks

The frontend uses Vitest with Vue Test Utils and jsdom. Tests live next to the
code as `*.test.js` under `src/`.

```sh
npm test          # single run
npm run test:watch
npm run build
```

Frontend tests cover formatting/category utilities, the auth store, router guards,
the global role-aware navbar, event detail, payment, ticket, check-in, organization,
and Staff workspace flows. API behaviour, authorization, reservation, payment,
ticket, and check-in flows are also covered by the backend PHPUnit suite. Full browser
end-to-end automation is not configured.

## Environment notes

- No frontend secrets belong in this package. Vite exposes only `VITE_*`
  variables to the browser, so never put credentials in them.
- The API base URL is relative (`/api/v1`) and relies on the dev proxy or the
  production reverse proxy.
- Theme and visual rules are documented in [`../antislop.md`](../antislop.md) and
  [`../docs/ui-ux-checkpoint.md`](../docs/ui-ux-checkpoint.md).
