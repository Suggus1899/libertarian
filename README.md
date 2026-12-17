# Libertarian Forum — Headless WordPress + Next.js

Frontend en **Next.js 16 (App Router)** bilingüe (`es` / `en` con `next-intl`) conectado a **WordPress Headless** mediante **WPGraphQL**, **Polylang**, **WP REST API** y el plugin propio [`wordpress/lf-headless`](./wordpress/lf-headless).

## Desarrollo local

1. Copia `.env.local.example` a `.env.local` y completa tus credenciales.
2. En **LocalWP**, inicia el sitio `libertarian-cms` (`http://libertarian-cms.local`) y vincula el plugin con:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts/link-localwp.ps1
   ```
3. Ejecuta el servidor de Next.js:
   ```bash
   pnpm dev
   ```

## Comandos principales

- `pnpm dev`: servidor de desarrollo en `http://localhost:3000`.
- `pnpm build` / `pnpm start`: compilación y ejecución en producción.
- `pnpm lint`: verificación con ESLint.
- `pnpm migrate:wp`: migración idempotente inicial desde `messages/*.json` hacia WordPress.
