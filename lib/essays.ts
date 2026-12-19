import { publicEdges, type PublicNode, type RelatedArticle } from './wp-connection';
import { readingTime } from './reading-time';
import { withWpResilience } from './wp-resilience';
import {
  isWordPressConfigured,
  normalizeLocale,
  wpQuery,
  type WpLocale,
} from './wordpress';

export type EssayItem = {
  wpId?: number;
  slug: string;
  category: string;
  categories?: string[];
  related?: RelatedArticle[];
  showToc?: boolean;
  share?: string[];
  imageAlt?: string;
  title: string;
  description: string;
  date: string;
  author: string;
  contentHtml: string;
  featuredImage: string | null;
  seoTitle: string | null;
  seoDescription: string | null;
  type: 'ensayo' | 'opinion' | null;
  views?: number;
  translationSlug?: string | null;
  publishedAt: Date | null;
  updatedAt: Date | null;
  readingTime: number;
};

interface WpPostNode extends PublicNode {
  lfShowToc?: boolean;
  lfShare?: string[];
  slug: string;
  title: string | null;
  excerpt: string | null;
  content: string | null;
  date: string | null;
  modified: string | null;
  customAuthor: string | null;
  views: number | null;
  author?: { node?: { name?: string | null } | null } | null;
  categories?: { nodes?: Array<{ name?: string | null; slug?: string | null }> | null } | null;
  articleTypes?: { nodes?: Array<{ name?: string | null; slug?: string | null }> | null } | null;
  featuredImage?: { node?: { sourceUrl?: string | null; altText?: string | null } | null } | null;
  language?: { slug?: string | null } | null;
  translations?: Array<{ slug?: string | null; status: string; lfVisible: boolean; language?: { slug?: string | null } | null } | null> | null;
  seo?: { title?: string | null; metaDesc?: string | null } | null;
}

const POST_ID_FIELDS = `databaseId status lfVisible slug language { slug }`;
const POST_FILTER_FIELDS = `
  customAuthor
  author { node { name } }
  categories { nodes { name } }
  articleTypes { nodes { slug } }
`;
const POST_SITEMAP_FIELDS = `
  date modified
  translations { slug status lfVisible language { slug } }
`;
const POST_LIST_FIELDS = `
  ${POST_ID_FIELDS}
  ${POST_FILTER_FIELDS}
  ${POST_SITEMAP_FIELDS}
  title excerpt content views
  featuredImage { node { sourceUrl altText } }
`;

function postsQuery(fields: string) {
  return `
    query GetPosts($language: LanguageCodeFilterEnum!, $after: String) {
      posts(first: 50, after: $after, where: { language: $language, status: PUBLISH, orderby: { field: DATE, order: DESC } }) {
        pageInfo { hasNextPage endCursor }
        edges { cursor node { ${fields} } }
      }
    }
  `;
}

const POST_BY_SLUG_QUERY = `
  query GetPostBySlug($slug: ID!, $asPreview: Boolean = false) {
    post(id: $slug, idType: SLUG, asPreview: $asPreview) {
      ${POST_LIST_FIELDS}
      lfShowToc lfShare lfRelated { databaseId title slug }
      seo {
        title
        metaDesc
      }
    }
  }
`;

const POST_BY_DATABASE_ID_QUERY = `
  query GetPostById($id: ID!, $asPreview: Boolean = true) {
    post(id: $id, idType: DATABASE_ID, asPreview: $asPreview) {
      ${POST_LIST_FIELDS}
      lfShowToc lfShare lfRelated { databaseId title slug }
      seo {
        title
        metaDesc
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
    .replace(/\[&hellip;\]|\[…\]/g, '...')
    .replace(/\s+/g, ' ')
    .trim();
}

function formatWpDate(isoDate: string | null, locale: WpLocale): string {
  if (!isoDate) return '';
  const parsed = new Date(isoDate);
  if (Number.isNaN(parsed.getTime())) return '';
  return new Intl.DateTimeFormat(locale === 'en' ? 'en-US' : 'es-ES', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  }).format(parsed);
}

function resolveArticleType(node: WpPostNode): 'ensayo' | 'opinion' {
  const slugs = (node.articleTypes?.nodes ?? []).map((n) => n?.slug?.toLowerCase() ?? '');
  if (slugs.some((s) => s === 'opinion' || s.startsWith('opinion-'))) {
    return 'opinion';
  }
  return 'ensayo';
}

function mapWpPostToEssay(node: WpPostNode, locale: WpLocale): EssayItem {
  const contentHtml = node.content ?? '';
  const excerptText = stripHtml(node.excerpt ?? '');
  const fallbackDesc = stripHtml(contentHtml).slice(0, 200);
  const description = excerptText || (fallbackDesc.length === 200 ? `${fallbackDesc}...` : fallbackDesc);

  const publishedAt = node.date ? new Date(node.date) : null;
  const updatedAt = node.modified ? new Date(node.modified) : publishedAt;

  const translation = (node.translations ?? []).find(
    (t) => t?.slug && t.status === 'publish' && t.lfVisible && t.language?.slug && t.language.slug !== locale,
  );

  return {
    wpId: node.databaseId,
    slug: node.slug,
    categories: node.categories?.nodes?.flatMap((n) => n?.name?.trim() || []),
    showToc: node.lfShowToc,
    share: node.lfShare,
    related: node.lfRelated,
    imageAlt: node.featuredImage?.node?.altText ?? undefined,
    category: node.categories?.nodes?.[0]?.name?.trim() || (locale === 'en' ? 'Essays' : 'Ensayos'),
    title: node.title?.trim() || node.slug,
    description,
    date: formatWpDate(node.date, locale),
    author: node.customAuthor?.trim() || node.author?.node?.name?.trim() || 'Libertarian Forum',
    contentHtml,
    featuredImage: node.featuredImage?.node?.sourceUrl ?? null,
    seoTitle: node.seo?.title?.trim() || null,
    seoDescription: node.seo?.metaDesc?.trim() || null,
    type: resolveArticleType(node),
    views: typeof node.views === 'number' ? node.views : 0,
    translationSlug: translation?.slug ?? null,
    publishedAt: publishedAt && !Number.isNaN(publishedAt.getTime()) ? publishedAt : null,
    updatedAt: updatedAt && !Number.isNaN(updatedAt.getTime()) ? updatedAt : null,
    readingTime: readingTime(contentHtml),
  };
}

async function getFallbackJsonEssays(locale: WpLocale): Promise<EssayItem[]> {
  try {
    const messages = (await import(`@/messages/${locale}.json`)).default as {
      essays?: {
        items?: Array<{
          slug: string;
          category: string;
          title: string;
          description: string;
          date: string;
          author: string;
          full: string[];
        }>;
      };
    };
    return (messages.essays?.items ?? []).map((item) => {
      const contentHtml = item.full.map((p) => `<p>${p}</p>`).join('\n');
      return {
        slug: item.slug,
        category: item.category,
        title: item.title,
        description: item.description,
        date: item.date,
        author: item.author,
        contentHtml,
        featuredImage: null,
        seoTitle: null,
        seoDescription: null,
        type: 'ensayo',
        publishedAt: null,
        updatedAt: null,
        readingTime: readingTime(contentHtml),
      };
    });
  } catch {
    return [];
  }
}

export type EssayFilters = { type?: string; category?: string; author?: string; q?: string };

export function essayMatches(item: EssayItem, filters: EssayFilters) {
  const q = filters.q?.trim().toLowerCase();
  return (!filters.type || filters.type === 'all' || item.type === filters.type)
    && (!filters.category || item.category === filters.category || !!item.categories?.includes(filters.category))
    && (!filters.author || item.author === filters.author)
    && (!q || [item.title, item.description, item.author].some(value => value.toLowerCase().includes(q)));
}

async function* essayEdges(locale: WpLocale, after: string | null, fields = POST_LIST_FIELDS) {
  if (!isWordPressConfigured()) {
    const items = await getFallbackJsonEssays(locale);
    const start = after ? items.findIndex(item => item.slug === after) + 1 : 0;
    for (const item of items.slice(start)) yield { item, cursor: item.slug };
    return;
  }
  const tags = ['wp-posts', 'wp-posts-' + locale];
  for await (const { node, cursor } of publicEdges<WpPostNode>(postsQuery(fields), 'posts', locale, tags, after)) {
    if (node.slug && node.slug !== 'hello-world') yield { item: mapWpPostToEssay(node, locale), cursor };
  }
}

export async function getEssays(locale: string, limit = Infinity, select: (item: EssayItem) => boolean = () => true) {
  const items: EssayItem[] = [];
  for await (const { item } of essayEdges(normalizeLocale(locale), null)) {
    if (select(item)) items.push(item);
    if (items.length >= limit) break;
  }
  return items;
}

export function essayCard(item: EssayItem) {
  return {
    slug: item.slug, title: item.title, category: item.category, description: item.description,
    author: item.author, date: item.date, type: item.type, readingTime: item.readingTime,
    featuredImage: item.featuredImage, imageAlt: item.imageAlt, views: item.views ?? 0,
    publishedAt: item.publishedAt?.toISOString() ?? null,
  };
}

export async function getEssayPage(locale: string, filters: EssayFilters, limit: number, after: string | null) {
  const items: ReturnType<typeof essayCard>[] = [];
  let endCursor: string | null = null;
  for await (const { item, cursor } of essayEdges(normalizeLocale(locale), after)) {
    if (!essayMatches(item, filters)) continue;
    if (items.length === limit) return { items, pageInfo: { hasNextPage: true, endCursor } };
    items.push(essayCard(item));
    endCursor = cursor;
  }
  return { items, pageInfo: { hasNextPage: false, endCursor } };
}

export async function getSitemapEssays(locale: WpLocale) {
  const entries = [];
  for await (const { item } of essayEdges(locale, null, POST_ID_FIELDS + POST_SITEMAP_FIELDS)) {
    entries.push(item);
  }
  return entries;
}

export async function getEssayFacets(locale: string) {
  const categories = new Set<string>();
  const authors = new Set<string>();
  let hasOpinion = false;
  for await (const { item } of essayEdges(normalizeLocale(locale), null, POST_ID_FIELDS + POST_FILTER_FIELDS)) {
    for (const category of item.categories?.length ? item.categories : [item.category]) categories.add(category);
    authors.add(item.author);
    hasOpinion ||= item.type === 'opinion';
  }
  return { authors: [...authors].sort(), categories: [...categories].sort(), hasOpinion };
}

export async function getEssayBySlug(
  locale: string,
  slug: string,
  options: { preview?: boolean; staleWindowMs?: number } = {},
): Promise<EssayItem | null> {
  const safeLocale = normalizeLocale(locale);

  if (!isWordPressConfigured()) {
    const list = await getFallbackJsonEssays(safeLocale);
    return list.find((e) => e.slug === slug) ?? null;
  }

  const snapshotKey = `essay:${safeLocale}:${slug}`;
  const { data } = await withWpResilience<EssayItem | null>(
    snapshotKey,
    async () => {
      if (options.preview && /^\d+$/.test(slug)) {
        const byId = await wpQuery<{ post?: WpPostNode | null }>(
          POST_BY_DATABASE_ID_QUERY,
          { id: Number(slug), asPreview: true },
          { preview: true },
        );
        if (byId.post && byId.post.language?.slug === safeLocale) {
          return mapWpPostToEssay(byId.post, safeLocale);
        }
      }

      const res = await wpQuery<{ post?: WpPostNode | null }>(
        POST_BY_SLUG_QUERY,
        { slug, asPreview: Boolean(options.preview) },
        options.preview
          ? { preview: true }
          : { tags: ['wp-posts', `wp-post-${slug}`] },
      );

      if (
        res.post &&
        res.post.slug !== 'hello-world' &&
        res.post.language?.slug === safeLocale &&
        (options.preview || (res.post.status === 'publish' && res.post.lfVisible))
      ) {
        return mapWpPostToEssay(res.post, safeLocale);
      }

      return null;
    },
    {
      preview: options.preview,
      staleWindowMs: options.staleWindowMs,
      isConfirmedEmptyOrRemoved: (item) => item === null,
    },
  );

  return data;
}
