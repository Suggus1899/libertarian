# Agent Instructions

## Stack

- **Framework**: Next.js 16 (App Router)
- **Language**: TypeScript 5
- **Styling**: Tailwind CSS 4
- **Internationalization**: next-intl (locales: `es`, `en`)
- **Package Manager**: pnpm
- **Icons**: lucide-react
- **Font**: Montserrat (Google Fonts) — used because Gotham in the wireframe is not freely redistributable
- **Validation**: Zod (contact & subscribe server actions)
- **Headless CMS**: WordPress (`wordpress/lf-headless` plugin) + WPGraphQL (`WP_GRAPHQL_URL`) + WP REST (`WP_REST_URL` with `X-LF-Secret`) + Polylang (`es` default, `en`) + Yoast SEO (`add-wpgraphql-seo`)
- **Editorial content**: Native WordPress `post` (`article_type` taxonomy: `ensayo` | `opinion`), `page` (`lf_page_key` + `lf_page_data`), and CPTs (`lf_service`, `lf_team`, `lf_resource`)
- **Forms & analytics in WP**: `POST /wp-json/lf/v1/views/{id}` (`_lf_views` counter), `POST /wp-json/lf/v1/contact` (`lf_contact`), `POST /wp-json/lf/v1/subscribe` (`lf_subscriber`)
- **ISR & Preview**: WordPress webhook triggers `POST /api/revalidate` (`X-LF-Revalidate-Token`); Draft Mode via `/api/preview` and `/api/exit-preview` (`WP_PREVIEW_SECRET`)
- **SEO**: `lib/seo.ts` (`buildAlternates` for hreflang), `app/sitemap.ts` (dynamic from WP essays), `app/robots.ts`, `app/[locale]/opengraph-image.tsx`, `app/icon.tsx`, `app/manifest.ts`
- **Table of contents**: `components/TableOfContents.tsx` extracts H2/H3 headings from essay HTML; `addHeadingIds()` injects anchor IDs on headings

## Commands

| Command        | Description                 |
|----------------|-----------------------------|
| `pnpm install` | Install dependencies        |
| `pnpm dev`     | Start development server    |
| `pnpm build`   | Production build            |
| `pnpm lint`    | Run ESLint (`eslint`)       |
| `pnpm start`   | Start production server     |
| `pnpm migrate:wp` | Run idempotent initial migration to WordPress (`scripts/migrate-to-wp.ts`) |

## Project Structure

- `app/[locale]/` — localized public routes using `next-intl`
- `app/api/revalidate/`, `app/api/preview/`, `app/api/exit-preview/` — ISR webhook & WordPress Draft Mode
- `components/` — React components (consume WP data via props with `messages/*.json` fallback)
- `i18n/` — Routing and request config
- `messages/` — Translation files (`es.json`, `en.json`) — UI chrome and offline fallback
- `lib/wordpress.ts` — WPGraphQL + authenticated WP REST client
- `lib/wp-pages.ts` — Loader for WP institutional pages and CPTs (`lf_service`, `lf_team`, `lf_resource`)
- `lib/essays.ts` — Loader for WP essays (`post` + `article_type`), falling back to `messages/*.json` when WP is not configured
- `wordpress/lf-headless/` — Custom WordPress plugin (taxonomies, CPTs, Callout block, REST API, auto-translator, webhook)
- `scripts/link-localwp.ps1` — Links `wordpress/lf-headless` into LocalWP `wp-content/plugins/` via directory junction

## Conventions

- App Router with `next-intl` dynamic `[locale]` segment.
- Server components by default; client components use `'use client'`.
- Use `useTranslations` for client components and `getTranslations` for async server components.
- Navigation uses `Link` and `useRouter` from `@/i18n/routing` for localized pathnames.
- Contact and subscribe forms (`app/[locale]/actions/contact.ts`, `subscribe.ts`) validate with Zod, enforce Upstash rate limiting, persist to WordPress, and optionally notify via Resend / Brevo.
- Images use `unoptimized: true` in `next.config.ts` to allow LocalWP HTTP media and avoid native sharp dependency issues.

## Notes

- The frontend is designed to match the original HTML wireframe: light theme, gold/black palette, uppercase display typography and clip-path hero background.
- **LocalWP**: WordPress runs locally at `http://libertarian-cms.local` (GraphQL at `/graphql`, REST at `/wp-json`).
- **Yoast SEO (`add-wpgraphql-seo`) outside production**: query `seo { title metaDesc }` ONLY on single-node queries (`post(id, idType: SLUG)`), never on `posts(...)` list queries.
- **Deploy:** Automático vía GitHub Webhook — cada `git push master` dispara `POST /api/deploy` → `/var/www/libertarian/scripts/deploy.sh` → pm2 restart (despliegue WP + VPS pendiente para la etapa final).
- **File-based metadata routes** (`icon`, `opengraph-image`, `twitter-image`) have no file extension, so the next-intl middleware matcher (`/((?!api|admin|_next|_vercel|.*\\..*).*)`) excludes them.
- `opengraph-image.tsx` lives in `app/[locale]/` (not `app/`) because any `openGraph` object in the `[locale]` layout's `generateMetadata` overrides the file-based convention from the parent.

## Repository analysis

- For architecture, symbols, dependencies, impact, dead code, or coverage, use Codebase Memory. Confirm the indexed root and checkout with `list_projects` and `index_status`, trace the relevant relationships, and check coverage for source paths that support material conclusions.
- For relationships between code and project documents, use Graphify as a complement. Check `graphify-out/graph.json` freshness and scope first, refresh it if needed, and corroborate important relationships with their source files.
- If an analysis tool is unavailable, report the limitation and continue with targeted source searches, Git, and relevant tests. Do not present unavailable graph coverage as verified.
