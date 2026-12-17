import { readingTime } from './reading-time';
import {
  isWordPressConfigured,
  normalizeLocale,
  toWpLanguageEnum,
  wpQuery,
  type WpLocale,
} from './wordpress';

export type EssayItem = {
  wpId?: number;
  slug: string;
  category: string;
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

interface WpPostNode {
  databaseId: number;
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
  translations?: Array<{ slug?: string | null; language?: { slug?: string | null } | null } | null> | null;
  seo?: { title?: string | null; metaDesc?: string | null } | null;
}

const POST_LIST_FIELDS = `
  databaseId
  slug
  title
  excerpt
  content
  date
  modified
  customAuthor
  views
  author { node { name } }
  categories { nodes { name slug } }
  articleTypes { nodes { name slug } }
  featuredImage { node { sourceUrl altText } }
  language { slug }
  translations {
    slug
    language { slug }
  }
`;

const POSTS_LIST_QUERY = `
  query GetPosts($language: LanguageCodeFilterEnum!) {
    posts(first: 100, where: { language: $language, status: PUBLISH, orderby: { field: DATE, order: DESC } }) {
      nodes {
        ${POST_LIST_FIELDS}
      }
    }
  }
`;

const POST_BY_SLUG_QUERY = `
  query GetPostBySlug($slug: ID!, $asPreview: Boolean = false) {
    post(id: $slug, idType: SLUG, asPreview: $asPreview) {
      ${POST_LIST_FIELDS}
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
    (t) => t?.slug && t.language?.slug && t.language.slug !== locale,
  );

  return {
    wpId: node.databaseId,
    slug: node.slug,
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

export async function getEssays(locale: string): Promise<EssayItem[]> {
  const safeLocale = normalizeLocale(locale);

  if (!isWordPressConfigured()) {
    return getFallbackJsonEssays(safeLocale);
  }

  try {
    const data = await wpQuery<{ posts?: { nodes?: WpPostNode[] } }>(
      POSTS_LIST_QUERY,
      { language: toWpLanguageEnum(safeLocale) },
      { tags: ['wp-posts', `wp-posts-${safeLocale}`] },
    );

    const nodes = (data.posts?.nodes ?? []).filter((n) => n && n.slug && n.slug !== 'hello-world');
    return nodes.map((node) => mapWpPostToEssay(node, safeLocale));
  } catch (err) {
    console.warn('[wp] Falling back to static JSON essays:', err instanceof Error ? err.message : err);
    return getFallbackJsonEssays(safeLocale);
  }
}

export async function getEssayBySlug(
  locale: string,
  slug: string,
  options: { preview?: boolean } = {},
): Promise<EssayItem | null> {
  const safeLocale = normalizeLocale(locale);

  if (!isWordPressConfigured()) {
    const list = await getFallbackJsonEssays(safeLocale);
    return list.find((e) => e.slug === slug) ?? null;
  }

  try {
    if (options.preview && /^\d+$/.test(slug)) {
      const byId = await wpQuery<{ post?: WpPostNode | null }>(
        POST_BY_DATABASE_ID_QUERY,
        { id: Number(slug), asPreview: true },
        { preview: true },
      );
      if (byId.post) {
        return mapWpPostToEssay(byId.post, safeLocale);
      }
    }

    const data = await wpQuery<{ post?: WpPostNode | null }>(
      POST_BY_SLUG_QUERY,
      { slug, asPreview: Boolean(options.preview) },
      options.preview
        ? { preview: true }
        : { tags: ['wp-posts', `wp-post-${slug}`] },
    );

    if (data.post && data.post.slug !== 'hello-world') {
      return mapWpPostToEssay(data.post, safeLocale);
    }

    return null;
  } catch (err) {
    console.warn('[wp] getEssayBySlug failed, checking fallback:', err instanceof Error ? err.message : err);
    const list = await getFallbackJsonEssays(safeLocale);
    return list.find((e) => e.slug === slug) ?? null;
  }
}
