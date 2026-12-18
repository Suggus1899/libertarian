# Guía Editorial — Libertarian Forum (WordPress Headless)

## Acceso al panel

El contenido editorial se administra desde **WordPress**. El [plan de administración completa](plan-wordpress-headless.md) detalla las funciones que aún dependen de archivos locales o campos JSON.

- **Desarrollo local (LocalWP):** `http://libertarian-cms.local/wp-admin/`
- **Producción (cuando se despliegue en VPS):** `https://cms.<tudominio>/wp-admin/`

---

## Publicar un ensayo o artículo de opinión

1. En WordPress, ve a **Entradas → Añadir entrada**.
2. Completa:
   - **Título** y **slug** (enlace permanente).
   - **Contenido** con Gutenberg (párrafos, encabezados H2/H3 para la tabla de contenidos, listas, citas, imágenes o el bloque **Callout** en variantes `quote`, `info` y `warning`).
   - **Extracto:** resumen visible en las tarjetas del listado.
   - **Categorías:** p. ej. *Filosofía*, *Economía*, *Política*.
   - **Tipo (Ensayo/Opinión):** marca `Ensayo` o `Artículo de opinión` para los filtros `?type=ensayo` / `?type=opinion`.
   - **Imagen destacada:** opcional; si no se define, se genera una tarjeta Open Graph dinámica.
   - **Autor visible (opcional):** en la caja *Autor visible / Vistas acumuladas* (si publica un invitado sin cuenta en WP).
   - **Idioma (Polylang):** selecciona Español o English.
   - **Yoast SEO:** título y meta descripción personalizados.
3. **Vista Previa antes de publicar:** guarda como **Borrador** y pulsa **Vista previa → Previsualizar en una nueva pestaña** (usa Draft Mode en Next.js vía `/api/preview`).
4. Al hacer clic en **Publicar**:
   - El plugin `lf-headless` envía el webhook a `/api/revalidate` para actualizar Next.js al instante.
   - Si falta la traducción al otro idioma en Polylang y está activa la auto-traducción en **Ajustes → LF Headless**, se crea y vincula automáticamente la versión ES ↔ EN.

---

## Editar páginas institucionales y colecciones

- **Páginas institucionales** (**Páginas** en WP Admin): `home`/`inicio`, `nosotros`/`about`, `servicios`/`services`, `ensayos`/`essays`, `contacto`/`contact`, `equipo`/`team`, `recursos`/`resources`, `suscribirse`/`subscribe`, `donar`/`donate`, `privacidad`/`privacy`, `terminos`/`terms`.
  - Privacidad y Términos usan directamente el cuerpo de Gutenberg; los textos estructurados de cada sección se editan en la caja `lf_page_data`.
- **Servicios** (`lf_service`), **Equipo** (`lf_team` con foto destacada y cargo) y **Recursos** (`lf_resource` con formato, tamaño y URL del PDF en Media Library): cada tipo tiene su menú propio en la barra lateral de WP Admin.

---

## Ver formularios y métricas

- **Vistas de artículos:** columna **Vistas** en el listado de **Entradas** (`_lf_views`).
- **Mensajes de Contacto:** menú lateral **Mensajes de Contacto** (`lf_contact`).
- **Suscriptores:** menú lateral **Suscriptores** (`lf_subscriber`).
