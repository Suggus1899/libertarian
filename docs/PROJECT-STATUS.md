# Libertarian Forum — Estado del Proyecto

**Repo:** https://github.com/Suggus1899/libertarian  
**Arquitectura actual:** Next.js 16 (Frontend Headless) + WordPress (CMS)

---

## Páginas públicas (13 rutas bilingües `es` / `en`)

| # | Página | URL ES | URL EN |
|---|---|---|---|
| 1 | Home | `/es` | `/en` |
| 2 | Nosotros | `/es/nosotros` | `/en/about` |
| 3 | Servicios | `/es/servicios` | `/en/services` |
| 4 | Ensayos | `/es/ensayos` | `/en/essays` |
| 5 | Detalle de ensayo | `/es/ensayos/[slug]` | `/en/essays/[slug]` |
| 6 | Contacto | `/es/contacto` | `/en/contact` |
| 7 | Equipo | `/es/equipo` | `/en/team` |
| 8 | Recursos | `/es/recursos` | `/en/resources` |
| 9 | Suscribirse | `/es/suscribirse` | `/en/subscribe` |
| 10 | Donar | `/es/donar` | `/en/donate` |
| 11 | Privacidad | `/es/privacidad` | `/en/privacy` |
| 12 | Términos | `/es/terminos` | `/en/terms` |
| 13 | 404 | `/es/not-found` | `/en/not-found` |

---

## Integración Headless WordPress inicial (fases históricas 0–4 locales)

Esta tabla recoge el estado informado al finalizar la migración inicial. El [plan de administración completa](plan-wordpress-headless.md) tiene su propia numeración y criterios de aceptación.

| Componente / Flujo | Estado | Detalle |
|---|---|---|
| Plugin `wordpress/lf-headless` | ✅ | CPTs (`lf_service`, `lf_team`, `lf_resource`, `lf_contact`, `lf_subscriber`), taxonomía `article_type`, meta `_lf_views` y `custom_author` |
| Bloque Gutenberg `lf/callout` | ✅ | Variantes `quote`, `info`, `warning` + `cite` compatibles con `app/globals.css` |
| WPGraphQL + Polylang + Yoast SEO | ✅ | Lectura bilingüe ES/EN (`lib/essays.ts`, `lib/wp-pages.ts`) vinculada con `translations` |
| Auto-traducción ES ↔ EN | ✅ | Traducción automática en WordPress al publicar + botón manual |
| Revalidación ISR + Draft Mode | ✅ | Webhook `/api/revalidate` + `/api/preview` y `/api/exit-preview` |
| Contador de vistas y formularios | ✅ | `_lf_views`, `lf_contact` y `lf_subscriber` persistidos vía `/wp-json/lf/v1/*` |
| Limpieza legacy | ✅ | Retirados `/admin`, Drizzle, Postgres, JWT/bcrypt y Tiptap del repositorio |
| Despliegue productivo en VPS | ⏳ | Pospuesto para la etapa final (`cms.<tudominio>` + Next.js en producción) |

---

## Stack técnico

| Capa | Tecnología |
|---|---|
| Frontend | Next.js 16 (App Router, Turbopack), React 19, TypeScript 5 |
| Estilos | Tailwind CSS 4 + `@tailwindcss/typography` |
| i18n | `next-intl` (`es`, `en`) |
| CMS Headless | WordPress + `lf-headless` + WPGraphQL + Polylang + Yoast SEO |
| Validación y rate limit | Zod + Upstash Redis |
| Correo / Newsletter | Resend / Brevo + respaldo en WordPress |
| Package manager | pnpm |
