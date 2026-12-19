import { publicEdges, type PublicNode, type RelatedArticle } from './wp-connection';
import {
  isWordPressConfigured,
  normalizeLocale,
  toWpLanguageEnum,
  wpQuery,
  WpClientError,
  type WpClientErrorCode,
  type WpLocale,
} from './wordpress';
import pageDataContract from '../wordpress/lf-headless/contracts/page-data-v1.json';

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

export type WpPageDataStatus =
  | 'unconfigured'
  | 'available'
  | 'empty'
  | 'retired'
  | 'invalid'
  | 'connection_error';

export interface ServiceItem {
  related?: RelatedArticle[];
  id: number;
  num: string;
  title: string;
  description: string;
}

export interface TeamMemberItem {
  related?: RelatedArticle[];
  id: number;
  name: string;
  role: string;
  bio: string;
  photoUrl: string | null;
  photoAlt?: string;
}

export interface ResourceItem {
  related?: RelatedArticle[];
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
  lfPageSectionsHtml?: string | null;
  lfPageKey: string | null;
  lfPageData: string | null;
  lfPageDataVersion: number | null;
}

interface WpServiceNode extends PublicNode {
  title: string | null;
  content: string | null;
  serviceNum: string | null;
  menuOrder: number | null;
}

interface WpTeamNode extends PublicNode {
  title: string | null;
  content: string | null;
  memberRole: string | null;
  menuOrder: number | null;
  featuredImage?: { node?: { sourceUrl?: string | null; altText?: string | null } | null } | null;
}

interface WpResourceNode extends PublicNode {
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
        lfPageSectionsHtml
        lfPageKey
        lfPageData
        lfPageDataVersion
      }
    }
  }
`;

const PAGES_PREVIEW_QUERY = `
  query GetWpPagesPreview($language: LanguageCodeFilterEnum!) {
    pages(first: 50, where: { language: $language }) {
      nodes {
        databaseId
        slug
        title
        content
        lfPageSectionsHtml
        lfPageKey
        lfPageData
        lfPageDataVersion
      }
    }
  }
`;

const SERVICES_QUERY = `
  query GetWpServices($language: LanguageCodeFilterEnum!, $after: String) {
    lfServices(first: 50, after: $after, where: { language: $language, status: PUBLISH, orderby: { field: MENU_ORDER, order: ASC } }) {
      pageInfo { hasNextPage endCursor }
      edges { cursor node {
        databaseId status lfVisible language { slug }
        lfRelated { databaseId slug title }
        title
        content
        serviceNum
        menuOrder
      } }
    }
  }
`;

const SERVICES_PREVIEW_QUERY = `
  query GetWpServicesPreview($language: LanguageCodeFilterEnum!, $after: String) {
    lfServices(first: 50, after: $after, where: { language: $language, orderby: { field: MENU_ORDER, order: ASC } }) {
      pageInfo { hasNextPage endCursor }
      edges { cursor node {
        databaseId status lfVisible language { slug }
        lfRelated { databaseId slug title }
        title
        content
        serviceNum
        menuOrder
      } }
    }
  }
`;

const TEAM_QUERY = `
  query GetWpTeam($language: LanguageCodeFilterEnum!, $after: String) {
    lfTeamMembers(first: 50, after: $after, where: { language: $language, status: PUBLISH, orderby: { field: MENU_ORDER, order: ASC } }) {
      pageInfo { hasNextPage endCursor }
      edges { cursor node {
        databaseId status lfVisible language { slug }
        lfRelated { databaseId slug title }
        title
        content
        memberRole
        menuOrder
        featuredImage {
          node {
            sourceUrl altText
          }
        }
      } }
    }
  }
`;

const TEAM_PREVIEW_QUERY = `
  query GetWpTeamPreview($language: LanguageCodeFilterEnum!, $after: String) {
    lfTeamMembers(first: 50, after: $after, where: { language: $language, orderby: { field: MENU_ORDER, order: ASC } }) {
      pageInfo { hasNextPage endCursor }
      edges { cursor node {
        databaseId status lfVisible language { slug }
        lfRelated { databaseId slug title }
        title
        content
        memberRole
        menuOrder
        featuredImage {
          node {
            sourceUrl altText
          }
        }
      } }
    }
  }
`;

const RESOURCES_QUERY = `
  query GetWpResources($language: LanguageCodeFilterEnum!, $after: String) {
    lfResources(first: 50, after: $after, where: { language: $language, status: PUBLISH, orderby: { field: MENU_ORDER, order: ASC } }) {
      pageInfo { hasNextPage endCursor }
      edges { cursor node {
        databaseId status lfVisible language { slug }
        lfRelated { databaseId slug title }
        title
        content
        resourceFormat
        resourceSize
        resourceFileUrl
        menuOrder
      } }
    }
  }
`;

const RESOURCES_PREVIEW_QUERY = `
  query GetWpResourcesPreview($language: LanguageCodeFilterEnum!, $after: String) {
    lfResources(first: 50, after: $after, where: { language: $language, orderby: { field: MENU_ORDER, order: ASC } }) {
      pageInfo { hasNextPage endCursor }
      edges { cursor node {
        databaseId status lfVisible language { slug }
        lfRelated { databaseId slug title }
        title
        content
        resourceFormat
        resourceSize
        resourceFileUrl
        menuOrder
      } }
    }
  }
`;

const SINGLE_PAGE_SEO_QUERY = `
  query GetSinglePageSeo($id: ID!) {
    page(id: $id, idType: DATABASE_ID) {
      seo { title metaDesc }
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
    return (Array.isArray(override) ? override : base) as T;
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

interface WpPageFetchResult {
  pages: Map<string, WpPageNode>;
  status: 'available' | 'empty' | 'unconfigured' | 'connection_error' | 'invalid';
  error?: WpClientErrorCode;
}

async function fetchWpPagesMap(locale: WpLocale, preview = false): Promise<WpPageFetchResult> {
  const map = new Map<string, WpPageNode>();
  if (!isWordPressConfigured()) return { pages: map, status: 'unconfigured' };

  try {
    const data = await wpQuery<{ pages?: { nodes?: WpPageNode[] } }>(
      preview ? PAGES_PREVIEW_QUERY : PAGES_QUERY,
      { language: toWpLanguageEnum(locale) },
      preview ? { preview: true } : { tags: ['wp-pages', `wp-pages-${locale}`] },
    );
    const nodes = data.pages?.nodes;
    if (!Array.isArray(nodes)) {
      return { pages: map, status: 'invalid', error: 'missing_data' };
    }

    for (const node of nodes) {
      const key = node.lfPageKey?.trim();
      if (key) {
        map.set(key, node);
      }
    }
    return { pages: map, status: nodes.length > 0 ? 'available' : 'empty' };
  } catch (error) {
    const code = error instanceof WpClientError ? error.code : 'network_error';
    console.warn('[wp] Failed to fetch pages, using fallback:', code);
    return { pages: map, status: 'connection_error', error: code };
  }
}

export async function getWpSinglePageSeo(
  databaseId: number,
  options: { preview?: boolean } = {},
): Promise<{ seoTitle: string | null; seoDescription: string | null }> {
  if (!isWordPressConfigured() || !Number.isInteger(databaseId) || databaseId <= 0) {
    return { seoTitle: null, seoDescription: null };
  }
  try {
    const data = await wpQuery<{ page?: { seo?: { title?: string | null; metaDesc?: string | null } | null } | null }>(
      SINGLE_PAGE_SEO_QUERY,
      { id: databaseId },
      options.preview ? { preview: true } : { tags: ['wp-pages', `wp-page-${databaseId}`] },
    );
    return {
      seoTitle: data.page?.seo?.title?.trim() || null,
      seoDescription: data.page?.seo?.metaDesc?.trim() || null,
    };
  } catch {
    return { seoTitle: null, seoDescription: null };
  }
}

function blankFallbackSkeleton<T>(value: T): T {
  if (typeof value === 'string') return '' as T;
  if (Array.isArray(value)) return [] as T;
  if (isPlainObject(value)) {
    const out: Record<string, unknown> = {};
    for (const [k, v] of Object.entries(value)) {
      if (k === 'featuredCount') {
        out[k] = v;
      } else {
        out[k] = blankFallbackSkeleton(v);
      }
    }
    return out as T;
  }
  return value;
}

export async function getWpPageData<T extends Record<string, unknown>>(
  locale: string,
  pageKey: WpPageKey,
  fallback: T,
  options: { preview?: boolean; strictCms?: boolean } = {},
): Promise<
  T & {
    wpDatabaseId: number | null;
    wpContentHtml: string | null;
    wpTitle: string | null;
    wpStatus: WpPageDataStatus;
    wpDataVersion: number | null;
    wpError?: WpClientErrorCode;
  }
> {
  const safeLocale = normalizeLocale(locale);
  const fetched = await fetchWpPagesMap(safeLocale, Boolean(options.preview));
  const node = fetched.pages.get(pageKey);

  let parsed: Record<string, unknown> = {};
  let pageStatus: WpPageDataStatus = fetched.status;
  let pageError = fetched.error;
  if (node?.lfPageData) {
    try {
      const raw = JSON.parse(node.lfPageData) as unknown;
      const allowedSections = pageDataContract.pages[pageKey] as readonly string[];
      const hasUnknownSection = isPlainObject(raw) && Object.keys(raw).some((section) => !allowedSections.includes(section));

      if (
        isPlainObject(raw) &&
        !hasUnknownSection &&
        node.lfPageDataVersion === pageDataContract.version
      ) {
        parsed = raw;
        pageStatus = Object.keys(raw).length > 0 ? 'available' : 'empty';
      } else {
        pageStatus = 'invalid';
        pageError = 'invalid_data';
      }
    } catch {
      parsed = {};
      pageStatus = 'invalid';
      pageError = 'invalid_json';
    }
  } else if (node) {
    pageStatus = 'empty';
  } else if ('available' === fetched.status || 'empty' === fetched.status) {
    pageStatus = 'retired';
  }

  const base =
    options.strictCms &&
    isWordPressConfigured() &&
    fetched.status !== 'connection_error' &&
    fetched.status !== 'unconfigured'
      ? blankFallbackSkeleton(fallback)
      : fallback;

  const merged = mergeDeep(base, parsed);
  return {
    ...merged,
    wpDatabaseId: node?.databaseId ?? null,
    wpContentHtml: node?.lfPageSectionsHtml?.trim() || node?.content?.trim() || null,
    wpTitle: node?.title?.trim() || null,
    wpStatus: pageStatus,
    wpDataVersion: node?.lfPageDataVersion ?? null,
    ...(pageError ? { wpError: pageError } : {}),
  };
}

async function collection<T extends PublicNode>(
  query: string,
  field: string,
  tag: string,
  locale: WpLocale,
  limit: number,
  preview = false,
) {
  const nodes: T[] = [];
  const tags = ['wp-pages', 'wp-' + tag, 'wp-' + tag + '-' + locale, 'wp-posts'];
  for await (const { node } of publicEdges<T>(query, field, locale, tags, null, { preview })) {
    nodes.push(node);
    if (nodes.length >= limit) break;
  }
  return nodes;
}

export async function getWpServices(
  locale: string,
  limit = Infinity,
  options: { preview?: boolean } = {},
): Promise<ServiceItem[]> {
  const safeLocale = normalizeLocale(locale);
  const isPreview = Boolean(options.preview);

  if (isWordPressConfigured()) {
    const nodes = await collection<WpServiceNode>(
      isPreview ? SERVICES_PREVIEW_QUERY : SERVICES_QUERY,
      'lfServices',
      'services',
      safeLocale,
      limit,
      isPreview,
    );
    return nodes.map((node, idx) => ({
      id: node.databaseId,
      related: node.lfRelated,
      num: node.serviceNum?.trim() || String(idx + 1).padStart(2, '0'),
      title: node.title?.trim() || '',
      description: stripHtml(node.content ?? ''),
    }));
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

export async function getWpTeam(
  locale: string,
  limit = Infinity,
  options: { preview?: boolean } = {},
): Promise<TeamMemberItem[]> {
  const safeLocale = normalizeLocale(locale);
  const isPreview = Boolean(options.preview);

  if (isWordPressConfigured()) {
    const nodes = await collection<WpTeamNode>(
      isPreview ? TEAM_PREVIEW_QUERY : TEAM_QUERY,
      'lfTeamMembers',
      'team',
      safeLocale,
      limit,
      isPreview,
    );
    return nodes.map((node) => ({
      id: node.databaseId,
      related: node.lfRelated,
      name: node.title?.trim() || '',
      role: node.memberRole?.trim() || '',
      bio: stripHtml(node.content ?? ''),
      photoAlt: node.featuredImage?.node?.altText ?? undefined,
      photoUrl: node.featuredImage?.node?.sourceUrl ?? null,
    }));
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

export async function getWpResources(
  locale: string,
  limit = Infinity,
  options: { preview?: boolean } = {},
): Promise<ResourceItem[]> {
  const safeLocale = normalizeLocale(locale);
  const isPreview = Boolean(options.preview);

  if (isWordPressConfigured()) {
    const nodes = await collection<WpResourceNode>(
      isPreview ? RESOURCES_PREVIEW_QUERY : RESOURCES_QUERY,
      'lfResources',
      'resources',
      safeLocale,
      limit,
      isPreview,
    );
    return nodes.map((node) => ({
      id: node.databaseId,
      related: node.lfRelated,
      title: node.title?.trim() || '',
      description: stripHtml(node.content ?? ''),
      format: node.resourceFormat?.trim() || 'PDF',
      size: node.resourceSize?.trim() || '',
      fileUrl: node.resourceFileUrl?.trim() || null,
    }));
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
