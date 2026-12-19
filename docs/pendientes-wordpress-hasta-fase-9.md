# WordPress Headless · Trabajo pendiente hasta la fase 9

**Objetivo de la entrega local**

Una persona con los permisos adecuados podrá mantener en español e inglés todo el contenido público desde WP Admin. Podrá editar, previsualizar, publicar y recuperar versiones sin tocar JSON, HTML, CSS, código, variables de entorno ni ejecutar una nueva compilación.

Este documento desarrolla las casillas abiertas del [plan principal](plan-wordpress-headless.md) a partir del commit `09f4a4b`. El alcance termina con las pruebas locales de la fase 9. No incluye publicación en producción ni cambios en el VPS.

## Resumen de pendientes

Hay **dos fases abiertas y 11 tareas principales** dentro de este alcance. Las fases 0, 1, 2, 3, 4, 5, 6 y 7 figuran cerradas. Sus entregas se vuelven a probar cuando un cambio pueda afectarlas.

| Orden | Fase | Tareas | Resultado que permite avanzar |
|---|---|---:|---|
| 1 | [3 · Edición visual](#fase-3) | Cerrada | Las once páginas se editan visualmente, validan bloques y restauran revisiones. |
| 2 | [5 · Formularios](#fase-5) | Cerrada | Cada confirmación corresponde a un registro guardado y los reintentos no lo duplican. |
| 3 | [6 · Páginas e idiomas](#fase-6) | Cerrada | Una página nueva y su traducción se crean, renombran y retiran desde WP Admin. |
| 4 | [7 · Vista previa, caché y SEO](#fase-7) | Cerrada | Los borradores son privados y los cambios llegan a todas las vistas afectadas. |
| 5 | [8 · Migración local](#fase-8) | 6 | WordPress es la única fuente editorial y se ha probado la restauración. |
| 6 | [9 · Pruebas integrales](#fase-9) | 5 | Cada campo y recorrido crítico tiene evidencia reproducible en ES y EN. |

**Primera acción.** Reproducir el problema del lienzo gris de Gutenberg en una copia local de Inicio. Validar esa página de extremo a extremo antes de extender la conversión a las otras diez.

## Cómo trabajar y cerrar cada fase

1. Consultar el [inventario inicial](inventario-fase-0.md), la [matriz de campos](matriz-campos-fase-0.csv) y el [contrato de datos](contrato-datos-fase-1.md). Registrar qué campos, rutas, idiomas y permisos cambia la entrega.
2. Partir del último commit verificado. Trabajar en una rama `codex/` y usar una copia de LocalWP para pruebas que cambien datos. Guardar los respaldos, registros privados y credenciales fuera de Git.
3. Implementar y comprobar las tareas de la fase. Repetir las pruebas afectadas de fases anteriores. Ante un fallo crítico, corregirlo y volver a ejecutar el caso antes de avanzar.
4. Asociar cada tarea con sus pruebas y evidencias. Actualizar el plan principal y este seguimiento solo cuando se cumpla la salida. Una casilla abierta puede tener trabajo parcial.
5. Hacer un commit descriptivo por fase aprobada, subir la rama y comprobar que el hash remoto coincide con el local. Evitar `master` porque su webhook puede iniciar un despliegue.

**Responsabilidades.** El editor gestiona contenido, traducciones y medios. El responsable del sitio configura identidad, menús y formularios. Consultar datos personales, exportarlos o eliminarlos requiere permisos específicos. El equipo técnico mantiene las integraciones, los secretos, los respaldos y el código.

<a id="fase-3"></a>
## Fase 3 · Cerrar la edición visual de páginas

**Estado actual.** Fase 3 verificada y cerrada en LocalWP (`libertarian-cms`) y Next.js local. La migración definitiva de las 22 páginas vigentes a bloques visuales queda asignada a la fase 8.

**Dónde revisar** · [Patrones y bloques](../wordpress/lf-headless/includes/page-patterns.php) · [Editor de campos](../wordpress/lf-headless/assets/page-editor.js) · [Lectura de páginas](../lib/wp-pages.ts) · [Detección de secciones](../lib/wp-page-content.ts) · [Prueba de WordPress](../wordpress/lf-headless/tests/phase-3-page-editor.php)

- [x] **3.1 · Validar los patrones.** Se diagnosticó la causa raíz del lienzo gris en Gutenberg (`edit-post-meta-boxes-main` expandido comprimía a `0px` `.editor-visual-editor`), se migraron ambos bloques (`lf/callout` y `lf/page-section`) a `apiVersion: 3`, se corrigió `<br />` en patrones y se verificaron sin errores visuales ni de consola el editor de WordPress y Next.js (`/es`, `/en`) en escritorio y móvil.
- [x] **3.2 · Completar los once tipos de página.** Cubiertos en ES y EN (Lotes A–D): `lf_page_data` y el conversor soportan las 11 claves de página, campos repetibles (añadir, duplicar, reordenar, guardar lista vacía) y preservación de contenido legal y bloques contiguos.
- [x] **3.3 · Completar los controles visuales.** Selector de destinos internos por página, URL externa validada (incluidas rutas internas seguras `/es/...`), selector de medios (`wp.media`) con texto alternativo, `columns` (`1|2|3`), `textAlign`, fondo, orden, visibilidad, mensajes de error junto al campo y alertas en Gutenberg por doble `H1`, saltos de jerarquía o imágenes sin `alt`.
- [x] **3.4 · Validar la conversión y la presentación.** El conversor de `lf_page_data` a `lf/page-section` + bloques nativos conserva los datos originales y bloques contiguos, advierte de bloques incompatibles antes de publicar, evita recaer al diseño anterior cuando una sección se oculta o vacía y superó las comprobaciones junto con restauración de revisiones en WordPress.

| Lote | Páginas por idioma | Comprobación específica |
|---|---|---|
| A | Inicio y Nosotros | Cambiar titular y cifras, reordenar Valores y revisar llamadas a la acción. |
| B | Servicios, Ensayos, Equipo y Recursos | Editar cabeceras sin duplicar listados. Comprobar destacados, fotos, orden, descargas y estados vacíos de la fase 4. |
| C | Contacto, Suscripción y Donar | Editar textos, conservar formularios operativos y añadir un método de donación con enlace seguro. |
| D | Privacidad y Términos | Conservar íntegros el cuerpo legal, los enlaces, los títulos y los bloques existentes. |

**Salida.** Comparar las 22 vistas con la referencia, guardar y volver a abrir los cambios de los lotes A y C, restaurar una revisión y comprobar que la versión pública vuelve al estado anterior. Registrar capturas del editor y del frontend. La migración definitiva de los datos vigentes corresponde a la fase 8.

**Reversión.** Volver a la plantilla anterior de la página afectada y recuperar su revisión. Conservar la versión original y la convertida para comparar la diferencia.

<a id="fase-5"></a>
## Fase 5 · Formularios, contactos y suscripciones

**Estado actual.** Fase 5 verificada y cerrada. WP Admin administra esquema, textos, orden, consentimiento, destinatarios verificados, plantillas, retención, reintentos y exportación CSV con control de permisos.

**Dónde revisar** · [Formularios WP](../wordpress/lf-headless/includes/forms.php) · [REST de WordPress](../wordpress/lf-headless/includes/rest-api.php) · [Esquema unificado](../lib/wp-forms.ts) · [Manejadores](../lib/wp-form-handlers.ts) · [Contacto](../components/ContactForm.tsx) · [Suscripción](../components/SubscribeForm.tsx)

- [x] **5.1 · Administrar ambos formularios.** Implementado en WP Admin (`Configurar formularios`) con bloqueo de campos esenciales, orden, opciones de servicio por idioma, consentimiento, mensajes, destinatarios verificados, plantillas permitidas, borrador/revisión y versión de formulario guardada con cada envío.
- [x] **5.2 · Unificar las reglas.** `lib/wp-forms.ts` y WP REST `/lf/v1/contact` + `/lf/v1/subscribe` aplican el mismo contrato publicado: rechazan campos desconocidos, deshabilitados o retirados y preservan los valores ingresados junto con errores accesibles y limitación de frecuencia.
- [x] **5.3 · Separar registro y notificación.** Se eliminó la confirmación falsa ante caída de WordPress y todo volcado de datos personales en `console.log`. Los envíos registran `_lf_idempotency_key` y `_lf_delivery_status` (`pending`, `sent`, `failed`, `blocked_unsubscribed`), detectan errores de Resend/Brevo sin duplicar registros ni correos y permiten reintento autorizado desde WP Admin.
- [x] **5.4 · Gestionar los registros privados.** Añadidos filtros por estado/entrega/idioma, búsqueda en metadatos, marcado de atención/baja duradera (`_lf_unsubscribed` conservado ante sincronizaciones antiguas), exportación CSV saneada restringida a `manage_options` y depuración por retención configurada.

| Prueba de salida | Resultado público | Resultado en WordPress |
|---|---|---|
| Datos inválidos o campo desconocido | Error localizado y entendible | Sin registro ni notificación. |
| WordPress sin conexión | Aviso de fallo, sin confirmación falsa | Al recuperar la conexión, un reintento válido deja un solo registro. |
| Proveedor de correo caído | Se confirma la recepción si se guardó | Registro único con notificación pendiente o fallida. |
| Doble clic o reintento tras perder la respuesta | Respuesta coherente | Un registro y ningún envío extra. |
| Baja seguida de sincronización antigua | Se conserva la baja | El contacto permanece inactivo. |
| Usuario sin permiso para exportar | Acceso rechazado | Sin descarga ni exposición de datos. |

**Reversión.** Recuperar la definición anterior de los formularios y pausar los reintentos. Conservar las solicitudes recibidas y el historial de bajas. Usar datos ficticios y proveedores simulados o destinatarios controlados durante las pruebas.

<a id="fase-6"></a>
## Fase 6 · Páginas dinámicas y traducciones

**Estado actual.** Fase 6 verificada y cerrada. WordPress y Next.js resuelven páginas jerárquicas bilingües sin añadir archivos, con redirecciones 301 en un solo salto, enlaces por ID y protección de traducciones humanas.

**Dónde revisar** · [Páginas dinámicas y redirecciones WP](../wordpress/lf-headless/includes/i18n-pages.php) · [Traductor](../wordpress/lf-headless/includes/translator.php) · [Resolvedor Next](../lib/wp-dynamic-pages.ts) · [Ruta catch-all](../app/%5Blocale%5D/%5B...slug%5D/page.tsx) · [Selector de idioma](../components/LocaleSwitcher.tsx)

- [x] **6.1 · Resolver páginas nuevas.** `app/[locale]/[...slug]/page.tsx` y `GET /wp-json/lf/v1/resolve-page` resuelven jerarquía padre/hija en ES y EN sin interferir con rutas fijas ni ensayos, validan colisiones antes de publicar y admiten selección directa desde menús de WP Admin (`lf_site_settings_get_menu`).
- [x] **6.2 · Conservar enlaces.** Resuelve enlaces internos por ID y traducción Polylang (`lf_resolve_internal_url` / `[lf-link]`), guarda historial de direcciones (`_lf_slug_history`) con redirecciones 301 sin bucles ni cadenas administrables en WP Admin (`Redirecciones`), devuelve 404 real y oculta idiomas sin traducción publicada en `LocaleSwitcher`.
- [x] **6.3 · Completar el ciclo bilingüe.** Extiende la vinculación e indicador `ES ↔ EN` y estado desactualizado a `post`, `page`, `lf_service`, `lf_team` y `lf_resource`; permite duplicar estructura para edición manual sin conexión y protege frente a sobrescritura automática toda traducción editada por una persona (`_lf_human_translated`).
- [x] **6.4 · Limitar la traducción asistida.** Protege bloques Gutenberg, HTML, URLs, enlaces cortos `[lf-link]` y variables `{var}` / `%s`, excluye los CPT privados (`lf_contact`, `lf_subscriber`), genera borradores por defecto salvo activación explícita en ajustes y conserva la edición manual cuando MyMemory no responde.

**Salida.** Crear una página hija en español y su equivalente en inglés con rutas distintas. Añadirla al menú, cambiar de idioma, renombrarla y comprobar que la dirección antigua lleva a la nueva en un solo salto. Retirar la traducción inglesa y comprobar el selector, el menú y la respuesta HTTP. Repetir una edición con el traductor desconectado.

**Reversión.** Desactivar la automatización, recuperar las relaciones y las rutas exportadas y conservar los borradores y las traducciones humanas.

<a id="fase-7"></a>
## Fase 7 · Vista previa, publicación, caché y SEO

**Estado actual.** Fase 7 verificada y cerrada. Las vistas previas usan enlaces HMAC de corta duración con aislamiento total, la revalidación cubre cambios/eliminaciones/medios/menús con reintento manual y la caída del CMS degrada de forma controlada.

**Dónde revisar** · [Firmas preview](../lib/wp-preview.ts) · [Resiliencia](../lib/wp-resilience.ts) · [SEO meta](../lib/wp-seo-meta.ts) · [Entrada a vista previa](../app/api/preview/route.ts) · [Salida](../app/api/exit-preview/route.ts) · [Webhook](../wordpress/lf-headless/includes/webhook.php) · [Revalidación](../app/api/revalidate/route.ts) · [Sitemap](../app/sitemap.ts) · [RSS](../app/rss.xml/route.ts)

- [x] **7.1 · Aislar las vistas previas.** `lf_sign_preview_token` y `verifySignedPreviewToken` validan firma HMAC-SHA256, expiración, tipo, idioma y destino relativo seguro para `post`, `page`, `lf_service`, `lf_team`, `lf_resource` y ajustes (`site-settings`/`form-settings`), destacando fichas de colección (`preview_highlight`), con `Cache-Control: private, no-store`, `robots: noindex`, sin incremento de vistas y revocación/salida limpias.
- [x] **7.2 · Actualizar todas las vistas afectadas.** `webhook.php` y `/api/revalidate` cubren publicación, programación, cambios de slug/URI (`oldSlug`/`oldPath`), retirada/eliminación, términos, medios, menús y ajustes; registran envíos y fallos en `lf_webhook_log` y ofrecen reintento autorizado en **Ajustes → LF Headless**.
- [x] **7.3 · Completar los metadatos.** `buildWpSeoMetadata` prioriza Yoast por nodo individual (conservando listados sin `seo` por compatibilidad con LocalWP) y usa la identidad global de WordPress como respaldo; `sitemap.xml` y `rss.xml` incluyen únicamente contenido público publicado.
- [x] **7.4 · Resolver caídas del CMS.** `withWpResilience` sirve la última instantánea pública válida dentro de la ventana acordada (`WP_STALE_WINDOW_MS`), responde con error 503 (`WpServiceUnavailableError` / `app/[locale]/error.tsx`) fuera de ventana y purga inmediatamente la copia al confirmarse una retirada o eliminación.

**Salida.** Abrir dos sesiones independientes. En la primera, previsualizar un cambio y salir de la vista previa. En la segunda, comprobar que el borrador nunca fue público. Publicar, programar, renombrar y retirar el contenido. Cronometrar el cambio en las vistas afectadas sin recompilar. Simular la pérdida de un webhook y recuperar la actualización desde el panel. Anotar el tiempo observado y compararlo con el objetivo acordado.

**Reversión.** Revocar enlaces de prueba, recuperar las reglas anteriores y renovar las cachés públicas. Repetir las comprobaciones de aislamiento y retirada.

<a id="fase-8"></a>
## Fase 8 · Migración local y retirada de dependencias editoriales

**Estado de partida.** El cargador de páginas todavía combina datos de WordPress con valores locales. El importador inicial dispone de `--dry-run`, pero esa rama enumera el contenido local y termina antes de consultar WordPress. Por sí sola no detecta ediciones posteriores, conflictos ni pérdidas.

**Dónde revisar** · [Importador inicial](../scripts/migrate-to-wp.ts) · [Carga de páginas](../lib/wp-pages.ts) · [Ensayos](../lib/essays.ts) · [Configuración de idioma](../i18n/request.ts) · [Campos heredados](../wordpress/lf-headless/includes/post-types.php) · [Matriz de origen](matriz-campos-fase-0.csv)

### Reglas para decidir qué conservar

| Situación | Acción |
|---|---|
| WordPress contiene una edición válida | Conservarla, aunque difiera del archivo local. |
| El editor dejó un valor o listado vacío deliberadamente | Respetar el vacío, sin reponer ejemplos. |
| Falta un campo y existe un valor local | Proponerlo al responsable y registrar su aprobación antes de importarlo. |
| Hay datos inválidos o dos versiones incompatibles | Marcar conflicto, mostrar una corrección asistida en WP Admin y aplazar la escritura de ese elemento. |
| El dato es un contacto, un suscriptor o un secreto | Excluirlo del lote editorial y de sus informes compartidos. |

### Ensayo en copia y aplicación local

- [ ] **8.1 · Respaldar y simular.** Crear una copia actual y respaldar base de datos, medios, ajustes y versión del plugin. Pausar las ediciones en la copia. Comparar por idioma y campo WordPress, metadatos heredados, mensajes, textos incrustados y medios. Clasificar cada operación como crear, actualizar, conservar, conflicto u omitir.
- [ ] **8.2 · Resolver diferencias.** Aplicar las reglas de la tabla, distinguir ausencia de vacío intencional y corregir JSON inválido mediante controles asistidos. Obtener aprobación de los valores que falten. Impedir que el proceso publique contenido de demostración.
- [ ] **8.3 · Convertir en la copia.** Migrar páginas a bloques, opciones a sus paneles y enlaces a referencias estables. Mantener IDs, revisiones, direcciones, fechas, autores, vistas, términos, SEO, medios y relaciones de Polylang. Pausar traducciones, notificaciones y webhooks durante el lote y restaurar su estado incluso en caso de error.
- [ ] **8.4 · Conciliar y repetir.** Guardar un registro privado de correspondencias, versiones, errores y decisiones. Comparar cantidades, URLs, archivos, relaciones y representación de cada idioma. Ejecutar el proceso una segunda vez y comprobar cero cambios inesperados y cero duplicados.
- [ ] **8.5 · Pasar a lectura editorial exclusiva de WordPress.** Tras aprobar la comparación en la copia, retirar el editor JSON, la mezcla de textos con `messages/*` y los ejemplos públicos. Desactivar la ejecución accidental del importador inicial. Conservar únicamente recursos técnicos indispensables para arranque o fallos extremos, documentando cada excepción. Mantener una copia privada recuperable.
- [ ] **8.6 · Aplicar al LocalWP principal.** Solo tras el ensayo satisfactorio, pausar ediciones en el sitio principal, realizar un respaldo nuevo y comparar los cambios posteriores a la copia. Resolverlos con el editor, ejecutar la misma migración sobre los datos vigentes y repetir el inventario. Excluir registros sintéticos y reabrir la edición tras verificar el resultado.

**Salida.** Cero conflictos pendientes, cero pérdidas y cero publicaciones duplicadas. Al vaciar contenido en la copia, Next.js muestra el estado vacío previsto. Demostrar que la persona editora puede corregir, guardar y recuperar datos sin abrir JSON. Documentar una restauración probada, con la versión de código asociada.

**Reversión.** Detener escrituras, restaurar base, medios y código compatibles, comparar los cambios posteriores al respaldo y reconciliarlos antes de reabrir la edición. Conservar las solicitudes privadas recibidas durante el período.

<a id="fase-9"></a>
## Fase 9 · Pruebas integrales en local

**Estado de partida.** La fase 0 documentó 78 capturas de referencia, correspondientes a 13 vistas, dos idiomas y tres anchos. La fase 4 añadió pruebas de volumen y paginación. La evaluación final debe repetirse sobre los datos migrados. Los resultados históricos no acreditan por sí solos esta fase.

**Dónde revisar** · [Referencia visual y respaldo](inventario-fase-0.md) · [Pruebas de Next.js](../tests/) · [Pruebas del plugin](../wordpress/lf-headless/tests/) · [Matriz de campos](matriz-campos-fase-0.csv)

- [ ] **9.1 · Automatizar regresiones.** Cubrir conversión, contratos REST y GraphQL, permisos, validación, vacíos, rutas, filtros, paginación, vistas previas y revalidación. Usar datos sintéticos identificables y limpiar únicamente los creados para la prueba.
- [ ] **9.2 · Probar uso y accesibilidad.** Recorrer toda la matriz en ES y EN a 375, 768 y 1440 px. Probar teclado, lector de pantalla, foco, contraste, zoom, textos alternativos, traducciones largas, errores y movimiento reducido. Volver a comprobar el contraste dorado/gris, el nombre accesible del filtro y el título localizado de la página 404 señalados en la fase 0.
- [ ] **9.3 · Comparar diseño y rendimiento.** Repetir las 78 capturas de referencia e incluir las páginas nuevas y los estados añadidos. Revisar cambios visuales, consultas al CMS, carga, estabilidad de la página y tiempo hasta que se refleja una publicación. Si falta una métrica inicial, registrarla como nueva medición y evitar atribuirle una mejora sin comparación.
- [ ] **9.4 · Verificar privacidad y recuperación.** Probar sesión anónima, editor y responsable con y sin permisos privados. Revisar acceso a borradores, enlaces inválidos, separación de idiomas, saneamiento y registros privados. Ensayar desconexión, reintento sin duplicados y restauración de datos.
- [ ] **9.5 · Verificar la independencia editorial.** Buscar textos, imágenes, correos, destinos, redes y mensajes fijos en componentes, rutas, traducciones y metadatos. Contrastar cada coincidencia con el navegador y la matriz. Migrar lo editorial y justificar lo técnico. Asignar a cada fila su evidencia de edición y resultado público.

### Casos de aceptación local

| Caso | Acción | Evidencia exigida |
|---|---|---|
| Identidad y navegación | Modificar logotipo, menú, enlaces del pie y versión móvil en un idioma. | Cambio visible en ese idioma sin alterar la otra versión ni romper la navegación por teclado. |
| Edición y revisión | Modificar Inicio y Nosotros, ocultar una sección y restaurar una revisión. | Capturas antes, después y tras restaurar. El contenido legal permanece íntegro. |
| Publicaciones y colecciones | Repetir con 101 entradas y 51 elementos por colección e idioma. Combinar filtros, destacar un artículo, cambiar autor, sustituir un PDF de prueba y vaciar una colección. | Sin pérdidas ni duplicados. Descarga correcta, enlace externo recuperable, vacío localizado y límite RSS respetado. |
| Formularios | Cambiar un mensaje y un campo desde WP Admin. Repetir la tabla de la fase 5. | Mensajes correctos, persistencia privada, baja respetada y registros técnicos sin datos personales. |
| Rutas e idiomas | Crear una campaña bilingüe, añadirla al menú, cambiar la URL y retirar una traducción. | Enlaces, redirección, selector, 404, metadatos y sitemap coherentes. |
| Vista previa y caché | Usar dos sesiones, publicar, programar y retirar. Interrumpir el webhook y reintentarlo. | Borrador aislado, sin incremento de vistas. Tiempos medidos y actualización recuperada. |
| Recuperación | Desconectar el CMS en la copia, restaurar y repetir la migración. | Última versión válida o 503 según la política, sin muestras ni resurrección de contenido retirado. Segunda ejecución sin diferencias inesperadas. |

### Controles reproducibles

Desde la raíz del repositorio, con las dependencias instaladas, ejecutar por separado y conservar el resultado de cada comando.

```powershell
pnpm test
pnpm exec tsc --noEmit
pnpm lint
pnpm build
```

Para el recorrido interactivo, iniciar LocalWP y ejecutar `pnpm dev --hostname localhost`. Abrir [Inicio ES](http://localhost:3000/es) e [Inicio EN](http://localhost:3000/en). En las pruebas locales anteriores, usar `localhost` evitó una redirección repetida al resolver rutas inglesas.

Para las pruebas del plugin, usar PHP de LocalWP con su configuración y `LF_WP_BOOTSTRAP` apuntando al `wp-load.php` del sitio de ensayo compatible. Verificar el dominio y las protecciones de cada script antes de ejecutarlo. La prueba de fase 4 necesita crear y eliminar su base temporal.

```powershell
php wordpress/lf-headless/tests/phase-1-security.php
php wordpress/lf-headless/tests/phase-2-site-settings.php
php wordpress/lf-headless/tests/phase-3-page-editor.php
php wordpress/lf-headless/tests/phase-4-collections.php
```

Estas son las pruebas disponibles en el punto de partida. Incorporar las de las fases nuevas conforme se implementen y registrar por separado los recorridos manuales, incluidos teclado y lector de pantalla.

**Salida.** Completar el recorrido de campaña, navegación, ensayo destacado, PDF, mensaje de formulario y restauración usando exclusivamente WP Admin para editar. Confirmar el resultado en una ventana privada sin modificar archivos ni recompilar. Todas las pruebas críticas deben pasar y cada dato de la matriz debe tener una comprobación visible o una excepción técnica justificada.

**Si algo falla.** Reabrir la fase responsable, corregir el problema y repetir tanto el caso fallido como las pruebas de las superficies afectadas. El cierre de esta fase acredita la verificación local.

## Registro de cierre por fase

Copiar esta ficha al documentar cada cierre. Usar referencias a evidencias anonimizadas. Mantener fuera de Git los respaldos y datos privados.

| Dato | Qué registrar |
|---|---|
| Fase y alcance | Número, tareas cerradas, idiomas, páginas y filas de la matriz. |
| Entorno | Fecha, versión del plugin, rama y versión de los datos de prueba. |
| Comprobaciones | Pasos, resultado esperado, resultado observado, comandos y capturas. |
| Reversión | Respaldo utilizado, pasos probados y resultado de restaurar. |
| Incidencias | Fallos corregidos, casos repetidos y cualquier verificación aún pendiente. |
| Cierre | Commit, rama remota y confirmación de que ambos apuntan al mismo cambio. |
