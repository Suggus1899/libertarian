export type WpLocale = 'es' | 'en';
export type WpLanguageEnum = 'ES' | 'EN';

export type WpClientErrorCode =
  | 'not_configured'
  | 'network_error'
  | 'http_error'
  | 'invalid_json'
  | 'invalid_data'
  | 'graphql_error'
  | 'missing_data';

export class WpClientError extends Error {
  readonly cause?: unknown;

  constructor(
    readonly code: WpClientErrorCode,
    message: string,
    readonly httpStatus?: number,
    cause?: unknown,
  ) {
    super(message);
    this.name = 'WpClientError';
    this.cause = cause;
  }
}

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
    throw new WpClientError('not_configured', 'WordPress GraphQL is not configured');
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

  let res: Response;
  try {
    res = await fetch(endpoint, fetchInit);
  } catch (cause) {
    throw new WpClientError('network_error', 'WordPress GraphQL could not be reached', undefined, cause);
  }

  if (!res.ok) {
    throw new WpClientError('http_error', 'WordPress GraphQL returned an HTTP error', res.status);
  }

  let json: {
    data?: T;
    errors?: Array<{ message?: string }>;
  };
  try {
    json = (await res.json()) as typeof json;
  } catch (cause) {
    throw new WpClientError('invalid_json', 'WordPress GraphQL returned invalid JSON', undefined, cause);
  }

  if (json.errors?.length) {
    throw new WpClientError('graphql_error', 'WordPress GraphQL returned query errors');
  }

  if (!json.data) {
    throw new WpClientError('missing_data', 'WordPress GraphQL response is missing data');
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
  let res: Response;
  try {
    res = await fetch(`${baseUrl}${cleanPath}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-LF-Secret': secret,
      },
      body: JSON.stringify(body),
      cache: 'no-store',
    });
  } catch (cause) {
    throw new WpClientError('network_error', 'WordPress REST could not be reached', undefined, cause);
  }

  if (!res.ok) {
    throw new WpClientError('http_error', `WordPress REST ${cleanPath} returned an HTTP error`, res.status);
  }

  try {
    return (await res.json()) as T;
  } catch (cause) {
    throw new WpClientError('invalid_json', `WordPress REST ${cleanPath} returned invalid JSON`, undefined, cause);
  }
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
