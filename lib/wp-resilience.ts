import { WpClientError } from './wordpress';

export class WpServiceUnavailableError extends Error {
  readonly statusCode = 503;

  constructor(message = 'WordPress CMS is temporarily unavailable and no fresh snapshot is available') {
    super(message);
    this.name = 'WpServiceUnavailableError';
  }
}

function isOutageError(err: unknown): boolean {
  if (err instanceof WpClientError) {
    if (err.code === 'network_error') return true;
    if (err.code === 'http_error') return !err.httpStatus || err.httpStatus >= 500;
    return false;
  }
  return !(err instanceof TypeError && err.message.includes('cursor'));
}

interface SnapshotEntry<T = unknown> {
  value: T;
  storedAt: number;
}

const DEFAULT_STALE_WINDOW_MS = (() => {
  const raw = Number(process.env.WP_STALE_WINDOW_MS ?? '');
  return Number.isFinite(raw) && raw >= 0 ? raw : 15 * 60 * 1000;
})();

const globalForSnapshots = globalThis as typeof globalThis & {
  __lfWpSnapshots?: Map<string, SnapshotEntry>;
};

function getSnapshotStore(): Map<string, SnapshotEntry> {
  if (!globalForSnapshots.__lfWpSnapshots) {
    globalForSnapshots.__lfWpSnapshots = new Map<string, SnapshotEntry>();
  }
  return globalForSnapshots.__lfWpSnapshots;
}

export function setWpSnapshot<T>(key: string, value: T, now = Date.now()): void {
  const store = getSnapshotStore();
  if (store.size > 500) {
    const oldest = store.keys().next().value;
    if (oldest !== undefined) store.delete(oldest);
  }
  store.set(key, { value, storedAt: now });
}

export function purgeWpSnapshots(keys?: string[]): void {
  const store = getSnapshotStore();
  if (!keys || keys.length === 0) {
    store.clear();
    return;
  }
  for (const key of keys) {
    store.delete(key);
  }
}

export function purgeWpSnapshotsByPrefix(prefix: string): void {
  const store = getSnapshotStore();
  for (const key of Array.from(store.keys())) {
    if (key.startsWith(prefix)) {
      store.delete(key);
    }
  }
}

export async function withWpResilience<T>(
  key: string,
  fetcher: () => Promise<T>,
  options: {
    preview?: boolean;
    staleWindowMs?: number;
    now?: number;
    isConfirmedEmptyOrRemoved?: (value: T) => boolean;
  } = {},
): Promise<{ data: T; stale: boolean }> {
  if (options.preview) {
    const live = await fetcher();
    return { data: live, stale: false };
  }

  const now = options.now ?? Date.now();
  const maxAge = options.staleWindowMs ?? DEFAULT_STALE_WINDOW_MS;

  try {
    const data = await fetcher();
    if (options.isConfirmedEmptyOrRemoved?.(data)) {
      purgeWpSnapshots([key]);
    } else {
      setWpSnapshot(key, data, now);
    }
    return { data, stale: false };
  } catch (err) {
    if (!isOutageError(err)) {
      throw err;
    }
    const entry = getSnapshotStore().get(key) as SnapshotEntry<T> | undefined;
    if (entry && maxAge > 0 && now - entry.storedAt <= maxAge) {
      return { data: entry.value, stale: true };
    }
    throw new WpServiceUnavailableError(
      err instanceof Error ? err.message : 'WordPress CMS unreachable',
    );
  }
}
