# Contrato de datos de WordPress · Fase 1

Este contrato fija la identidad y los límites de lectura y escritura usados por la integración headless. El archivo técnico [`page-data-v1.json`](../wordpress/lf-headless/contracts/page-data-v1.json) es la fuente de verdad para versión, idiomas y secciones superiores de las páginas heredadas. Ese archivo es interno al plugin. El editor trabaja con los controles de WordPress previstos en las fases siguientes.

## Reglas comunes

- WordPress asigna un `databaseId` entero e inmutable a cada registro. El slug puede cambiar y es local a cada idioma.
- Los idiomas admitidos son `es` y `en`. Polylang enlaza registros equivalentes. La clave estable de página se comparte entre traducciones y debe ser única dentro de cada idioma.
- Los estados editoriales son los estados nativos de WordPress. La lectura pública utiliza contenido publicado. Borradores y privados requieren autenticación de vista previa.
- Las listas ordenables usan `menu_order` en tipos que admiten atributos de página. El resto conserva el orden editorial definido por la consulta y no debe inferirlo del ID.
- Un campo ausente no equivale siempre a una cadena vacía. Campos opcionales se representan como `null` en los modelos TypeScript. Un objeto JSON vacío se clasifica como contenido vacío.
- Las revisiones nativas se activan para `page`, `lf_service`, `lf_team` y `lf_resource`, incluidos sus metadatos registrados. Las opciones globales aún no tienen historial propio.

## Entidades editoriales

| Entidad | Identidad y traducción | Estado y orden | Campos y formatos |
|---|---|---|---|
| Entrada `post` | `databaseId`; traducción Polylang; `slug` por idioma | Estados nativos; orden por fecha o la selección de la consulta | Título requerido, contenido Gutenberg/HTML, extracto opcional, autor y fecha nativos, categoría, `article_type` (`ensayo` o `opinion`), `custom_author` opcional, imagen destacada y contador `_lf_views` calculado como entero |
| Página `page` | `databaseId`; `lf_page_key` estable y compartida por el par ES/EN; traducción Polylang; slug traducible | Estados nativos; `menu_order` | Título requerido, contenido Gutenberg/HTML, `lf_page_key`, `lf_page_data` como objeto JSON heredado y `lf_page_data_version` entero |
| Servicio `lf_service` | `databaseId`; traducción Polylang | Estados nativos; `menu_order` | Título requerido, descripción en contenido, `lf_num` como texto de presentación |
| Miembro `lf_team` | `databaseId`; traducción Polylang | Estados nativos; `menu_order` | Nombre en título, biografía en contenido, `lf_role` opcional, imagen destacada de Medios |
| Recurso `lf_resource` | `databaseId`; traducción Polylang | Estados nativos; `menu_order` | Título requerido, descripción en contenido, `lf_format`, `lf_size` y `lf_file_url` opcionales |
| Término `article_type` | `term_id`; Polylang enlaza traducciones | Nativo de taxonomía; sin orden editorial adicional | Slug requerido, actualmente `ensayo`/`opinion` en ES y sus equivalentes en EN |

El contrato heredado de páginas permite solo estas secciones superiores. La estructura interna de cada sección se termina de modelar con los controles visuales de la fase 3.

| `lf_page_key` | Secciones v1 permitidas |
|---|---|
| `home` | `metadata`, `hero`, `features`, `about`, `cta` |
| `nosotros` | `aboutPage`, `values` |
| `servicios` | `servicesPage`, `servicesHeader` |
| `ensayos` | `essaysPage`, `essaysSection` |
| `contacto` | `contactPage` |
| `equipo` | `teamPage` |
| `recursos` | `resourcesPage`, `labels` |
| `suscribirse` | `subscribePage` |
| `donar` | `donatePage` |
| `privacidad` | `privacyPage` |
| `terminos` | `termsPage` |

Una clave asignada no se puede cambiar durante la transición. Una página sin clave solo puede recibir una clave de la lista anterior. Una clave puede repetirse en otro idioma para formar la traducción, pero no dentro del mismo idioma.

## Datos privados y ajustes

| Entidad | Identidad | Datos guardados | Acceso |
|---|---|---|---|
| Contacto `lf_contact` | `databaseId` | `_lf_name`, `_lf_email`, `_lf_org`, `_lf_country`, `_lf_service`, `_lf_message`, `_lf_locale` | Sin consulta pública REST o GraphQL. Las capacidades de lectura y gestión se conceden al administrador. El servicio de escritura exige `X-LF-Secret`. |
| Suscriptor `lf_subscriber` | `databaseId` y correo normalizado para detectar duplicados | `_lf_email`, `_lf_locale` | Sin consulta pública REST o GraphQL. Las capacidades de lectura y gestión se conceden al administrador. El servicio de escritura exige `X-LF-Secret`. |
| Ajustes `lf_headless_*` | Clave de opción | URL del frontend, secretos de API/vista previa/revalidación y clave opcional de traducción | Opciones protegidas por `manage_options`. Los secretos se muestran como campos de contraseña vacíos y no se exponen en REST o GraphQL. Guardar en blanco conserva el valor existente. |

Los contadores de vista son calculados. `_lf_views` no es escribible ni legible por la API REST de metadatos. El endpoint de incremento acepta solo entradas publicadas y requiere el secreto del servidor. Las rutas de migración y enlace Polylang aceptan administrador o secreto de servidor, limitan tipos y taxonomías y validan permisos sobre cada objeto cuando se usa la sesión de WordPress.

## Validación y versionado

- `lf_page_data` debe ser una cadena que represente un objeto JSON. Se rechazan JSON inválido, listas en la raíz, identificadores desconocidos y secciones superiores ajenas a la página.
- Las cadenas de texto pasan por `sanitize_text_field`. Las claves de URL aceptan `http`, `https`, `mailto` y `tel`. El texto enriquecido usa `wp_kses_post`.
- WordPress valida las escrituras REST en `rest_pre_insert_page` y las escrituras del metabox antes de guardar. Las capacidades de edición y los nonces estándar de WordPress protegen las mutaciones del escritorio. La API de migración se autentica por rol o secreto.
- La versión actual de la estructura heredada es `1`. La versión se expone como `lfPageDataVersion` para que Next.js pueda detectar una versión que aún no entiende.
- Los controles actuales muestran errores de validación en el metabox. Los selectores de medios y contenido, la ayuda contextual por campo y el historial de opciones globales siguen pendientes para las fases de edición correspondientes.

## Estados que consume Next.js

`getWpPageData` conserva temporalmente la combinación con los mensajes locales y añade un estado explícito para que los siguientes cambios puedan retirar ese respaldo sin confundir una falla con una edición vacía.

| Estado | Significado en la lectura pública |
|---|---|
| `unconfigured` | No hay `WP_GRAPHQL_URL`; se conserva el respaldo local durante la transición. |
| `available` | Existe la página publicada y sus datos cumplen la versión y las secciones conocidas. |
| `empty` | Existe la página publicada, pero `lf_page_data` falta o es `{}`. El respaldo local se conserva temporalmente. |
| `retired` | No aparece una página publicada con esa clave e idioma. La API pública no distingue entre borrador, eliminación o traducción ausente. |
| `invalid` | El JSON, la forma raíz, las secciones o la versión no son compatibles. No se mezcla el objeto inválido. |
| `connection_error` | Falló la red, el HTTP o la consulta GraphQL. `wpError` identifica la causa técnica sin incluir el cuerpo de respuesta. |

`wpTitle` y `wpContentHtml` permanecen opcionales (`string | null`). Los errores de transporte del cliente REST/GraphQL son instancias tipadas de `WpClientError` y distinguen configuración, red, HTTP, JSON, consulta GraphQL y ausencia de datos.

## Comprobaciones locales

- `pnpm test` cubre estados del cliente, errores tipados, contenido vacío y combinación temporal.
- `LF_WP_BOOTSTRAP=<ruta-a-wp-load.php> php wordpress/lf-headless/tests/phase-1-security.php` comprueba capacidades, metadatos, rutas REST, sanitización y claves traducibles en una instalación local aislada.
- `php -l` se ejecuta sobre los archivos del plugin y su prueba de integración.

La edición enteramente visual, las pruebas de ambos idiomas con contenido real y la ausencia completa de dependencias editoriales locales son criterios de fases posteriores. Este contrato no declara terminada la migración de contenido.
