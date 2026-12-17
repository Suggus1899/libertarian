export type WpLocale = 'es' | 'en';
export type WpLanguageEnum = 'ES' | 'EN';

export interface WpQueryOptions {
  tags?: string[];
  revalidate?: number | false;
  preview?: boolean;
}

export interface WpContactPayload {
  name: string;
  email: string;
  org?: string;
  country?: string;
  service?: string;
  message: string;
  locale: string;
}

export function normalizeLocale(locale: string): WpLocale {
  return locale === 'en' ? 'en' : 'es';
}

export function toWpLanguageEnum(locale: string): WpLanguageEnum {
  return locale === 'en' ? 'EN' : 'ES';
}

export function isWordPressConfigured(): boolean {
  return Boolean(process.env.WP_GRAPHQL_URL?.trim());
}

function getPreviewAuthHeader(): string | null {
  const user = process.env.WP_ADMIN_USER?.trim();
  const pass = process.env.WP_APP_PASSWORD?.trim();
  if (!user || !pass) return null;
  const encoded = Buffer.from(`${user}:${pass}`).toString('base64');
  return `Basic ${encoded}`;
}

export async function wpQuery<T>(
  query: string,
  variables: Record<string, unknown> = {},
  options: WpQueryOptions = {},
): Promise<T> {
  const endpoint = process.env.WP_GRAPHQL_URL?.trim();
  if (!endpoint) {
    throw new Error('WP_GRAPHQL_URL is not configured');
  }

  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
  };

  const fetchInit: RequestInit & { next?: { revalidate?: number | false; tags?: string[] } } = {
    method: 'POST',
    headers,
    body: JSON.stringify({ query, variables }),
  };

  if (options.preview) {
    const auth = getPreviewAuthHeader();
    if (auth) {
      headers.Authorization = auth;
    }
    fetchInit.cache = 'no-store';
  } else {
    fetchInit.next = {
      revalidate: options.revalidate ?? 3600,
      tags: options.tags ?? ['wp-content'],
    };
  }

  const res = await fetch(endpoint, fetchInit);
  if (!res.ok) {
    throw new Error(`WPGraphQL HTTP ${res.status}`);
  }

  const json = (await res.json()) as {
    data?: T;
    errors?: Array<{ message?: string }>;
  };

  if (json.errors?.length) {
    const msg = json.errors.map((e) => e.message ?? 'Unknown GraphQL error').join('; ');
    throw new Error(`WPGraphQL error: ${msg}`);
  }

  if (!json.data) {
    throw new Error('WPGraphQL response missing data');
  }

  return json.data;
}

export async function wpMutateRest<T = Record<string, unknown>>(
  path: string,
  body: unknown,
): Promise<T | null> {
  const baseUrl = process.env.WP_REST_URL?.trim().replace(/\/$/, '');
  const secret = process.env.WP_API_SECRET?.trim();
  if (!baseUrl || !secret) {
    return null;
  }

  const cleanPath = path.startsWith('/') ? path : `/${path}`;
  const res = await fetch(`${baseUrl}${cleanPath}`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-LF-Secret': secret,
    },
    body: JSON.stringify(body),
    cache: 'no-store',
  });

  if (!res.ok) {
    const detail = await res.text().catch(() => '');
    throw new Error(`WP REST ${cleanPath} HTTP ${res.status}: ${detail.slice(0, 200)}`);
  }

  return (await res.json()) as T;
}

export async function incrementEssayViews(wpId: number): Promise<number | null> {
  if (!Number.isInteger(wpId) || wpId <= 0) return null;
  try {
    const data = await wpMutateRest<{ views?: number }>(`/lf/v1/views/${wpId}`, {});
    return typeof data?.views === 'number' ? data.views : null;
  } catch {
    return null;
  }
}

export async function saveContactToWp(
  payload: WpContactPayload,
): Promise<{ saved: boolean; id?: number }> {
  const data = await wpMutateRest<{ saved?: boolean; id?: number }>('/lf/v1/contact', payload);
  if (!data) return { saved: false };
  return { saved: Boolean(data.saved), id: data.id };
}

export async function saveSubscriberToWp(payload: {
  email: string;
  locale: string;
}): Promise<{ saved: boolean; id?: number }> {
  const data = await wpMutateRest<{ saved?: boolean; id?: number }>('/lf/v1/subscribe', payload);
  if (!data) return { saved: false };
  return { saved: Boolean(data.saved), id: data.id };
}
