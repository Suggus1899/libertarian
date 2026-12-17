import {
  isWordPressConfigured,
  normalizeLocale,
  toWpLanguageEnum,
  wpQuery,
  type WpLocale,
} from './wordpress';

export type WpPageKey =
  | 'home'
  | 'nosotros'
  | 'servicios'
  | 'ensayos'
  | 'contacto'
  | 'equipo'
  | 'recursos'
  | 'suscribirse'
  | 'donar'
  | 'privacidad'
  | 'terminos';

export interface ServiceItem {
  id: number;
  num: string;
  title: string;
  description: string;
}

export interface TeamMemberItem {
  id: number;
  name: string;
  role: string;
  bio: string;
  photoUrl: string | null;
}

export interface ResourceItem {
  id: number;
  title: string;
  description: string;
  format: string;
  size: string;
  fileUrl: string | null;
}

interface WpPageNode {
  databaseId: number;
  slug: string | null;
  title: string | null;
  content: string | null;
  lfPageKey: string | null;
  lfPageData: string | null;
}

interface WpServiceNode {
  databaseId: number;
  title: string | null;
  content: string | null;
  serviceNum: string | null;
  menuOrder: number | null;
}

interface WpTeamNode {
  databaseId: number;
  title: string | null;
  content: string | null;
  memberRole: string | null;
  menuOrder: number | null;
  featuredImage?: { node?: { sourceUrl?: string | null } | null } | null;
}

interface WpResourceNode {
  databaseId: number;
  title: string | null;
  content: string | null;
  resourceFormat: string | null;
  resourceSize: string | null;
  resourceFileUrl: string | null;
  menuOrder: number | null;
}

const PAGES_QUERY = `
  query GetWpPages($language: LanguageCodeFilterEnum!) {
    pages(first: 50, where: { language: $language, status: PUBLISH }) {
      nodes {
        databaseId
        slug
        title
        content
        lfPageKey
        lfPageData
      }
    }
  }
`;

const SERVICES_QUERY = `
  query GetWpServices($language: LanguageCodeFilterEnum!) {
    lfServices(first: 50, where: { language: $language, status: PUBLISH, orderby: { field: MENU_ORDER, order: ASC } }) {
      nodes {
        databaseId
        title
        content
        serviceNum
        menuOrder
      }
    }
  }
`;

const TEAM_QUERY = `
  query GetWpTeam($language: LanguageCodeFilterEnum!) {
    lfTeamMembers(first: 50, where: { language: $language, status: PUBLISH, orderby: { field: MENU_ORDER, order: ASC } }) {
      nodes {
        databaseId
        title
        content
        memberRole
        menuOrder
        featuredImage {
          node {
            sourceUrl
          }
        }
      }
    }
  }
`;

const RESOURCES_QUERY = `
  query GetWpResources($language: LanguageCodeFilterEnum!) {
    lfResources(first: 50, where: { language: $language, status: PUBLISH, orderby: { field: MENU_ORDER, order: ASC } }) {
      nodes {
        databaseId
        title
        content
        resourceFormat
        resourceSize
        resourceFileUrl
        menuOrder
      }
    }
  }
`;

function stripHtml(input: string): string {
  return input
    .replace(/<[^>]+>/g, ' ')
    .replace(/&nbsp;/gi, ' ')
    .replace(/&amp;/gi, '&')
    .replace(/&lt;/gi, '<')
    .replace(/&gt;/gi, '>')
    .replace(/&quot;/gi, '"')
    .replace(/&#039;|&apos;/gi, "'")
    .replace(/\s+/g, ' ')
    .trim();
}

function isPlainObject(v: unknown): v is Record<string, unknown> {
  return Boolean(v) && typeof v === 'object' && !Array.isArray(v);
}

function mergeDeep<T>(base: T, override: unknown): T {
  if (override === undefined || override === null) return base;
  if (Array.isArray(base)) {
    return (Array.isArray(override) && override.length > 0 ? override : base) as T;
  }
  if (isPlainObject(base) && isPlainObject(override)) {
    const out: Record<string, unknown> = { ...base };
    for (const [k, v] of Object.entries(override)) {
      if (v !== undefined && v !== null) {
        out[k] = k in out ? mergeDeep(out[k], v) : v;
      }
    }
    return out as T;
  }
  return override as T;
}

async function loadMessagesBundle(locale: WpLocale): Promise<Record<string, unknown>> {
  return (await import(`@/messages/${locale}.json`)).default as Record<string, unknown>;
}

async function fetchWpPagesMap(locale: WpLocale): Promise<Map<string, WpPageNode>> {
  const map = new Map<string, WpPageNode>();
  if (!isWordPressConfigured()) return map;

  try {
    const data = await wpQuery<{ pages?: { nodes?: WpPageNode[] } }>(
      PAGES_QUERY,
      { language: toWpLanguageEnum(locale) },
      { tags: ['wp-pages', `wp-pages-${locale}`] },
    );
    for (const node of data.pages?.nodes ?? []) {
      const key = node.lfPageKey?.trim();
      if (key) {
        map.set(key, node);
      }
    }
  } catch (err) {
    console.warn('[wp] Failed to fetch pages, using fallback:', err instanceof Error ? err.message : err);
  }

  return map;
}

export async function getWpPageData<T extends Record<string, unknown>>(
  locale: string,
  pageKey: WpPageKey,
  fallback: T,
): Promise<T & { wpContentHtml: string | null; wpTitle: string | null }> {
  const safeLocale = normalizeLocale(locale);
  const map = await fetchWpPagesMap(safeLocale);
  const node = map.get(pageKey);

  let parsed: Record<string, unknown> = {};
  if (node?.lfPageData) {
    try {
      const raw = JSON.parse(node.lfPageData) as unknown;
      if (isPlainObject(raw)) {
        parsed = raw;
      }
    } catch {
      parsed = {};
    }
  }

  const merged = mergeDeep(fallback, parsed);
  return {
    ...merged,
    wpContentHtml: node?.content?.trim() || null,
    wpTitle: node?.title?.trim() || null,
  };
}

export async function getWpServices(locale: string): Promise<ServiceItem[]> {
  const safeLocale = normalizeLocale(locale);

  if (isWordPressConfigured()) {
    try {
      const data = await wpQuery<{ lfServices?: { nodes?: WpServiceNode[] } }>(
        SERVICES_QUERY,
        { language: toWpLanguageEnum(safeLocale) },
        { tags: ['wp-pages', 'wp-services', `wp-services-${safeLocale}`] },
      );
      const nodes = data.lfServices?.nodes ?? [];
      if (nodes.length > 0) {
        return [...nodes]
          .sort((a, b) => (a.menuOrder ?? 0) - (b.menuOrder ?? 0))
          .map((node, idx) => ({
            id: node.databaseId,
            num: node.serviceNum?.trim() || String(idx + 1).padStart(2, '0'),
            title: node.title?.trim() || '',
            description: stripHtml(node.content ?? ''),
          }));
      }
    } catch (err) {
      console.warn('[wp] Failed to fetch services, using fallback:', err instanceof Error ? err.message : err);
    }
  }

  const messages = await loadMessagesBundle(safeLocale);
  const list = ((messages.services as { list?: Record<string, { num: string; title: string; description: string }> })?.list ??
    {}) as Record<string, { num: string; title: string; description: string }>;
  return Object.entries(list).map(([, item], idx) => ({
    id: idx + 1,
    num: item.num,
    title: item.title,
    description: item.description,
  }));
}

export async function getWpTeam(locale: string): Promise<TeamMemberItem[]> {
  const safeLocale = normalizeLocale(locale);

  if (isWordPressConfigured()) {
    try {
      const data = await wpQuery<{ lfTeamMembers?: { nodes?: WpTeamNode[] } }>(
        TEAM_QUERY,
        { language: toWpLanguageEnum(safeLocale) },
        { tags: ['wp-pages', 'wp-team', `wp-team-${safeLocale}`] },
      );
      const nodes = data.lfTeamMembers?.nodes ?? [];
      if (nodes.length > 0) {
        return [...nodes]
          .sort((a, b) => (a.menuOrder ?? 0) - (b.menuOrder ?? 0))
          .map((node) => ({
            id: node.databaseId,
            name: node.title?.trim() || '',
            role: node.memberRole?.trim() || '',
            bio: stripHtml(node.content ?? ''),
            photoUrl: node.featuredImage?.node?.sourceUrl ?? null,
          }));
      }
    } catch (err) {
      console.warn('[wp] Failed to fetch team, using fallback:', err instanceof Error ? err.message : err);
    }
  }

  const messages = await loadMessagesBundle(safeLocale);
  const list = (messages.team ?? []) as Array<{ name: string; role: string; bio: string }>;
  return list.map((member, idx) => ({
    id: idx + 1,
    name: member.name,
    role: member.role,
    bio: member.bio,
    photoUrl: null,
  }));
}

export async function getWpResources(locale: string): Promise<ResourceItem[]> {
  const safeLocale = normalizeLocale(locale);

  if (isWordPressConfigured()) {
    try {
      const data = await wpQuery<{ lfResources?: { nodes?: WpResourceNode[] } }>(
        RESOURCES_QUERY,
        { language: toWpLanguageEnum(safeLocale) },
        { tags: ['wp-pages', 'wp-resources', `wp-resources-${safeLocale}`] },
      );
      const nodes = data.lfResources?.nodes ?? [];
      if (nodes.length > 0) {
        return [...nodes]
          .sort((a, b) => (a.menuOrder ?? 0) - (b.menuOrder ?? 0))
          .map((node) => ({
            id: node.databaseId,
            title: node.title?.trim() || '',
            description: stripHtml(node.content ?? ''),
            format: node.resourceFormat?.trim() || 'PDF',
            size: node.resourceSize?.trim() || '',
            fileUrl: node.resourceFileUrl?.trim() || null,
          }));
      }
    } catch (err) {
      console.warn('[wp] Failed to fetch resources, using fallback:', err instanceof Error ? err.message : err);
    }
  }

  const messages = await loadMessagesBundle(safeLocale);
  const items = ((messages.resources as { items?: Array<{ title: string; description: string; format: string; size: string }> })
    ?.items ?? []) as Array<{ title: string; description: string; format: string; size: string }>;
  return items.map((item, idx) => ({
    id: idx + 1,
    title: item.title,
    description: item.description,
    format: item.format,
    size: item.size,
    fileUrl: null,
  }));
}
