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

<!-- gitnexus:start -->
# GitNexus — Code Intelligence

This project is indexed by GitNexus as **libertarian** (905 symbols, 1590 relationships, 73 execution flows).

> Index stale? Run `node .gitnexus/run.cjs analyze --index-only` from the project root — it auto-selects an available runner. No `.gitnexus/run.cjs` yet? Bootstrap with `npx`, `bunx`, or `pnpm dlx` — e.g. `bunx gitnexus@latest analyze` (npm 11 npx crash; #1939).

## Always Do

- **MUST run impact analysis before editing.** Use `impact({target: "symbolName", direction: "upstream"})` (MCP) or `node .gitnexus/run.cjs impact "symbolName" --direction upstream --repo .` (CLI fallback); report callers, processes, and risk. Never substitute grep for graph analysis.
- **MUST analyze graph changes before committing.** Use `detect_changes({scope: "all"})` (MCP) or `node .gitnexus/run.cjs detect-changes --scope all --repo .` (CLI fallback). `partial: true` or `truncated: true` is not a clean check — a zero means unseen, not unaffected; re-run it. For regression review: `detect_changes({scope: "compare", base_ref: "master"})` or `node .gitnexus/run.cjs detect-changes --scope compare --base-ref "master" --repo .`.
- **MUST warn the user** if impact analysis returns HIGH or CRITICAL risk before proceeding with edits.
- **MUST treat `risk: UNKNOWN` as unresolved, not as low.** An empty caller set is not evidence the symbol is unused — it can also mean the callers are not resolvable by the index (plain-object property access, dynamic dispatch, cross-language calls). `impact` pairs `UNKNOWN` with a `riskNote` saying so. Confirm with a text search before treating the symbol as safe to change or delete; do not proceed on the strength of a zero.
- When exploring unfamiliar code, use `query({search_query: "concept"})` to find execution flows instead of grepping. It returns process-grouped results ranked by relevance.
- When you need full context on a specific symbol — callers, callees, which execution flows it participates in — use `context({name: "symbolName"})`.
- For security review, `explain({target: "fileOrSymbol"})` lists taint findings (source→sink flows; needs `analyze --pdg`).

## Never Do

- NEVER edit a function, class, or method before MCP/CLI impact analysis.
- NEVER ignore HIGH or CRITICAL risk warnings from impact analysis, and never read `UNKNOWN` as an all-clear — it means the walk could not answer, which is the one verdict that requires confirming by other means.
- NEVER rename symbols with find-and-replace — use `rename` which understands the call graph.
- NEVER commit before MCP/CLI graph change analysis.

## Resources

| Resource | Use for |
| --- | --- |
| `gitnexus://repo/libertarian/context` | Codebase overview, check index freshness |
| `gitnexus://repo/libertarian/clusters` | All functional areas |
| `gitnexus://repo/libertarian/processes` | All execution flows |
| `gitnexus://repo/libertarian/process/{name}` | Step-by-step execution trace |

## CLI

| Task | Read this skill file |
| --- | --- |
| Understand architecture / "How does X work?" | `.claude/skills/gitnexus-exploring/SKILL.md` |
| Blast radius / "What breaks if I change X?" | `.claude/skills/gitnexus-impact-analysis/SKILL.md` |
| Trace bugs / "Why is X failing?" | `.claude/skills/gitnexus-debugging/SKILL.md` |
| Rename / extract / split / refactor | `.claude/skills/gitnexus-refactoring/SKILL.md` |
| Tools, resources, schema reference | `.claude/skills/gitnexus-guide/SKILL.md` |
| Index, status, clean, wiki CLI commands | `.claude/skills/gitnexus-cli/SKILL.md` |

<!-- gitnexus:end -->
