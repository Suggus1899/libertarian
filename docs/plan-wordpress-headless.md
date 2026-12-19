# Libertarian Forum · Plan para administrar el sitio desde WordPress Headless

**Plan iniciado el 17 de diciembre de 2026 · Punto de partida `master` / `d14f516` · Fases 0–2 y 4 cerradas · Fase 3 en curso**

La [guía de pendientes hasta la fase 9](pendientes-wordpress-hasta-fase-9.md) detalla las tareas abiertas, las pruebas de salida y la reversión de cada fase.

## Objetivo y criterio de éxito

Un editor con los permisos adecuados podrá mantener el sitio público en español e inglés desde WP Admin. Podrá crear páginas, cambiar textos, secciones, imágenes y enlaces, traducir, previsualizar, publicar y revertir cambios. El responsable del sitio podrá gestionar identidad visual, formularios y navegación. Ninguna de estas operaciones exigirá editar JSON, HTML, CSS, archivos, variables de entorno ni ejecutar una compilación.

**Prueba decisiva.** Una persona con acceso exclusivo a WP Admin y permisos de contenido, menús y formularios creará una página de campaña bilingüe, la añadirá al menú, destacará un ensayo en portada, sustituirá un PDF, cambiará un mensaje de formulario y restaurará una versión anterior. Se verificará el resultado en una ventana privada de Next.js, sin intervención técnica. Si queda un dato público editable solo en el repositorio, la migración sigue abierta.

El alcance incluye todas las superficies públicas actuales y la composición de páginas nuevas con bloques disponibles. Next.js conserva la presentación, la accesibilidad y la lógica de ejecución. Añadir una función inédita, un proveedor, otro idioma del sistema o un tipo de bloque nuevo seguirá siendo desarrollo. Los secretos, servidores, actualizaciones del software y políticas de seguridad corresponden a operación técnica. La serialización interna de Gutenberg y las API es transparente para el editor.

## Punto de partida comprobado

| Área | Evidencia del repositorio | Implicación |
|---|---|---|
| Edición | [Modelos y metaboxes](../wordpress/lf-headless/includes/post-types.php#L453) y [guía editorial](ADMIN-GUIDE.md) | Conservar entradas, taxonomía, colecciones y Gutenberg. Sustituir la caja de JSON de las páginas. |
| Datos | [Páginas](../lib/wp-pages.ts#L163) y [ensayos](../lib/essays.ts#L210) | La mezcla con mensajes locales y los respaldos pueden ocultar fallos o recuperar contenido retirado. Las consultas limitan a 50 o 100 elementos. |
| Rutas y navegación | [Rutas](../i18n/routing.ts), [menú](../components/Navigation.tsx) y [pie](../components/Footer.tsx#L114) | Hay rutas predefinidas, etiquetas locales, correo fijo y enlaces sin destino. |
| Formularios | [Contacto](../app/%5Blocale%5D/actions/contact.ts#L46) y [suscripción](../app/%5Blocale%5D/actions/subscribe.ts#L32) | Se puede informar de éxito aunque WordPress no haya confirmado el registro. |
| Publicación | [Webhook](../wordpress/lf-headless/includes/webhook.php#L76), [vista previa](../app/api/preview/route.ts) y [traductor](../wordpress/lf-headless/includes/translator.php#L125) | Ampliar la cobertura actual de entradas a páginas, colecciones y ajustes según corresponda. |
| Migración | [Importador inicial](../scripts/migrate-to-wp.ts#L271) | Actualiza registros existentes por slug. Repetirlo puede sobrescribir ediciones reales. |
| Operación | [Guía anterior](guia-pendientes-vps-humano-y-llm.md) y [despliegue](../scripts/deploy.sh) | Las fases antiguas 0–4 describen una integración previa. Este plan inicia una numeración nueva. El VPS queda reservado para la última fase. |

Los resultados históricos de LocalWP, Lighthouse y compilación requieren una nueva comprobación. El historial local de conversación sirve de contexto privado. Excluirlo de exportaciones públicas, datos de prueba y entregas al VPS.

## Decisiones de arquitectura

- WordPress será la única fuente editorial. Ampliar el plugin [LF Headless](../wordpress/lf-headless/lf-headless.php) y reutilizar bloques, patrones, medios, menús, revisiones, capacidades y controles nativos. Evitar un segundo administrador, otra base editorial y licencias adicionales por defecto.
- Usar patrones de Gutenberg para armar páginas y campos guiados para datos con estructura fija. Cada dato tendrá un único propietario. Una tarjeta de equipo referencia al perfil por ID en lugar de copiar su biografía.
- Mantener WPGraphQL para lectura pública, REST autenticado para escrituras y operaciones internas, Polylang para relaciones ES/EN, Yoast para SEO y next-intl para rutas y formato. Los componentes de servidor entregan al navegador solo datos públicos.
- Conservar la identidad visual actual. Los controles ofrecerán opciones compatibles con el diseño y tendrán valores iniciales equivalentes al sitio actual. Evitar que el editor tenga que pegar estilos, scripts o fragmentos de marcado.
- Proponer dos perfiles además del administrador técnico. El editor gestiona contenido, traducciones y medios. El responsable del sitio gestiona identidad, navegación y configuración editorial. El acceso a contactos y exportaciones requiere permisos específicos independientes.
- Trabajar en LocalWP hasta cerrar la fase 11. Usar ramas pequeñas `codex/wp-<fase>-<tema>` y revisiones por entrega cuando se autorice implementar. No publicar en `master` mientras el webhook anterior pueda desplegar automáticamente.

## Mapa de edición que debe quedar disponible

Los nombres de los nuevos paneles son propuestas. La fase 0 registrará cada campo individual, incluidos estados vacíos, mensajes accesibles y textos que aparezcan solo en móvil.

| Superficie pública | Lugar de edición previsto | Qué cambia el usuario |
|---|---|---|
| Identidad y presentación inicial | Ajustes → Identidad | Nombre, logotipos, icono, lema, introducción, visibilidad, colores y tipografías autorizadas |
| Cabecera, menú móvil y pie | Menús y Ajustes → Pie | Jerarquía, orden, etiquetas, botones, enlaces, redes, correo y créditos |
| Inicio | Páginas → Inicio | Portada, cifras, ventajas, presentación, servicios y artículos destacados, llamadas a la acción |
| Nosotros | Páginas → Nosotros | Historia, misión, visión, valores, imágenes y orden |
| Servicios | Páginas y Servicios | Cabecera, fichas, iconos de catálogo, descripción, orden y destino de solicitud |
| Ensayos y opinión | Páginas → Ensayos y Entradas | Cabecera, filtros, textos vacíos, destacados, categorías, autor, tipo, cuerpo, portada y SEO |
| Detalle de publicación | Entradas y Ajustes → Publicaciones | Índice, compartir, relacionados, etiquetas de fecha, lectura y vistas, bloques destacados y citas |
| Equipo | Páginas y Equipo | Foto, texto alternativo, nombre, cargo, biografía y posición |
| Recursos | Páginas y Recursos | Archivo de Medios, título, descripción, formato, peso, orden y descarga |
| Donar | Páginas → Donar | Métodos, instrucciones, iconos, botones y destinos válidos. Sin incorporar una pasarela nueva |
| Contacto y suscripción | Páginas y Formularios | Introducciones, correo visible, campos, asuntos, consentimiento, confirmaciones, errores y avisos |
| Privacidad y términos | Páginas | Títulos, fecha de actualización, contenido Gutenberg y enlaces legales |
| Nuevas páginas y campañas | Páginas → Añadir | Plantilla, bloques, jerarquía, URL, traducción, inclusión en menú y SEO |
| 404 y estados de la interfaz | Ajustes → Textos del sitio | Mensajes, acciones, navegación accesible, carga, ausencia de resultados y errores recuperables |
| SEO y distribución | Yoast, Medios y Ajustes → Compartir | Valores generales, excepciones por contenido, imagen social, organización, título y descripción RSS |
| Contactos, suscriptores y vistas | Menús privados y Entradas | Consulta, búsqueda, estados, bajas, exportación autorizada y métricas |

## Orden de ejecución

| Fase | Entrega | Requiere |
|---|---|---|
| 0 | Inventario y respaldo | Inicio |
| 1 | Modelo, permisos y contrato de datos | 0 |
| 2 | Identidad, interfaz y navegación | 1 |
| 3 | Editor visual y páginas institucionales | 1 |
| 4 | Publicaciones, colecciones y medios | 1 |
| 5 | Formularios y gestión privada | 1 |
| 6 | Páginas dinámicas e idiomas | 2–5 |
| 7 | Vista previa, caché y SEO | 6 |
| 8 | Migración local y retirada de dependencias editoriales locales | 7 |
| 9 | Pruebas integrales y recuperación | 8 |
| 10 | Contenido real y aceptación editorial | 9 |
| 11 | Ensayo local de entrega y cierre | 10 |
| 12 | VPS, salida a producción y seguimiento | 11 aprobada |

Las fases 2–5 pueden prepararse en paralelo después de fijar el contrato común. Integrar de forma secuencial los cambios compartidos de registro del plugin, consultas y plantillas. Cada casilla puede dividirse en entregas revisables por superficie. Toda fase parte de la anterior aprobada según la tabla.

## Fase 0 · Inventario y respaldo local

- [x] Iniciar LocalWP y Next.js. Registrar versiones reales del CMS, PHP, plugins activos, dependencias, estructura de enlaces y estado de los dos idiomas. Comprobar el endpoint local de salud y una consulta de lectura por idioma.
- [x] Recorrer las 13 vistas descritas en [PROJECT-STATUS](PROJECT-STATUS.md), variantes móviles, vistas previas, filtros, formularios, metadatos, RSS, iconos y errores. Comparar `messages/es.json`, `messages/en.json`, componentes, rutas, estilos, medios y datos reales de WP.
- [x] Crear una matriz trazable con ID, pantalla, campo, valor y origen actual, propietario futuro, permiso, idioma, validación, comportamiento vacío, prueba y estado. Clasificar campos calculados como vistas, fecha y duración por separado. Identificar dependencias compartidas y datos ficticios.
- [x] Exportar base local, archivos de Medios y configuración a almacenamiento privado. Registrar recuentos por idioma, relaciones y URLs. Restaurar en una segunda copia aislada, desactivar envíos reales y comparar los recuentos.
- [x] Capturar referencias visuales de escritorio y móvil. Ejecutar los controles comunes y registrar los fallos previos. Verificar las licencias de las fuentes locales de [app/layout.tsx](../app/layout.tsx) antes de ofrecerlas como opciones.

**Salida.** Cada dato tiene destino y caso de prueba. La copia restaurada sirve para ensayar migraciones. **Reversión.** Descartar la copia de ensayo sin tocar el sitio original.


**Cierre de Fase 0.** Evidencia, brechas, hashes y límites en [inventario](inventario-fase-0.md) y [matriz de campos](matriz-campos-fase-0.csv). El respaldo privado permanece fuera del repositorio.

## Fase 1 · Contrato de datos, administración y permisos

- [x] Documentar para cada entidad su ID estable, idioma, relación de traducción, estado, orden, campos, formatos y versión. Separar ajustes globales comunes de valores traducibles. Mantener las claves actuales de página durante la transición en [contrato de datos](contrato-datos-fase-1.md).
- [x] Preparar los controles existentes con etiquetas ES/EN, permisos, nonce, validación al guardar y mensajes junto al campo. Activar revisiones nativas para páginas, colecciones y metadatos editoriales. Los selectores visuales y el historial/preview de opciones se entregan junto con sus paneles en las fases 2–5, para evitar controles transitorios que haya que reemplazar.
- [x] Definir los campos públicos y las operaciones privadas. Proteger escrituras mediante capacidades y nonces estándar de WordPress en el escritorio, además de secretos de servidor para integraciones. Validar las claves, enlaces y texto enriquecido en servidor. Mantener credenciales fuera de consultas públicas y del navegador.
- [x] Ampliar [cliente de WordPress](../lib/wordpress.ts) y modelos tipados. Distinguir configuración ausente, respuesta vacía, campos opcionales, contenido no publicado, datos inválidos y fallos de conexión. Leer tanto los datos heredados como el contenido Gutenberg durante la transición.
- [x] Probar el guardado del escritorio y REST con un editor, una cuenta sin permisos y un administrador. Consultar WPGraphQL y comprobar que excluye datos privados y configuraciones sensibles. Probar el cliente Next en `es` y `en`.

**Salida.** Los controles base guardan por WP Admin y REST con validación. GraphQL conserva la lectura pública sin filtrar datos privados. El cliente Next clasifica ambos idiomas y distingue contenido vacío, retirado, inválido y fallos de conexión. Un editor sin permiso no puede leer registros privados. **Reversión.** Volver a la lectura anterior conservando campos agregados.

## Fase 2 · Identidad, navegación y textos globales

- [x] Crear paneles de identidad, introducción, pie, redes, contacto y textos agrupados por pantalla. Permitir editar mediante campos individuales etiquetas, ayudas, botones, avisos y textos accesibles. Guardar revisiones de opciones que carezcan de historial nativo y ofrecer borrador, vista previa y restauración. Validar variables de interpolación y pluralización sin exigir sintaxis técnica.
- [x] Integrar menús WP por ubicación e idioma con navegación de escritorio, móvil y pie. Permitir submenús, reordenación, enlaces internos por referencia, externos, anclas y llamadas a la acción. Ocultar enlaces vacíos y advertir sobre destinos retirados.
- [x] Conectar logotipos, favicon, manifest, imágenes sociales y colores a una identidad común. Ofrecer combinaciones accesibles de color, tipografía, tamaño, espaciado y estilos de botón mediante opciones previsualizables, con restauración de valores.
- [x] Sustituir valores fijos de [Footer](../components/Footer.tsx), [Navigation](../components/Navigation.tsx), introducción y contacto. Integrar los textos del CMS con [i18n/request.ts](../i18n/request.ts) sin exponer configuración privada.

**Verificación completada en LocalWP.** 46 comprobaciones del plugin cubren campos individuales, menús EN anidados, etiqueta accesible, contraste, icono desde Medios, contrato REST sin secretos, borrador protegido y restauración de ajustes y ubicaciones. Un envío de borrador de WP Admin con nonce válido confirmó la persistencia y restauró las opciones al finalizar. Next.js devuelve Montserrat y un PNG de icono de 192×192 que coincide con el manifest. Pasan 16 tests, TypeScript, ESLint, lint PHP y build de producción. En navegador se comprobó navegación por teclado, menú móvil y vistas móvil y escritorio. Lighthouse móvil obtuvo 100 en accesibilidad, buenas prácticas y SEO.

Los menús del pie se administran ahora por separado para **Navegación**, **Explorar** y **Legal**, con ubicaciones por idioma en **Apariencia → Menús**. Sus títulos reutilizan los textos globales del pie. Next.js conserva la presentación y el orden visual de las columnas, mientras WordPress controla sus enlaces y etiquetas.

**Salida.** Editar un submenú EN, un correo compartido, un color, el icono y una etiqueta accesible. Comprobar alcance, contraste, teclado, móvil y persistencia al recargar. **Reversión.** Restaurar versión de ajustes y asignaciones de menús anteriores.

## Fase 3 · Edición visual de páginas

- [x] Construir patrones iniciales para las once páginas existentes. Reutilizar bloques nativos para texto, imágenes, listas y botones. Ampliar el patrón de [Callout](../wordpress/lf-headless/blocks/callout/index.js) solo donde hagan falta controles propios.
- [x] Entregar por lotes Inicio y Nosotros, portadas de colecciones, Contacto, Suscripción y Donar, y finalmente las dos páginas legales. Mantener el cuerpo Gutenberg existente en las legales. Ofrecer secciones repetibles con añadir, duplicar, reordenar, ocultar y eliminar.
- [x] Incluir selectores de destino, medios y contenidos relacionados, además de columnas, alineación, fondo, estilo, visibilidad y cantidad de elementos destacados. Mostrar ayudas y errores junto al control. Restringir combinaciones que rompan la jerarquía de encabezados o la navegación por teclado.
- [x] Transformar los bloques admitidos en componentes existentes de Next.js. Validar atributos, sanear contenido enriquecido y avisar antes de publicar bloques incompatibles. Evitar pérdida silenciosa de contenido. Preparar conversión de `lf_page_data` sin borrar todavía el original.

**Verificación completada en LocalWP.** Se corrigió el colapso del lienzo visual de Gutenberg en WP 7.2 (`.editor-visual-editor` frente a `.edit-post-meta-boxes-main`), se actualizaron `lf/callout` y `lf/page-section` a `apiVersion: 3`, se añadieron controles de `columns`/`textAlign`/medios/destinos internos/errores por campo, alertas editoriales de accesibilidad (`H1` múltiples, saltos de nivel, falta de `alt`) y el conversor de `lf_page_data` a bloques para las once claves de página conservando datos previos y bloques contiguos. Pasan 92 comprobaciones PHP de Fase 3, 46 de Fase 1, 46 de Fase 2, las pruebas aisladas de Fase 4, 28 pruebas Node, TypeScript, ESLint, `php -l`, build de producción, restauración de revisiones en WP y verificación visual en navegador (`/wp-admin` y Next.js `/es` y `/en` en 1440px y 375px). La migración definitiva de las 22 páginas vigentes a bloques se ejecuta en la fase 8.

**Salida.** En una copia, editar el titular y las cifras de Inicio, mover Valores y añadir un método de donación enlazado. Comparar con el diseño de referencia y restaurar la revisión. **Reversión.** Volver a la plantilla anterior por página.

## Fase 4 · Publicaciones, colecciones y biblioteca de medios

- [x] Conservar entradas nativas, taxonomía `article_type`, categorías, autor visible, extracto, imagen destacada, vistas y bloque Callout. Permitir selección de destacados, artículos relacionados, redes para compartir y visibilidad del índice. Mantener programación, revisiones y traducciones.
- [x] Añadir controles de orden, visibilidad y relaciones en Servicios, Equipo y Recursos. Usar el selector de Medios para PDF y fotos, con reemplazo, texto alternativo y cálculo automático de formato y peso. Migrar enlaces externos válidos sin perderlos.
- [x] Paginar con cursores en [ensayos](../lib/essays.ts), [colecciones](../lib/wp-pages.ts) y [API de listados](../app/api/essays/route.ts). Cargar por páginas en la interfaz y recorrer el conjunto necesario para sitemap. Respetar el límite editorial del RSS. Evitar duplicados al combinar idioma, tipo y categoría.
- [x] Mostrar el estado vacío traducido cuando el editor retire todos los elementos. Revisar las consultas de portada, búsqueda, filtros, sugerencias y detalle. Excluir borradores y previsualizaciones de las vistas públicas.

**Salida.** Probar en copia local 101 entradas y 51 registros por colección, con ambos idiomas y más de una página de resultados. Sustituir un PDF, cambiar un autor y vaciar una colección. **Reversión.** Recuperar referencias de medios y consultas previas sin eliminar adjuntos.

### Verificación local de la fase 4

- En Entradas → Publicación web se eligen hasta tres artículos del mismo idioma, el índice y las opciones para compartir. Sin selección de relacionados se sugieren artículos de la misma categoría. Los destacados de Inicio se eligen en las páginas de Servicios y Ensayos.
- En Servicios, Equipo y Recursos, abrir el panel inferior de cajas meta y usar **Publicación web** para ordenar, ocultar y relacionar. El orden menor aparece primero. Ocultar retira el elemento de Next.js. Para restringir el acceso público en WordPress se debe cambiar el estado de publicación.
- La foto y su texto alternativo se editan desde Imagen destacada y Medios. En Recursos, **Elegir o reemplazar PDF** conserva la URL externa. **Usar enlace externo** recupera esa URL sin borrar los adjuntos. El RSS toma el máximo conjunto de ambos idiomas de Ajustes → Lectura.
- [Prueba de integración](../wordpress/lf-headless/tests/phase-4-collections.php) ejecutada con PHP de LocalWP y `LF_WP_BOOTSTRAP` apuntando a `wp-load.php`. Generó y eliminó una base temporal con 101 entradas y 51 registros por colección **en cada idioma**. Verificó cursores, orden, autor, relaciones, visibilidad y vaciado por idioma. Usó dos registros de adjuntos PDF con metadatos de prueba, sin subir archivos a la biblioteca del sitio.
- [Pruebas de frontend y API](../tests/wp-collections.test.ts) con `pnpm test`. Incluyen 202 enlaces de artículos en el sitemap, límite RSS, filtros combinados, borradores, colecciones vacías y cursor repetido. También pasaron TypeScript, ESLint y la compilación de producción.
- Con `pnpm dev --hostname localhost` se comprobaron Inicio, Ensayos, Servicios, Equipo y Recursos en ES y EN. En el navegador integrado se probaron categoría y búsqueda sin resultados, los paneles de edición y la apertura del selector de PDF, sin guardar cambios en el sitio original.

## Fase 5 · Formularios, contactos y suscripciones

- [x] Ofrecer en WP Admin un editor de los formularios actuales con etiquetas, orden, campos opcionales, opciones, obligatoriedad, ayudas, consentimiento, mensajes, destinatarios verificados y plantillas permitidas. Mantener los campos imprescindibles para cada integración. Versionar el formulario asociado a cada envío.
- [x] Hacer que interfaz, validación Zod y [REST del plugin](../wordpress/lf-headless/includes/rest-api.php) apliquen las mismas reglas. Rechazar campos desconocidos. Conservar límites de frecuencia y validar de nuevo en servidor.
- [x] Confirmar éxito únicamente tras persistir en WordPress. Distinguir registro guardado de notificación enviada. Controlar duplicados por reintento, respuestas fallidas de Resend y Brevo y reenvíos autorizados desde el panel. Evitar datos personales en logs.
- [x] Permitir filtrar, marcar atendido, gestionar bajas, exportar con permiso, aplicar retención y borrar registros. Comprobar que una baja no se revierta al reintentar sincronizaciones. Restringir envíos de prueba a destinatarios controlados.

**Verificación completada en LocalWP.** Pasan 25 comprobaciones PHP de Fase 5 (configuración, bloqueo de campos esenciales, rechazo de campos desconocidos/opciones retiradas, idempotencia sin duplicados, reintento autorizado, protección de baja ante sincronizaciones antiguas, rechazo de exportación CSV sin `manage_options` y restauración de revisiones), 46 de Fase 1, 46 de Fase 2, 33 pruebas Node, TypeScript, ESLint, `php -l` y `pnpm build`, además de revisión en WP Admin (`/wp-admin/edit.php?post_type=lf_contact&page=lf-form-settings`) y `GET /wp-json/lf/v1/form-schema`.

**Salida.** Simular WP caído, proveedor caído, envío duplicado, datos inválidos y baja. Verificar el mensaje público y el registro privado en cada caso. **Reversión.** Restaurar configuración previa, pausar reintentos y conservar todas las solicitudes recibidas.

## Fase 6 · Nuevas páginas y ciclo bilingüe

- [x] Conservar las rutas existentes y añadir resolución de páginas por ruta localizada, incluidas páginas hijas. Coordinar [routing](../i18n/routing.ts), [proxy](../proxy.ts), menú y selector de idioma. Reservar rutas de sistema y detectar colisiones antes de publicar.
- [x] Gestionar desde WP Admin cambios de slug, historial de direcciones y redirecciones permanentes sin bucles. Resolver enlaces por ID y relación Polylang. Mostrar 404 real para páginas inexistentes y ocultar la opción de idioma sin traducción publicada.
- [x] Vincular páginas, entradas, términos, colecciones, menús, formularios y ajustes por idioma. Añadir indicador de traducción pendiente o desactualizada. Permitir duplicar estructura y traducir manualmente. Conservar ediciones humanas.
- [x] Extender la traducción asistida existente solo a campos autorizados. Preservar bloques, enlaces, archivos, identificadores y variables. Proponer revisión en borrador por defecto, con publicación automática configurable. Mantener operativa la edición manual si falla MyMemory. Excluir información privada.

**Verificación completada en LocalWP.** Pasan 17 comprobaciones PHP de Fase 6 (páginas padre/hija ES/EN con rutas distintas, bloqueo de colisión en ruta reservada, resolución en menús de WP, redirección automática 301 en un salto al renombrar y rechazo de ciclos, ocultación de traducción retirada/borrador y 404 real, protección de ediciones humanas y marcador de desactualizada, exclusión de `lf_contact`, fallback manual offline y preservación de tokens/bloques/variables) y 35 pruebas Node (`tests/wp-dynamic-pages.test.ts` incluido), además de TypeScript, ESLint, `php -l`, `pnpm build` y verificación de la pantalla `Redirecciones` en WP Admin.

**Salida.** Publicar una página hija ES/EN con slugs diferentes sin añadir archivos al frontend. Renombrarla, cambiar de idioma, verificar la URL anterior y retirar una traducción. **Reversión.** Restaurar rutas y relaciones exportadas, desactivar la automatización y mantener borradores.

## Fase 7 · Vista previa, publicación, caché y SEO

- [x] Ampliar [Draft Mode](../app/api/preview/route.ts) a páginas, entradas, colecciones y ajustes. Para fichas sin ruta propia, mostrar el cambio en su listado. Validar permisos, objeto, idioma y destino con enlaces firmados de corta duración. Evitar caché compartida, indexación, conteo y exposición de borradores ajenos. Verificar salida del modo de vista previa.
- [x] Completar [webhook del plugin](../wordpress/lf-headless/includes/webhook.php) y [revalidación](../app/api/revalidate/route.ts) para cambios de estado, fecha programada, eliminación, medios, menús, términos, ajustes y traducciones. Invalidar dependencias, rutas nuevas y anteriores, listados, portada, RSS y sitemap. Registrar fallos y ofrecer reintento manual autorizado.
- [x] Dar prioridad al SEO de Yoast por nodo y definir valores alternativos desde WP. Revisar títulos, descripciones, canonical, hreflang, Open Graph, imágenes, datos estructurados, robots, RSS y sitemap. Evitar consultas SEO de listados incompatibles con el entorno local.
- [x] Definir degradación ante caída del CMS. Mostrar la última versión pública válida dentro de una ventana acordada o un estado de indisponibilidad con respuesta 503. Si WP confirmó una retirada, purgar la copia y respetar el vacío o 404. Los formularios nunca simulan éxito.

**Verificación completada en LocalWP.** Pasan 8 comprobaciones PHP de Fase 7 (enlaces preview HMAC por tipo/colección con `preview_highlight`, revocación 403, exclusión de borradores en `/lf/v1/public-pages`, registro y reintento de webhooks fallidos) y 39 pruebas Node (`tests/wp-preview-resilience.test.ts` incluido: firma/expiración/destinos preview, snapshot acotado ante caída y 503 tras ventana, purga en eliminación confirmada, plan de revalidación y metadatos Yoast/WP), además de TypeScript, ESLint, `php -l` y `pnpm build`.

**Salida.** Previsualizar con dos sesiones independientes, publicar, programar, cambiar el slug y retirar contenido. Medir el tiempo hasta que se actualicen las superficies públicas sin recompilar. Simular un webhook perdido y recuperar desde WP Admin. **Reversión.** Revocar enlaces de prueba, restaurar las reglas anteriores y renovar cachés públicas.

## Fase 8 · Migración local sin pérdida de contenido

- [x] Congelar brevemente las ediciones en la copia de ensayo, generar respaldo nuevo y ejecutar una simulación que clasifique crear, actualizar, conservar, conflicto y omitir. Comparar WP, campos antiguos, archivos de mensajes, textos incrustados y medios por idioma.
- [x] Tomar como autoridad la última edición válida en WP, incluidos vacíos intencionales. Importar valores locales únicamente cuando falte un campo y el responsable lo apruebe. Marcar JSON inválido para corrección mediante un formulario asistido. Evitar publicar ejemplos automáticamente.
- [x] Convertir páginas a patrones y bloques, opciones globales a sus paneles y enlaces a referencias estables. Preservar IDs, revisiones, slugs, fechas, autores, vistas, términos, SEO y relaciones Polylang. No tocar contactos ni suscriptores. Pausar traducción, notificaciones y webhooks durante el lote y restablecerlos incluso si falla.
- [x] Guardar un registro privado de correspondencias, versiones y errores. Ejecutar de nuevo sobre la copia migrada. Comparar cantidades, URLs, medios, traducciones y contenido renderizado. Una segunda ejecución debe producir cero cambios inesperados.
- [x] Cambiar a lectura exclusiva del CMS tras aprobar la comparación. Retirar la caja JSON, las mezclas editoriales con `messages/*`, los datos de ejemplo del flujo público y la posibilidad de ejecutar por accidente el importador antiguo. Conservar una copia privada recuperable durante el período de reversión. Mantener solo recursos técnicos indispensables para arranque y fallos extremos.

- [x] Tras el ensayo, pausar ediciones en el LocalWP principal, respaldar su estado actual y comparar cambios desde la primera copia. Resolver diferencias con el editor y ejecutar la misma migración sobre los datos vigentes. Verificar nuevamente el inventario antes de reabrir la edición. Descartar los registros sintéticos del ensayo.

**Verificación completada en LocalWP.** Restauración del volcado pre-Fase 8 comprobada (`restore_verify orig=98 restored=98`). Ensayo en base clonada (`phase-8-migration.php`, 14 checks) y migración real en `libertarian-cms` completados con éxito: 22 páginas institucionales convertidas (`conflicts=0`) y segunda pasada idempotente (`converted=0, preserved=22`), con respaldos SQL e informe en almacenamiento privado fuera de Git. Pasan 41 pruebas Node (`tests/wp-migration.test.ts` incluido), TypeScript, ESLint, `php -l` y `pnpm build`.

**Salida.** Cero conflictos sin resolver, cero publicaciones duplicadas y ningún contenido demo al vaciar WP. Documentar la restauración probada. **Reversión.** Detener escrituras, recuperar el respaldo compatible con la versión de código y reconciliar cualquier cambio posterior antes de reabrir.

## Fase 9 · Pruebas integrales en local

- [ ] Incorporar pruebas repetibles de conversión, validación, permisos, contratos GraphQL/REST, estados vacíos, paginación, rutas y revalidación. Usar datos sintéticos y limpiar solo las entidades de prueba.
- [ ] Recorrer en ES y EN todas las filas del mapa de edición en móvil y escritorio, con navegación por teclado y lector de pantalla. Revisar foco, contraste, texto alternativo, zoom, mensajes de error, longitud de traducciones y movimiento reducido.
- [ ] Comparar capturas y métricas con fase 0. Medir consultas, tiempos de carga, estabilidad visual y actualización de caché. Corregir regresiones y revisar el contraste dorado/gris señalado en la guía anterior.
- [ ] Probar en sesión anónima, editor y responsable. Verificar separación de idiomas, acceso a borradores, registros privados, enlaces inválidos y saneamiento de contenido. Ensayar restauración, pérdida de conectividad y reintentos sin duplicados.
- [ ] Revisar con búsquedas de texto y en navegador que no queden cadenas editoriales, imágenes, correos, redes o enlaces fijos fuera de WP. Clasificar cada coincidencia y enlazar su evidencia con la matriz.

**Salida.** Todas las pruebas críticas pasan y cada dato tiene una comprobación visible. **Reversión.** Reabrir la fase responsable y repetir las pruebas afectadas antes de avanzar.

## Fase 10 · Contenido real y aceptación por el cliente

- [ ] Solicitar al responsable nombres, cargos, biografías, fotografías y permisos de uso, PDF definitivos, enlaces sociales, correo, datos de donación y textos legales aprobados. Completar traducciones y SEO. Registrar lo pendiente sin inventar contenido.
- [ ] Cargar activos desde Medios. Revisar descargas, imágenes, botones y enlaces. Ocultar secciones sin material con aprobación editorial. La apertura de Opinión puede realizarse con un estado vacío intencional.
- [ ] Actualizar [guía editorial](ADMIN-GUIDE.md) con capturas, tareas por rol, recuperación de revisiones y resolución de errores. Actualizar [estado del proyecto](PROJECT-STATUS.md) con resultados reales.
- [ ] Ejecutar la prueba decisiva del inicio con un usuario no técnico. Añadir una prueba por cada fila restante del mapa. Anotar cualquier paso que requiera ayuda técnica, corregirlo y repetirlo.

**Salida.** Conformidad editorial documentada para ambos idiomas, sin necesidad de JSON, código, terminal ni despliegues por edición. **Reversión.** Recuperar revisiones o dejar material sin aprobar en borrador.

## Fase 11 · Ensayo local y autorización de salida

- [ ] Acordar el corte editorial con el responsable. Registrar la última revisión incluida en la exportación y los cambios posteriores de base y Medios. Si hubo cambios, regenerar el paquete desde el LocalWP principal y repetir la comprobación de integridad antes de importar.
- [ ] Repetir el proceso desde una copia limpia y privada. Probar con compilación de producción local, CMS conectado y servicios externos simulados. Registrar versiones, dependencias, duración y pasos de recuperación.
- [ ] Preparar el paquete de entrega con código, plugin, bloqueo de dependencias, respaldo de base y Medios por canal privado, inventario de variables sin valores y manual operativo. Excluir credenciales, conversaciones y datos de pruebas.
- [ ] Actualizar la [guía operativa](guia-pendientes-vps-humano-y-llm.md) y su PDF al cerrar la implementación. Identificar qué versión del código corresponde al respaldo. Definir responsables, ventana, criterios de cancelación y tratamiento de envíos durante el cambio.
- [ ] Comprobar que no hay bloqueos abiertos en la matriz, que el dominio y los destinatarios están confirmados y que se autoriza el paso a producción. Hasta aquí no se modifica el VPS, DNS ni el webhook remoto.

**Salida.** Entrega reproducible y restauración medida en local. **Reversión.** Retener la versión aprobada previa y posponer la salida si falla un requisito.

## Fase 12 · VPS y lanzamiento final

**Única fase con operaciones sobre infraestructura productiva.** Requiere aprobación de la fase 11 y autorización expresa para actuar sobre el servidor y el dominio definitivos.

- [ ] Inventariar el VPS nuevo y comprobar el destino del webhook de GitHub anterior antes de cualquier push. Asegurar una copia recuperable del servicio previo si existe. Preparar acceso restringido, actualizaciones, firewall, Nginx, HTTPS, PHP, MariaDB, Node compatible, pnpm y PM2.
- [ ] Configurar dominio público para Next.js y subdominio del CMS. Preparar validación previa al cambio de tráfico. Restringir el frontend público de WP sin bloquear administración, API ni Medios. Evitar duplicación de contenido en buscadores.
- [ ] Instalar WordPress y versiones verificadas de LF Headless, WPGraphQL, Polylang, su integración GraphQL, Yoast y su integración GraphQL. Importar la base ya migrada y Medios, adaptar URLs con herramienta compatible con datos serializados y comprobar enlaces permanentes. No repetir la siembra inicial.
- [ ] Rotar secretos, usar credenciales de servicio con permisos mínimos, alinear dominios y opciones del plugin, configurar correo, newsletter, límites y copias cifradas externas. Comprobar salud y lecturas ES/EN antes de compilar Next.js.
- [ ] Instalar con `pnpm install --frozen-lockfile`, compilar y arrancar con PM2. Verificar el despliegue coordinado del plugin y frontend. Revisar [deploy.sh](../scripts/deploy.sh) y el endpoint de despliegue antes de habilitar automatización. Mantener disponible la versión anterior.
- [ ] Probar por HTTPS navegación, medios, formularios con destinatarios autorizados, persistencia, bajas, vistas, traducción, previsualización, publicación, revalidación y SEO. Habilitar tráfico tras aprobar los resultados. Supervisar errores, tiempos, correo y respaldos durante las primeras 24–48 horas.
- [ ] Restaurar un respaldo productivo en un entorno aislado. Entregar al responsable accesos por canal seguro, evidencia de recuperación y guía actualizada.

**Salida.** Sitio bilingüe operativo, publicación desde WP Admin sin intervención técnica, verificaciones reales y responsables de soporte identificados. **Reversión.** Ante pérdida de registros, exposición de borradores, caída persistente o contenido incorrecto, detener el cambio, aislar escrituras, preservar altas recientes y devolver tráfico a la versión compatible anterior. Restaurar base y Medios solo cuando sea necesario y después de reconciliar los datos nuevos.

## Controles comunes y seguimiento

En cada entrega de código ejecutar desde la raíz los controles aplicables. Los siguientes comandos son para el equipo técnico. El editor realiza las pruebas desde WP Admin.

```powershell
pnpm lint
pnpm exec tsc --noEmit
pnpm build
Get-ChildItem wordpress/lf-headless -Recurse -Filter *.php | ForEach-Object {
    php -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw $_.FullName }
}
```

Para comprobar el recorrido completo, iniciar LocalWP, ejecutar `pnpm dev` o `pnpm start` después de compilar y comparar el cambio desde una sesión pública independiente. Registrar qué controles se ejecutaron, cuáles fallaron y cuáles faltan. Una compilación con datos de respaldo no acredita integración con el CMS.

| Indicador de cierre | Resultado exigido |
|---|---|
| Autonomía editorial | 100 % de campos inventariados con control WP y prueba aprobada, incluidos los estados vacíos |
| Integridad | Cero registros perdidos, sobrescritos sin aprobación o duplicados en el ensayo |
| Publicación | Cambios visibles sin recompilar, con idiomas y permisos correctos |
| Formularios | Ningún éxito sin registro confirmado en WP y ningún duplicado al reintentar |
| Privacidad | Cero borradores o datos personales expuestos al público |
| Recuperación | Restauración ensayada y procedimiento documentado antes y después de la salida |

Al cerrar cada fase, registrar fecha, responsable, versión, pruebas, evidencia privada cuando proceda, incidencias y decisión de avance. Si se divide o reordena una entrega, actualizar dependencias, matriz y justificación en este documento. Conservar como pendiente todo lo que todavía no se haya comprobado.
