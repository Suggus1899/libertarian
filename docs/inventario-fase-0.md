# Inventario y respaldo · Fase 0

**Corte local:** 18 de diciembre de 2026. **Código base:** master, d14f516 al iniciar la revisión. **Resultado:** los criterios de inventario, respaldo, restauración y verificación local se completaron. Las brechas quedan registradas para las fases siguientes.

Se revisó LocalWP activo, WordPress vía REST y WPGraphQL, las 13 rutas probadas por idioma y el repositorio. No se editaron publicaciones, páginas o ajustes. No se enviaron formularios, correos, altas ni traducciones.

## CMS observado

| Área | Resultado |
|---|---|
| LocalWP | libertarian-cms, libertarian-cms.local |
| Versiones | WordPress 7.2; PHP 8.2.29; MySQL 8.4.0; Nginx 1.26.1; WPGraphQL 2.31.0; Polylang 3.9.3; LF Headless 1.0.0 |
| REST health | 200, con WPGraphQL, Polylang e idiomas es/en activos |
| Entradas publicadas | 4 por idioma, con slugs ES/EN |
| Páginas publicadas | 11 por idioma, cada una con lf_page_key y lf_page_data legible como JSON |
| Servicios | 5 por idioma en lf_service |
| Equipo | 4 por idioma en lf_team, 0 fotos destacadas |
| Recursos | 3 por idioma en lf_resource, 0 archivos vinculados |
| Medios | La carpeta wp-content/uploads está vacía |
| Next a WordPress | /api/essays?locale=es y en respondieron 200 y listaron los cuatro slugs de WP |

El Inicio guarda metadatos, hero, atributos, presentación y CTA en lf_page_data. Las restantes páginas guardan sus secciones en ese metadato. Las 22 estructuras se parsearon. La [matriz de campos](matriz-campos-fase-0.csv) detalla 214 rutas de datos por idioma, 22 mapas de lf_page_data y los valores públicos detectados en código. La matriz conserva rutas y fuentes sin duplicar textos ni datos personales.

Las consultas actuales limitan publicaciones a 100 y páginas/colecciones a 50. El corpus actual cabe, pero no hay paginación comprobada.

## Brechas principales detectadas

| Superficie | Estado observado | Fase prevista |
|---|---|---|
| Menús y pie | Etiquetas localizadas, rutas fijas, tres links sociales con destino # y correo fijo en componentes | 2 |
| Páginas | lf_page_data requiere edición en JSON | 3 |
| Posts/CPT | Los datos principales ya viven en WP; continúan fallbacks locales | 4 y 8 |
| Formularios | Validación/rate limit/proveedores están en código; los envíos no se probaron | 5 |
| Rutas e idiomas | Polylang tiene ES/EN, Next conserva el mapa de slugs en código | 6 |
| Preview/ISR/SEO | Hay implementación local. El token válido activó Draft Mode y la página devolvió 200 con el aviso de vista previa para un post publicado. No se probó un borrador no publicado ni se publicó contenido | 7 |
| Apariencia | Tokens y tipografía dependen de CSS/Next. Gotham está en archivos locales y no encontré su licencia/origen en el repo | 2. No ofrecer selector de fuentes sin derechos verificados |
| Datos reales | Equipo sin fotos, recursos sin PDF | 10 |

## Visual y rutas

Se guardaron 78 capturas, 13 rutas por idioma a 375, 768 y 1440 px, incluyendo los detalles de ensayo y 404. La galería local está en `C:\Users\PC\.codex\visualizations\2026\12\17\01a28288-e5bc-75e1-9916-b27aec271b87\livewp\index.html` y no se incluye en el repositorio.

- Las rutas existentes y los detalles de ensayo respondieron 200. Las dos URL de prueba inexistentes devolvieron 404.
- No se observó desbordamiento horizontal, error JavaScript ni imagen rota en las páginas probadas. El CMS no tiene archivos de medios con que comprobar las imágenes reales.
- axe-core detectó contraste insuficiente en textos dorados/grises en las rutas españolas, y el listado de ensayos inglés. El filtro del listado carece de nombre accesible. Las páginas 404 en ambos idiomas carecen de título de documento localizado. Esto no es certificación WCAG.
- No se probaron recorridos completos de teclado/lector. No se enviaron formularios. Los Lighthouse históricos no se repitieron.

### Contadores

El dump se creó antes de probar los detalles. Luego se restauró en una base temporal y se compararon los ocho contadores _lf_views con la base actual. Coincidieron exactamente. El artículo inglés que ya tenía una vista conservó ese valor. La revisión no modificó vistas ni otro contenido.

## Respaldo y restauración

- SQL: %LOCALAPPDATA%/LibertarianForum/backups/phase-0-2026-12-18/libertarian-cms.sql, fuera del repositorio.
- SHA-256: 4f1b22ae7c813dde915188e7891e762db1a009a43b52a76d7b051725f073a170. Tamaño 1,389,462 bytes; 18 tablas.
- Los permisos del directorio quedaron restringidos a la cuenta local, SYSTEM y Administradores. El dump debe mantenerse privado, pues la base puede contener contactos y opciones internas.
- La importación en esquema aislado reprodujo los recuentos exactos de filas por tabla y los conteos de posts por tipo/estado. El esquema temporal se eliminó después. No se hizo backup de uploads porque no hay archivos.
- El archivo SQL no se agregó ni se subió. Se eliminó el archivo temporal de credenciales MySQL.

## Controles ejecutados

| Control | Resultado |
|---|---|
| pnpm lint | Correcto |
| pnpm exec tsc --noEmit | Correcto |
| pnpm build | Correcto, 13 rutas estáticas. La REST de escritura apuntó a un puerto local cerrado durante el build para no alterar métricas |
| php -l | Correcto en los 5 archivos PHP del plugin |
| GraphQL bilingüe | Correcto, 4 publicaciones en cada idioma |
| Draft Mode | Correcto, el endpoint respondió 307, estableció la cookie y la ruta de destino devolvió 200 con el aviso de vista previa. Solo se usó un post publicado, sin mutar el CMS |
| Restauración SQL | Correcta, conteos exactos y esquema de prueba eliminado |

## Límites y evidencia

- No inicié sesión en WP Admin. Permisos efectivos y facilidad de uso se verifican en Fase 1.
- No probé los envíos de formularios ni correos reales.
- No hay un borrador no publicado para comprobar la lectura privada de Draft Mode. El smoke test usó un post publicado y verificó el flujo de cookie y renderizado.
- Gotham no tiene licencia/origen documentados en el repo. Mantener la verificación pendiente antes de añadir opciones.
- No se modificó el VPS, DNS o webhook.
- El servidor MCP de Codebase Memory no estuvo disponible en esta sesión y el CLI local no pudo crear su endpoint seguro por permisos DACL del perfil de Windows. Se usaron búsquedas y lecturas directas, pruebas locales y un grafo temporal de Graphify con 719 nodos y 1,245 relaciones. Las relaciones relevantes se corroboraron en archivos fuente.

## Cierre de fase

Inventario, matriz trazable, capturas, respaldo, restauración, pruebas locales de lint/build y comparación de contadores completados. La siguiente fase puede comenzar tras revisar y publicar el commit de este corte.
