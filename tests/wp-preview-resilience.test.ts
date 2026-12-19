import assert from 'node:assert/strict';
import test from 'node:test';
import { signPreviewToken, verifySignedPreviewToken } from '../lib/wp-preview';
import {
  purgeWpSnapshots,
  withWpResilience,
  WpServiceUnavailableError,
} from '../lib/wp-resilience';
import { collectRevalidationTargets } from '../app/api/revalidate/route';
import { buildWpSeoMetadata } from '../lib/wp-seo-meta';

test('signed preview tokens enforce signature, expiration, and safe localized destinations', () => {
  const secret = 'test-preview-secret-123';
  const now = 1_700_000_000;
  const token = signPreviewToken(
    {
      id: 42,
      postType: 'lf_service',
      locale: 'en',
      target: '/en/services?preview_highlight=42',
      nonce: 'n123456',
      nowSec: now,
      ttlSeconds: 300,
    },
    secret,
  );

  const ok = verifySignedPreviewToken(token, secret, now + 60);
  assert.equal(ok.valid, true);
  if (ok.valid) {
    assert.equal(ok.claims.id, 42);
    assert.equal(ok.claims.target, '/en/services?preview_highlight=42');
  }

  const expired = verifySignedPreviewToken(token, secret, now + 301);
  assert.equal(expired.valid, false);
  if (!expired.valid) assert.equal(expired.reason, 'expired_token');

  const tampered = verifySignedPreviewToken(`${token}x`, secret, now + 10);
  assert.equal(tampered.valid, false);

  const unsafeToken = signPreviewToken(
    {
      id: 42,
      postType: 'post',
      locale: 'es',
      target: 'https://evil.example/phish',
      nonce: 'n999',
      nowSec: now,
    },
    secret,
  );
  const unsafe = verifySignedPreviewToken(unsafeToken, secret, now + 10);
  assert.equal(unsafe.valid, false);
});

test('resilience serves bounded stale snapshot on CMS outage, returns 503 past window, and purges on confirmed deletion', async () => {
  purgeWpSnapshots();
  const key = 'essay:es:resilience-qa';

  const initial = await withWpResilience(
    key,
    async () => ({ title: 'Ensayo Válido' }),
    { now: 1000, staleWindowMs: 5000 },
  );
  assert.equal(initial.stale, false);

  // Within stale window on CMS error -> serves last valid snapshot
  const degraded = await withWpResilience(
    key,
    async () => {
      throw new Error('ECONNREFUSED');
    },
    { now: 4000, staleWindowMs: 5000 },
  );
  assert.equal(degraded.stale, true);
  assert.deepEqual(degraded.data, { title: 'Ensayo Válido' });

  // Beyond stale window -> throws WpServiceUnavailableError (HTTP 503)
  await assert.rejects(
    () =>
      withWpResilience(
        key,
        async () => {
          throw new Error('ECONNREFUSED');
        },
        { now: 7000, staleWindowMs: 5000 },
      ),
    (err: unknown) => err instanceof WpServiceUnavailableError && err.statusCode === 503,
  );

  // Confirmed deletion purges snapshot immediately so outdated copy never comes back
  await withWpResilience(key, async () => ({ title: 'Re-cached' }), { now: 10_000, staleWindowMs: 5000 });
  const deleted = await withWpResilience<{ title: string } | null>(
    key,
    async () => null,
    { now: 11_000, staleWindowMs: 5000, isConfirmedEmptyOrRemoved: (v) => v === null },
  );
  assert.equal(deleted.data, null);

  await assert.rejects(
    () =>
      withWpResilience(
        key,
        async () => {
          throw new Error('ECONNREFUSED');
        },
        { now: 12_000, staleWindowMs: 5000 },
      ),
    WpServiceUnavailableError,
  );
});

test('revalidation target plan covers old and new slugs, collections, RSS, sitemap, and removal purge', () => {
  const plan = collectRevalidationTargets({
    postType: 'post',
    action: 'delete',
    slug: 'nuevo-slug',
    oldSlug: 'viejo-slug',
  });
  assert.equal(plan.purgeAllSnapshots, true);
  assert.ok(plan.paths.some((p) => p.path === '/es/ensayos/nuevo-slug'));
  assert.ok(plan.paths.some((p) => p.path === '/es/ensayos/viejo-slug'));
  assert.ok(plan.paths.some((p) => p.path === '/sitemap.xml'));
  assert.ok(plan.paths.some((p) => p.path === '/rss.xml'));
});

test('SEO metadata prioritizes Yoast fields, falls back to WP global identity, and marks preview noindex', () => {
  const meta = buildWpSeoMetadata({
    locale: 'es',
    title: 'Fallback Title',
    seoTitle: 'Yoast Custom Title',
    description: '',
    seoDescription: '',
    canonical: 'https://libertarianforum.org/es/test',
    preview: true,
    siteSettings: {
      identity: {
        name: 'LF Custom Name',
        shortName: 'LF',
        tagline: '',
        description: 'Global WP Description',
        contactEmail: 'info@libertarianforum.org',
        logoUrl: null,
        logoMime: null,
        logoAlt: '',
        emblemUrl: null,
        iconUrl: null,
        iconMime: null,
        ogImageUrl: 'https://cdn.example/og.png',
      },
      appearance: {
        accentLight: '#8a660a',
        accentDark: '#d4af37',
        fontFamily: 'brand',
        fontScale: 1,
        spacingScale: 1,
        buttonStyle: 'square',
      },
      social: { instagram: '', twitter: '', linkedin: '' },
      texts: {},
      menus: { primary: [], footer: [] },
    },
  });

  assert.deepEqual(meta.title, { absolute: 'Yoast Custom Title' });
  assert.equal(meta.description, 'Global WP Description');
  assert.deepEqual(meta.robots, { index: false, follow: false });
  assert.deepEqual(meta.openGraph?.images, ['https://cdn.example/og.png']);
});
