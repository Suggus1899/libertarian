# LF Headless CMS (WordPress Plugin)

Plugin a medida para Libertarian Forum en arquitectura Headless con Next.js 16.

## Qué registra
- Taxonomía `article_type` (`ensayo`, `opinion`) sobre `post` nativo + campos `custom_author` y `_lf_views` (columna ordenable + GraphQL).
- CPTs institucionales públicos (`lf_service`, `lf_team`, `lf_resource`) y meta estructurada en páginas (`lf_page_key`, `lf_page_data`).
- CPTs privados (`lf_contact`, `lf_subscriber`) visibles en WP Admin para almacenar envíos de formularios.
- Bloque Gutenberg `lf/callout` (`quote` | `info` | `warning` + cita).
- Endpoints REST `/wp-json/lf/v1/*`: `/health`, `/views/{id}`, `/contact`, `/subscribe`, `/polylang/link-posts`, `/polylang/link-terms`.
- Auto-traducción ES ↔ EN vía MyMemory + Polylang y webhook de revalidación hacia Next.js.

## Plugins recomendados en WordPress
1. `WPGraphQL`
2. `Polylang` (idiomas `es` por defecto y `en`) + `wp-graphql-polylang`
3. `Secure Custom Fields (SCF)` o `ACF` + `WPGraphQL for ACF`
4. `Yoast SEO` o `Rank Math` + su extensión WPGraphQL SEO
