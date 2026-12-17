# Guía de Pendientes y Despliegue a Producción — Libertarian Forum (Headless WordPress)

> [!NOTE]
> **Estado actual del proyecto (Commit `0f4a9f5` en `master`):** Las **Fases 0 a 4 en local ya están completadas y verificadas** (`pnpm lint`, `pnpm build`, pruebas E2E contra LocalWP, Draft Mode, revalidación, auto-traducción, contador de vistas, formularios y Lighthouse `Accessibility 96 / Best Practices 100 / SEO 100 / Agentic Browsing 100`).  
> Lo único pendiente pertenece a la **carga de activos reales finales** y a la **etapa final de despliegue en el VPS**.

---

## Parte 1 — Guía para Humano (Editor / Operador / DevOps)

Esta guía está pensada para ti o tu equipo: primero qué completar en el contenido de WordPress y luego cómo poner todo en marcha en el nuevo VPS paso a paso.

### 1.1 Contenido y activos reales pendientes en WordPress

Estos elementos no se pudieron inventar porque requieren material real de la organización:

1. **Fotos reales del equipo (`Equipo` / `lf_team`):**
   - Entra a **WP Admin → Equipo**.
   - Abre cada uno de los 4 perfiles migrados (*Dr. Alejandro Ríos, Mariana Gómez, Julián Vargas, Lucía Fernández*) o añade los integrantes reales.
   - Sube su fotografía en **Imagen destacada** y actualiza nombre, cargo (`Rol / Cargo`) y biografía en **ES** y **EN**.
2. **PDFs reales en Recursos (`Recursos` / `lf_resource`):**
   - Entra a **WP Admin → Recursos**.
   - Sube cada archivo PDF a **Medios → Añadir nuevo**, copia la URL del archivo y pégala en el campo **`URL del archivo`** del recurso correspondiente (junto con formato y tamaño real).
3. **Artículos iniciales o de opinión:**
   - Si deseas agregar columnas de opinión antes de lanzar, ve a **Entradas → Añadir entrada** y marca **`Artículo de opinión`** en la taxonomía **Tipo (Ensayo/Opinión)**.
4. **Opcional — Contraste WCAG:**
   - En la auditoría Lighthouse (`96/100` en Accesibilidad), el único punto pendiente fue `color-contrast` en el dorado/gris del diseño original. Si en el futuro quieres `100/100`, bastará oscurecer ligeramente los tonos de texto secundario en `app/globals.css`.

---

### 1.2 Etapa Final — Despliegue en el Nuevo VPS (Paso a Paso)

#### Paso 1: Contratar VPS y configurar DNS
1. Crea un servidor Linux (recomendado **Ubuntu 24.04 LTS**, mínimo **2 vCPU / 4 GB RAM**, puertos abiertos `22`, `80` y `443`).
2. En tu proveedor DNS crea dos registros `A` apuntando a la IP del VPS:
   - `tudominio.com` (y `www.tudominio.com`) → Frontend Next.js.
   - `cms.tudominio.com` → Backend WordPress Headless.

#### Paso 2: Instalar dependencias base en el VPS
Instala en el servidor:
- **Nginx** + **Certbot** (HTTPS con Let's Encrypt).
- **Node.js 20+**, **`pnpm`** (`npm install -g pnpm`) y **PM2** (`npm install -g pm2`).
- **WordPress stack:** **MariaDB** + **PHP 8.2/8.3 (`php-fpm`, `php-mysql`, `php-curl`, `php-xml`, `php-mbstring`, `php-zip`, `php-gd`)** o bien WordPress + MariaDB en **Docker Compose**.

#### Paso 3: Clonar y compilar el frontend Next.js
1. Clona el repositorio en `/var/www/libertarian`:
   ```bash
   git clone https://github.com/Suggus1899/libertarian.git /var/www/libertarian
   cd /var/www/libertarian
   pnpm install
   ```
2. Crea `/var/www/libertarian/.env.local` tomando como base `.env.local.example`, **generando secretos nuevos de producción** (`openssl rand -hex 24`):
   - `NEXT_PUBLIC_SITE_URL=https://tudominio.com`
   - `WP_GRAPHQL_URL=https://cms.tudominio.com/graphql`
   - `WP_REST_URL=https://cms.tudominio.com/wp-json`
   - `WP_MEDIA_HOSTNAME=cms.tudominio.com`
   - `WP_API_SECRET`, `WP_REVALIDATE_SECRET`, `WP_PREVIEW_SECRET` (secretos nuevos)
   - `WP_ADMIN_USER` y `WP_APP_PASSWORD` (Application Password generado en el WP del VPS)
   - `RESEND_API_KEY`, `CONTACT_FROM_EMAIL`, `CONTACT_TO_EMAIL`
   - `BREVO_API_KEY`, `BREVO_LIST_ID`
   - `UPSTASH_REDIS_REST_URL`, `UPSTASH_REDIS_REST_TOKEN`
3. Compila y levanta con PM2:
   ```bash
   pnpm build
   pm2 start pnpm --name libertarian -- start
   pm2 save
   pm2 startup
   ```

#### Paso 4: Instalar y migrar WordPress (`https://cms.tudominio.com`)
1. Instala WordPress limpio para el dominio `cms.tudominio.com`.
2. Instala y activa los plugins requeridos:
   - **WPGraphQL**
   - **Polylang** (idiomas `es` por defecto y `en`) + **WPGraphQL for Polylang**
   - **Yoast SEO** + **Add WPGraphQL SEO**
   - **LF Headless CMS** (copia o enlaza `/var/www/libertarian/wordpress/lf-headless` en `wp-content/plugins/lf-headless`).
3. Migra los datos desde **LocalWP** al VPS:
   - En LocalWP: exporta la base de datos (`Site Shell` → `wp db export dump.sql`) y comprime `app/public/wp-content/uploads`.
   - En el VPS: importa `dump.sql`, descomprime `uploads` con permisos de `www-data`, y actualiza todas las URLs locales:
     ```bash
     wp search-replace "http://libertarian-cms.local" "https://cms.tudominio.com" --all-tables
     wp rewrite structure '/%postname%/'
     wp rewrite flush
     ```
4. En `wp-config.php` del VPS añade:
   ```php
   define( 'WP_ENVIRONMENT_TYPE', 'production' );
   ```
   *(Esto reactiva los indexables completos de Yoast SEO en consultas WPGraphQL).*
5. En **WP Admin → Ajustes → LF Headless**:
   - `Frontend URL (Next.js)`: `https://tudominio.com`
   - Pega `API Secret`, `Revalidate Secret` y `Preview Secret` idénticos a `.env.local`.
   - Opcional: añade una `MyMemory API Key` si publicarás mucho volumen diario.
6. En **WP Admin → Usuarios → Perfil**, crea una nueva **Application Password** y guárdala en `WP_APP_PASSWORD` del `.env.local` de Next.js.

#### Paso 5: Configurar Nginx + SSL y Backups
1. Configura dos Virtual Hosts en Nginx:
   - `tudominio.com` → proxy reverso a `http://127.0.0.1:3000`.
   - `cms.tudominio.com` → directorio WordPress con PHP-FPM (`fastcgi_pass`).
2. Activa SSL con Certbot para ambos dominios:
   ```bash
   certbot --nginx -d tudominio.com -d www.tudominio.com -d cms.tudominio.com
   ```
3. Programa un cron diario para respaldar la base de datos MariaDB y `wp-content/uploads`.
4. Si usarás despliegue automático por webhook en GitHub (`POST /api/deploy`), confirma que `scripts/deploy.sh` apunte a `/var/www/libertarian` y tenga el secreto configurado en el nuevo VPS (o desactiva el webhook viejo en GitHub si apuntaba a otro servidor).

#### Paso 6: Checklist de verificación final en producción
- [ ] `https://cms.tudominio.com/wp-json/lf/v1/health` devuelve `ok: true`, `wpgraphql: true`, `polylang: true`.
- [ ] `https://tudominio.com/es` y `/en` cargan con SSL válido y sin errores en consola.
- [ ] Al visitar un ensayo y recargar, sube la columna **Vistas** en WP Admin.
- [ ] Enviar `/es/contacto` y `/es/suscribirse` guarda en WP (`Mensajes de Contacto` / `Suscriptores`) y entrega correo por Resend/Brevo.
- [ ] Guardar un borrador y pulsar **Vista previa** abre `/api/preview` en `https://tudominio.com`.
- [ ] Publicar una entrada dispara auto-traducción y revalidación instantánea (`/api/revalidate`).

---

## Parte 2 — Guía y Playbook Técnico para un LLM

Esta sección está redactada para que puedas entregársela directamente a cualquier agente/LLM cuando vayas a desplegar en el VPS o continuar trabajando sobre el repositorio.

### 2.1 Resumen de arquitectura ya implementada (Estado del Repo)

- **Repositorio:** `https://github.com/Suggus1899/libertarian.git` (rama `master`, commit base `0f4a9f5`).
- **Frontend:** Next.js 16 (App Router, Turbopack), React 19, TypeScript 5, Tailwind CSS 4, `next-intl` (`es` / `en`), `pnpm`.
- **CMS Headless:** WordPress + plugin propio `wordpress/lf-headless/`.
- **Módulos eliminados (NO reintroducir):** `/admin`, `@tiptap/*`, `drizzle-orm`, `drizzle-kit`, `postgres`, `bcryptjs`, `jose`, `lib/db`, `lib/auth.ts`, `lib/uploads.ts`, `lib/translate.ts`.

#### Archivos clave de integración
| Ruta | Responsabilidad |
|---|---|
| `lib/wordpress.ts` | Cliente `wpQuery` (WPGraphQL con cache tags + Draft Mode) y `wpMutateRest` (`X-LF-Secret`: `incrementEssayViews`, `saveContactToWp`, `saveSubscriberToWp`). |
| `lib/essays.ts` | `getEssays(locale)` y `getEssayBySlug(locale, slug, { preview })` consumiendo WPGraphQL (`post`, `articleTypes`, `customAuthor`, `views`, `translations`, `seo` solo en nodo único) con fallback a `messages/*.json`. |
| `lib/wp-pages.ts` | `getWpPageData`, `getWpServices`, `getWpTeam`, `getWpResources` con deep-merge sobre `messages/*.json`. |
| `lib/rich-text.tsx` | `renderRichInline` para tags ligeros (`<br/>`, `</br>`, `<em>`, `<strong>`) en contenido estructurado de WP sin `dangerouslySetInnerHTML`. |
| `app/api/revalidate/route.ts` | Webhook `POST` validado por `X-LF-Revalidate-Token` (`WP_REVALIDATE_SECRET`) usando `revalidateTag(tag, { expire: 0 })` y `revalidatePath`. |
| `app/api/preview/route.ts` | Habilita `draftMode()` validando `WP_PREVIEW_SECRET` y redirige a `/{locale}/{ensayos|essays}/{slug|id}`. |
| `app/api/exit-preview/route.ts` | Desactiva `draftMode()`. |
| `wordpress/lf-headless/` | Plugin WP: taxonomía `article_type`, CPTs (`lf_service`, `lf_team`, `lf_resource`, `lf_contact`, `lf_subscriber`), campos WPGraphQL, bloque Gutenberg `lf/callout`, REST `/lf/v1/*`, auto-traductor Polylang (MyMemory), webhook `transition_post_status` y filtro `preview_post_link`. |

### 2.2 Invariantes y restricciones críticas para el LLM

1. **No romper `pnpm-workspace.yaml`:** ya tiene `allowBuilds` resuelto (`sharp: false`, `@parcel/watcher: true`, `@swc/core: true`, `unrs-resolver: true`). Si en producción activas optimización nativa de imágenes quitando `unoptimized: true`, deberás aprobar `sharp: true` en `pnpm-workspace.yaml` y reinstalar.
2. **Next.js 16 `revalidateTag`:** siempre recibe 2 argumentos: `revalidateTag(tag, { expire: 0 })`. No usar la firma antigua de 1 argumento.
3. **Yoast SEO (`add-wpgraphql-seo`):** asegúrate de definir `WP_ENVIRONMENT_TYPE=production` en `wp-config.php` del VPS; fuera de producción, Yoast desactiva indexables en listas GraphQL. En el código actual `seo { title metaDesc }` solo se pide en queries de nodo único (`POST_BY_SLUG_QUERY`, `POST_BY_DATABASE_ID_QUERY`).
4. **Polylang en WPGraphQL:** usa `LanguageCodeFilterEnum` (`ES` | `EN`) y `wp-graphql-polylang`. Las opciones REST/GraphQL de `lf-headless` requieren enlaces permanentes `/%postname%/`.
5. **Seguridad:** nunca exponer `WP_API_SECRET`, `WP_REVALIDATE_SECRET`, `WP_PREVIEW_SECRET` ni `WP_APP_PASSWORD` como `NEXT_PUBLIC_*`, ni commitear `.env.local`.

### 2.3 Prompt listo para copiar y pegar al LLM en el VPS

```text
Actúa como ingeniero Full Stack & DevOps senior. Vas a desplegar en producción en este VPS el proyecto Libertarian Forum (ya migrado a WordPress Headless en el repo https://github.com/Suggus1899/libertarian.git, rama master, commit >= 0f4a9f5).

Contexto del repositorio (NO reinventar arquitectura ni reintroducir Postgres/Drizzle/Tiptap):
- Frontend: Next.js 16 App Router + next-intl (es/en) + pnpm.
- Backend CMS: WordPress + plugin propio en `wordpress/lf-headless/` + plugins WP requeridos: wp-graphql, polylang, wp-graphql-polylang, wordpress-seo, add-wpgraphql-seo.
- Variables requeridas por Next.js: revisar `.env.local.example`.
- Opciones WP requeridas: `lf_headless_frontend_url`, `lf_headless_secret`, `lf_headless_revalidate_secret`, `lf_headless_preview_secret`, `lf_headless_auto_translate`.
- `scripts/deploy.sh` asume `/var/www/libertarian`, `pnpm build` y `pm2 restart libertarian`.

Tu objetivo paso a paso:
1. Auditar el estado actual del VPS (SO, puertos 80/443, Nginx, Certbot, Node/pnpm/PM2, PHP/MariaDB o Docker). Pregúntame únicamente el dominio real (`tudominio.com`) y si voy a importar dump de LocalWP o iniciar limpio.
2. Configurar Nginx + SSL para `tudominio.com` (proxy -> 127.0.0.1:3000) y `cms.tudominio.com` (WordPress).
3. Instalar/configurar WordPress con `WP_ENVIRONMENT_TYPE=production`, permalinks `/%postname%/`, plugins requeridos, enlazar `wordpress/lf-headless` y (si existe dump) importar DB + `uploads` ejecutando `wp search-replace`.
4. Generar secretos nuevos en `.env.local`, emparejarlos en WP (`wp option update lf_headless_*`), generar Application Password para `WP_APP_PASSWORD`, ejecutar `pnpm build` y levantar PM2.
5. Verificar en vivo: `/wp-json/lf/v1/health`, `/graphql`, rutas `/es` y `/en`, incremento de `_lf_views`, guardado de `/es/contacto` y `/es/suscribirse`, Draft Mode `/api/preview` y webhook `/api/revalidate`, además de backups automáticos.
```
