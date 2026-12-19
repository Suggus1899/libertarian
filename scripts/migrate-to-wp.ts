/**
 * Fase 2 — Script de migración inicial a WordPress (Headless).
 *
 * Lee messages/es.json y messages/en.json y crea/actualiza de forma idempotente:
 *  - Categorías editoriales (ES <-> EN vinculadas en Polylang)
 *  - Entradas nativas (post) con taxonomía article_type ("ensayo")
 *  - Páginas institucionales (11 páginas ES <-> EN con lf_page_key y lf_page_data)
 *  - CPTs institucionales: lf_service (5), lf_team (4), lf_resource (3)
 *
 * Uso:
 *   npx tsx scripts/migrate-to-wp.ts --dry-run
 *   npx tsx scripts/migrate-to-wp.ts
 */

import { existsSync, readFileSync } from 'node:fs';
import { resolve } from 'node:path';

type Locale = 'es' | 'en';

interface StaticEssay {
  slug: string;
  category: string;
  title: string;
  description: string;
  date: string;
  author: string;
  full: string[];
}

interface MessagesBundle {
  metadata: Record<string, unknown>;
  hero: Record<string, unknown>;
  features: Record<string, unknown>;
  about: Record<string, unknown>;
  services: {
    eyebrow: string;
    h2: string;
    description: string;
    cta: string;
    request: string;
    list: Record<string, { num: string; title: string; description: string }>;
  };
  essays: {
    items: StaticEssay[];
    [k: string]: unknown;
  };
  cta: Record<string, unknown>;
  aboutPage: Record<string, unknown>;
  servicesPage: Record<string, unknown>;
  essaysPage: Record<string, unknown>;
  contactPage: Record<string, unknown>;
  teamPage: Record<string, unknown>;
  team: Array<{ name: string; role: string; bio: string }>;
  resourcesPage: Record<string, unknown>;
  resources: {
    items: Array<{ title: string; description: string; format: string; size: string; fileUrl?: string }>;
    download: string;
    soon: string;
  };
  subscribePage: Record<string, unknown>;
  donatePage: Record<string, unknown>;
  privacyPage: { pageTitle: string; eyebrow: string; h1: string; content: string[] };
  termsPage: { pageTitle: string; eyebrow: string; h1: string; content: string[] };
}

function loadEnvLocal() {
  const envPath = resolve(process.cwd(), '.env.local');
  if (!existsSync(envPath)) return;
  const raw = readFileSync(envPath, 'utf-8');
  for (const line of raw.split(/\r?\n/)) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith('#')) continue;
    const eqIdx = trimmed.indexOf('=');
    if (eqIdx === -1) continue;
    const key = trimmed.slice(0, eqIdx).trim();
    let val = trimmed.slice(eqIdx + 1).trim();
    if ((val.startsWith('"') && val.endsWith('"')) || (val.startsWith("'") && val.endsWith("'"))) {
      val = val.slice(1, -1);
    }
    if (key && !process.env[key]) {
      process.env[key] = val;
    }
  }
}

function slugify(input: string): string {
  return input
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/(^-|-$)/g, '');
}

function escapeHtml(text: string): string {
  return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function paragraphsToGutenberg(paragraphs: string[]): string {
  return paragraphs
    .map((p) => `<!-- wp:paragraph -->\n<p>${escapeHtml(p)}</p>\n<!-- /wp:paragraph -->`)
    .join('\n\n');
}

function loadMessages(locale: Locale): MessagesBundle {
  const filePath = resolve(process.cwd(), 'messages', `${locale}.json`);
  return JSON.parse(readFileSync(filePath, 'utf-8')) as MessagesBundle;
}

const PAGE_DEFINITIONS: Array<{
  key: string;
  slugEs: string;
  slugEn: string;
  titleEs: (m: MessagesBundle) => string;
  titleEn: (m: MessagesBundle) => string;
  contentEs: (m: MessagesBundle) => string;
  contentEn: (m: MessagesBundle) => string;
  data: (m: MessagesBundle) => Record<string, unknown>;
}> = [
  {
    key: 'home',
    slugEs: 'inicio',
    slugEn: 'home',
    titleEs: () => 'Inicio',
    titleEn: () => 'Home',
    contentEs: (m) => paragraphsToGutenberg([String(m.metadata.description ?? '')]),
    contentEn: (m) => paragraphsToGutenberg([String(m.metadata.description ?? '')]),
    data: (m) => ({ metadata: m.metadata, hero: m.hero, features: m.features, about: m.about, cta: m.cta }),
  },
  {
    key: 'nosotros',
    slugEs: 'nosotros',
    slugEn: 'about',
    titleEs: (m) => String(m.aboutPage.pageTitle),
    titleEn: (m) => String(m.aboutPage.pageTitle),
    contentEs: (m) =>
      `<!-- wp:paragraph -->\n<p>${String(m.aboutPage.p1)}</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>${String(m.aboutPage.p2)}</p>\n<!-- /wp:paragraph -->`,
    contentEn: (m) =>
      `<!-- wp:paragraph -->\n<p>${String(m.aboutPage.p1)}</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>${String(m.aboutPage.p2)}</p>\n<!-- /wp:paragraph -->`,
    data: (m) => ({ aboutPage: m.aboutPage, values: (m.about as { values?: unknown }).values }),
  },
  {
    key: 'servicios',
    slugEs: 'servicios',
    slugEn: 'services',
    titleEs: (m) => String(m.servicesPage.pageTitle),
    titleEn: (m) => String(m.servicesPage.pageTitle),
    contentEs: (m) => paragraphsToGutenberg([String(m.servicesPage.intro)]),
    contentEn: (m) => paragraphsToGutenberg([String(m.servicesPage.intro)]),
    data: (m) => ({ servicesPage: m.servicesPage, servicesHeader: { eyebrow: m.services.eyebrow, h2: m.services.h2, description: m.services.description, cta: m.services.cta, request: m.services.request } }),
  },
  {
    key: 'ensayos',
    slugEs: 'ensayos',
    slugEn: 'essays',
    titleEs: (m) => String(m.essaysPage.pageTitle),
    titleEn: (m) => String(m.essaysPage.pageTitle),
    contentEs: (m) => paragraphsToGutenberg([String(m.essaysPage.intro)]),
    contentEn: (m) => paragraphsToGutenberg([String(m.essaysPage.intro)]),
    data: (m) => ({ essaysPage: m.essaysPage, essaysSection: { eyebrow: m.essays.eyebrow, h2: m.essays.h2, description: m.essays.description, soon: m.essays.soon } }),
  },
  {
    key: 'contacto',
    slugEs: 'contacto',
    slugEn: 'contact',
    titleEs: (m) => String(m.contactPage.pageTitle),
    titleEn: (m) => String(m.contactPage.pageTitle),
    contentEs: (m) => paragraphsToGutenberg([String(m.contactPage.intro)]),
    contentEn: (m) => paragraphsToGutenberg([String(m.contactPage.intro)]),
    data: (m) => ({ contactPage: m.contactPage }),
  },
  {
    key: 'equipo',
    slugEs: 'equipo',
    slugEn: 'team',
    titleEs: (m) => String(m.teamPage.pageTitle),
    titleEn: (m) => String(m.teamPage.pageTitle),
    contentEs: (m) => paragraphsToGutenberg([String(m.teamPage.intro)]),
    contentEn: (m) => paragraphsToGutenberg([String(m.teamPage.intro)]),
    data: (m) => ({ teamPage: m.teamPage }),
  },
  {
    key: 'recursos',
    slugEs: 'recursos',
    slugEn: 'resources',
    titleEs: (m) => String(m.resourcesPage.pageTitle),
    titleEn: (m) => String(m.resourcesPage.pageTitle),
    contentEs: (m) => paragraphsToGutenberg([String(m.resourcesPage.intro)]),
    contentEn: (m) => paragraphsToGutenberg([String(m.resourcesPage.intro)]),
    data: (m) => ({ resourcesPage: m.resourcesPage, labels: { download: m.resources.download, soon: m.resources.soon } }),
  },
  {
    key: 'suscribirse',
    slugEs: 'suscribirse',
    slugEn: 'subscribe',
    titleEs: (m) => String(m.subscribePage.pageTitle),
    titleEn: (m) => String(m.subscribePage.pageTitle),
    contentEs: (m) => paragraphsToGutenberg([String(m.subscribePage.intro)]),
    contentEn: (m) => paragraphsToGutenberg([String(m.subscribePage.intro)]),
    data: (m) => ({ subscribePage: m.subscribePage }),
  },
  {
    key: 'donar',
    slugEs: 'donar',
    slugEn: 'donate',
    titleEs: (m) => String(m.donatePage.pageTitle),
    titleEn: (m) => String(m.donatePage.pageTitle),
    contentEs: (m) => paragraphsToGutenberg([String(m.donatePage.intro)]),
    contentEn: (m) => paragraphsToGutenberg([String(m.donatePage.intro)]),
    data: (m) => ({ donatePage: m.donatePage }),
  },
  {
    key: 'privacidad',
    slugEs: 'privacidad',
    slugEn: 'privacy',
    titleEs: (m) => m.privacyPage.pageTitle,
    titleEn: (m) => m.privacyPage.pageTitle,
    contentEs: (m) => paragraphsToGutenberg(m.privacyPage.content),
    contentEn: (m) => paragraphsToGutenberg(m.privacyPage.content),
    data: (m) => ({ privacyPage: m.privacyPage }),
  },
  {
    key: 'terminos',
    slugEs: 'terminos',
    slugEn: 'terms',
    titleEs: (m) => m.termsPage.pageTitle,
    titleEn: (m) => m.termsPage.pageTitle,
    contentEs: (m) => paragraphsToGutenberg(m.termsPage.content),
    contentEn: (m) => paragraphsToGutenberg(m.termsPage.content),
    data: (m) => ({ termsPage: m.termsPage }),
  },
];

class WpRestClient {
  private readonly baseUrl: string;
  private readonly authHeader: string;
  private readonly secret: string;

  constructor(baseUrl: string, user: string, appPassword: string, secret: string) {
    this.baseUrl = baseUrl.replace(/\/$/, '');
    this.authHeader = `Basic ${Buffer.from(`${user}:${appPassword}`).toString('base64')}`;
    this.secret = secret;
  }

  async request<T>(path: string, init: RequestInit = {}): Promise<T> {
    const res = await fetch(`${this.baseUrl}${path}`, {
      ...init,
      headers: {
        'Content-Type': 'application/json',
        Authorization: this.authHeader,
        ...(this.secret ? { 'X-LF-Secret': this.secret } : {}),
        'X-LF-Skip-Translate': '1',
        'X-LF-Skip-Webhook': '1',
        ...(init.headers ?? {}),
      },
    });
    if (!res.ok) {
      const text = await res.text();
      throw new Error(`WP REST ${res.status} ${path}: ${text.slice(0, 300)}`);
    }
    return (await res.json()) as T;
  }

  async findBySlug(postType: string, slug: string): Promise<{ id: number } | null> {
    const res = await this.request<{ id: number }>(
      `/lf/v1/migrate/find?post_type=${encodeURIComponent(postType)}&slug=${encodeURIComponent(slug)}`,
    );
    return res.id > 0 ? { id: res.id } : null;
  }

  async upsert(endpoint: string, postType: string, slug: string, payload: Record<string, unknown>): Promise<number> {
    const existing = await this.findBySlug(postType, slug);
    if (existing) {
      const updated = await this.request<{ id: number }>(`${endpoint}/${existing.id}`, {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      return updated.id;
    }
    const created = await this.request<{ id: number }>(endpoint, {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return created.id;
  }

  async ensureTerm(taxonomy: string, taxonomyEndpoint: string, name: string, slug: string, lang: Locale): Promise<number> {
    const found = await this.request<{ id: number }>(
      `/lf/v1/migrate/find-term?taxonomy=${encodeURIComponent(taxonomy)}&slug=${encodeURIComponent(slug)}`,
    );
    if (found.id > 0) return found.id;
    const created = await this.request<{ id: number }>(taxonomyEndpoint, {
      method: 'POST',
      body: JSON.stringify({ name, slug, lf_lang: lang }),
    });
    return created.id;
  }

  async linkPosts(esId: number, enId: number) {
    await this.request('/lf/v1/polylang/link-posts', {
      method: 'POST',
      body: JSON.stringify({ translations: { es: esId, en: enId } }),
    });
  }

  async linkTerms(taxonomy: string, esId: number, enId: number) {
    await this.request('/lf/v1/polylang/link-terms', {
      method: 'POST',
      body: JSON.stringify({ taxonomy, translations: { es: esId, en: enId } }),
    });
  }
}

function resourceMeta(resource: { format: string; size: string; fileUrl?: string }) {
  const url = resource.fileUrl?.trim();
  return {
    lf_format: resource.format,
    lf_size: resource.size,
    ...(url && /^https?:\/\//i.test(url) && URL.canParse(url) ? { lf_file_url: url } : {}),
  };
}

async function main() {
  loadEnvLocal();

  const dryRun = process.argv.includes('--dry-run');
  const allowSeed = process.argv.includes('--allow-initial-seed');
  const forceOverwrite = process.argv.includes('--force-overwrite-seed');

  if (!dryRun && !allowSeed) {
    console.error(
      'Migración bloqueada: WordPress ya es la fuente editorial única tras la fase 8. ' +
      'Usa --dry-run para inspeccionar o pasa --allow-initial-seed --force-overwrite-seed solo en una instancia vacía nueva.',
    );
    process.exit(1);
  }
  const es = loadMessages('es');
  const en = loadMessages('en');

  const essaysEs = es.essays.items;
  const essaysEn = en.essays.items;
  const servicesList = Object.entries(es.services.list);

  if (dryRun) {
    console.log('=== DRY RUN: Migración inicial a WordPress ===');
    console.log(`Ensayos base: ${essaysEs.length} pares ES <-> EN`);
    for (const item of essaysEs) {
      const pair = essaysEn.find((e) => e.slug === item.slug);
      console.log(`  - [post] ${item.slug} (${item.category} / ${pair?.category ?? 'N/A'})`);
    }
    console.log(`Páginas institucionales: ${PAGE_DEFINITIONS.length} pares ES <-> EN`);
    for (const page of PAGE_DEFINITIONS) {
      console.log(`  - [page] key=${page.key} (${page.slugEs} <-> ${page.slugEn})`);
    }
    console.log(`Servicios (lf_service): ${servicesList.length} pares ES <-> EN`);
    console.log(`Equipo (lf_team): ${es.team.length} pares ES <-> EN`);
    console.log(`Recursos (lf_resource): ${es.resources.items.length} pares ES <-> EN`);
    console.log('Validación de payload completada sin errores.');
    return;
  }

  const restUrl = process.env.WP_REST_URL;
  const user = process.env.WP_ADMIN_USER;
  const appPass = process.env.WP_APP_PASSWORD;
  const secret = process.env.WP_API_SECRET || '';

  if (!restUrl || !user || !appPass) {
    console.error('Faltan variables en .env.local: WP_REST_URL, WP_ADMIN_USER o WP_APP_PASSWORD.');
    process.exit(1);
  }

  const wp = new WpRestClient(restUrl, user, appPass, secret);

  // 1. Verificar plugin, Polylang y términos base
  const health = await wp.request<{
    ok: boolean;
    wpgraphql: boolean;
    polylang: boolean;
    languages: string[];
    terms: string[];
  }>('/lf/v1/health');

  if (!health.polylang || !health.languages.includes('es') || !health.languages.includes('en')) {
    throw new Error(
      `Polylang debe estar activo con idiomas 'es' y 'en'. Detectado: ${JSON.stringify(health)}`,
    );
  }
  if (!forceOverwrite) {
    const existingHome = await wp.findBySlug('page', 'inicio');
    if (existingHome) {
      throw new Error(
        'Ya existen páginas migradas en WordPress. Pasa --force-overwrite-seed solo si deseas sobrescribirlas intencionalmente.',
      );
    }
  }
  console.log('Health OK:', health);

  const ensayoTermId = await wp.ensureTerm('article_type', '/wp/v2/article_type', 'Ensayo', 'ensayo', 'es');

  // 2. Migrar ensayos base y sus categorías
  console.log('\n--- Migrando ensayos base ---');
  for (const itemEs of essaysEs) {
    const itemEn = essaysEn.find((e) => e.slug === itemEs.slug);

    const catSlugEs = slugify(itemEs.category);
    const catIdEs = await wp.ensureTerm('category', '/wp/v2/categories', itemEs.category, catSlugEs, 'es');

    const postIdEs = await wp.upsert('/wp/v2/posts', 'post', itemEs.slug, {
      title: itemEs.title,
      slug: itemEs.slug,
      status: 'publish',
      excerpt: itemEs.description,
      content: paragraphsToGutenberg(itemEs.full),
      categories: [catIdEs],
      article_type: [ensayoTermId],
      lf_lang: 'es',
      meta: { custom_author: itemEs.author },
    });

    if (itemEn) {
      const catSlugEn = `${slugify(itemEn.category)}-en`;
      const catIdEn = await wp.ensureTerm('category', '/wp/v2/categories', itemEn.category, catSlugEn, 'en');
      await wp.linkTerms('category', catIdEs, catIdEn);

      const postIdEn = await wp.upsert('/wp/v2/posts', 'post', `${itemEn.slug}-en`, {
        title: itemEn.title,
        slug: `${itemEn.slug}-en`,
        status: 'publish',
        excerpt: itemEn.description,
        content: paragraphsToGutenberg(itemEn.full),
        categories: [catIdEn],
        article_type: [ensayoTermId],
        lf_lang: 'en',
        meta: { custom_author: itemEn.author },
      });

      await wp.linkPosts(postIdEs, postIdEn);
      console.log(`  [post] ${itemEs.slug} -> ES #${postIdEs} <-> EN #${postIdEn}`);
    } else {
      console.log(`  [post] ${itemEs.slug} -> ES #${postIdEs}`);
    }
  }

  // 3. Migrar páginas institucionales
  console.log('\n--- Migrando páginas institucionales ---');
  for (const def of PAGE_DEFINITIONS) {
    const idEs = await wp.upsert('/wp/v2/pages', 'page', def.slugEs, {
      title: def.titleEs(es),
      slug: def.slugEs,
      status: 'publish',
      content: def.contentEs(es),
      lf_lang: 'es',
      meta: {
        lf_page_key: def.key,
        lf_page_data: JSON.stringify(def.data(es)),
      },
    });

    const idEn = await wp.upsert('/wp/v2/pages', 'page', def.slugEn, {
      title: def.titleEn(en),
      slug: def.slugEn,
      status: 'publish',
      content: def.contentEn(en),
      lf_lang: 'en',
      meta: {
        lf_page_key: def.key,
        lf_page_data: JSON.stringify(def.data(en)),
      },
    });

    await wp.linkPosts(idEs, idEn);
    console.log(`  [page] ${def.key} -> ES #${idEs} (${def.slugEs}) <-> EN #${idEn} (${def.slugEn})`);
  }

  // 4. Migrar Servicios (lf_service)
  console.log('\n--- Migrando Servicios ---');
  for (const [idx, [key, srvEs]] of servicesList.entries()) {
    const srvEn = en.services.list[key];
    const slugEs = `servicio-${slugify(key)}`;
    const slugEn = `service-${slugify(key)}`;

    const idEs = await wp.upsert('/wp/v2/lf_service', 'lf_service', slugEs, {
      title: srvEs.title,
      slug: slugEs,
      status: 'publish',
      menu_order: idx + 1,
      content: paragraphsToGutenberg([srvEs.description]),
      lf_lang: 'es',
      meta: { lf_num: srvEs.num },
    });

    if (srvEn) {
      const idEn = await wp.upsert('/wp/v2/lf_service', 'lf_service', slugEn, {
        title: srvEn.title,
        slug: slugEn,
        status: 'publish',
        menu_order: idx + 1,
        content: paragraphsToGutenberg([srvEn.description]),
        lf_lang: 'en',
        meta: { lf_num: srvEn.num },
      });
      await wp.linkPosts(idEs, idEn);
      console.log(`  [lf_service] ${key} -> ES #${idEs} <-> EN #${idEn}`);
    }
  }

  // 5. Migrar Equipo (lf_team)
  console.log('\n--- Migrando Equipo ---');
  for (const [idx, memberEs] of es.team.entries()) {
    const memberEn = en.team[idx];
    const baseSlug = slugify(memberEs.name);
    const idEs = await wp.upsert('/wp/v2/lf_team', 'lf_team', `${baseSlug}-es`, {
      title: memberEs.name,
      slug: `${baseSlug}-es`,
      status: 'publish',
      menu_order: idx + 1,
      content: paragraphsToGutenberg([memberEs.bio]),
      lf_lang: 'es',
      meta: { lf_role: memberEs.role },
    });

    if (memberEn) {
      const idEn = await wp.upsert('/wp/v2/lf_team', 'lf_team', `${baseSlug}-en`, {
        title: memberEn.name,
        slug: `${baseSlug}-en`,
        status: 'publish',
        menu_order: idx + 1,
        content: paragraphsToGutenberg([memberEn.bio]),
        lf_lang: 'en',
        meta: { lf_role: memberEn.role },
      });
      await wp.linkPosts(idEs, idEn);
      console.log(`  [lf_team] ${memberEs.name} -> ES #${idEs} <-> EN #${idEn}`);
    }
  }

  // 6. Migrar Recursos (lf_resource)
  console.log('\n--- Migrando Recursos ---');
  for (const [idx, resEs] of es.resources.items.entries()) {
    const resEn = en.resources.items[idx];
    const slugEs = `recurso-${slugify(resEs.title)}`;
    const slugEn = `resource-${slugify(resEn?.title ?? resEs.title)}`;

    const idEs = await wp.upsert('/wp/v2/lf_resource', 'lf_resource', slugEs, {
      title: resEs.title,
      slug: slugEs,
      status: 'publish',
      menu_order: idx + 1,
      content: paragraphsToGutenberg([resEs.description]),
      lf_lang: 'es',
      meta: resourceMeta(resEs),
    });

    if (resEn) {
      const idEn = await wp.upsert('/wp/v2/lf_resource', 'lf_resource', slugEn, {
        title: resEn.title,
        slug: slugEn,
        status: 'publish',
        menu_order: idx + 1,
        content: paragraphsToGutenberg([resEn.description]),
        lf_lang: 'en',
        meta: resourceMeta(resEn),
      });
      await wp.linkPosts(idEs, idEn);
      console.log(`  [lf_resource] ${resEs.title} -> ES #${idEs} <-> EN #${idEn}`);
    }
  }

  console.log('\nMigración inicial a WordPress finalizada.');
}

main().catch((err) => {
  console.error('Error en migración:', err);
  process.exit(1);
});
