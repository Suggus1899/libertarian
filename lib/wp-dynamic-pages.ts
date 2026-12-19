import {
  isWordPressConfigured,
  normalizeLocale,
  WpClientError,
  type WpLocale,
} from './wordpress';
import { withWpResilience } from './wp-resilience';

export interface WpDynamicPageData {
  kind: 'page';
  id: number;
  status: string;
  locale: WpLocale;
  title: string;
  slug: string;
  path: string;
  excerpt: string;
  contentHtml: string;
  breadcrumbs: Array<{ title: string; href: string }>;
  translation: {
    locale: WpLocale;
    path: string;
    absolutePath: string;
  } | null;
  seo: {
    title: string;
    metaDesc: string;
  };
}

export type WpDynamicPageResolution =
  | WpDynamicPageData
  | { kind: 'redirect'; code: number; to: string }
  | { kind: 'not_found' };

export function sanitizeSlugSegments(segments: string[]): string {
  const clean = segments
    .map((seg) => decodeURIComponent(seg).trim().toLowerCase())
    .map((seg) => seg.replace(/[^a-z0-9-_]/g, ''))
    .filter((seg) => seg.length > 0 && seg !== '.' && seg !== '..');
  return clean.join('/');
}

export function normalizeDynamicPath(rawPath: string): string {
  const segments = rawPath.split('/').filter(Boolean);
  const clean = sanitizeSlugSegments(segments);
  return clean ? `/${clean}` : '/';
}

export async function resolveDynamicWpPage(
  locale: string,
  segments: string[],
  options: { preview?: boolean; staleWindowMs?: number } = {},
): Promise<WpDynamicPageResolution> {
  const safeLocale = normalizeLocale(locale);
  const relPath = sanitizeSlugSegments(segments);
  if (!relPath) {
    return { kind: 'not_found' };
  }

  const restUrl = process.env.WP_REST_URL?.trim().replace(/\/$/, '');
  if (!restUrl || !isWordPressConfigured()) {
    return { kind: 'not_found' };
  }

  const headers: Record<string, string> = {};
  const secret = process.env.WP_API_SECRET?.trim();
  if (options.preview && secret) {
    headers['X-LF-Secret'] = secret;
  }

  const url = `${restUrl}/lf/v1/resolve-page?locale=${safeLocale}&path=${encodeURIComponent('/' + relPath)}${options.preview ? '&preview=1' : ''}`;
  const snapshotKey = `dynamic:${safeLocale}:/${relPath}`;

  const { data } = await withWpResilience<WpDynamicPageResolution>(
    snapshotKey,
    async () => {
      let res: Response;
      try {
        res = await fetch(url, {
          headers,
          ...(options.preview
            ? { cache: 'no-store' as const }
            : { next: { revalidate: 120, tags: ['wp-pages', `wp-pages-${safeLocale}`, 'wp-redirects'] } }),
        });
      } catch (cause) {
        throw new WpClientError('network_error', 'WordPress REST resolve-page unreachable', undefined, cause);
      }
      if (res.status >= 500) {
        throw new WpClientError('http_error', 'WordPress REST resolve-page server error', res.status);
      }
      if (!res.ok) {
        return { kind: 'not_found' };
      }
      const parsed = (await res.json()) as WpDynamicPageResolution;
      if (!parsed || typeof parsed !== 'object' || !('kind' in parsed)) {
        return { kind: 'not_found' };
      }
      if (parsed.kind === 'redirect' && (!parsed.to || !parsed.to.startsWith('/'))) {
        return { kind: 'not_found' };
      }
      return parsed;
    },
    {
      preview: options.preview,
      staleWindowMs: options.staleWindowMs,
      isConfirmedEmptyOrRemoved: (val) => val.kind === 'not_found',
    },
  );

  return data;
}
