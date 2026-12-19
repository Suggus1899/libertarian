import assert from 'node:assert/strict';
import test from 'node:test';
import {
  getWpSiteSettings,
  mergeWpMessageOverrides,
  WpSiteSettingsSchema,
  type WpSiteSettings,
} from '../lib/wp-site-settings';

const settingsFixture: WpSiteSettings = {
  identity: {
    name: 'Libertarian Forum',
    shortName: 'Libertarian',
    tagline: 'Property, freedom, progress!',
    description: 'A libertarian ideas laboratory.',
    contactEmail: 'info@example.org',
    logoUrl: null,
    logoMime: null,
    logoAlt: '',
    emblemUrl: null,
    iconUrl: null,
    iconMime: null,
    ogImageUrl: null,
  },
  appearance: {
    accentLight: '#806000',
    accentDark: '#e8b420',
    fontFamily: 'brand',
    fontScale: 1,
    spacingScale: 1,
    buttonStyle: 'square',
  },
  social: { instagram: '', twitter: '', linkedin: '' },
  texts: {
    nav: { contacto: 'Reach us' },
  },
  menus: {
    primary: [{
      id: 1,
      label: 'About',
      ariaLabel: 'About the organization',
      href: '/nosotros',
      external: false,
      target: '_self',
      cta: false,
      children: [{
        id: 2,
        label: 'Mission',
        ariaLabel: '',
        href: '/nosotros#mission',
        external: false,
        target: '_self',
        cta: false,
        children: [],
      }],
    }],
    footer: [
      { id: 'navigation', heading: 'Navigation', assigned: false, items: [] },
      { id: 'explore', heading: 'Explore', assigned: true, items: [] },
      { id: 'legal', heading: 'Legal', assigned: false, items: [] },
    ],
  },
};

test('the public site-settings contract accepts localized menus and style tokens', () => {
  const result = WpSiteSettingsSchema.safeParse(settingsFixture);
  assert.equal(result.success, true);
});

test('site-settings contract rejects unsafe menu destinations', () => {
  const invalid = structuredClone(settingsFixture);
  invalid.menus.primary[0].href = 'javascript:alert(1)';
  assert.equal(WpSiteSettingsSchema.safeParse(invalid).success, false);
});

test('footer menus preserve their three configurable groups and may hide an assigned empty group', () => {
  const result = WpSiteSettingsSchema.parse(settingsFixture);

  assert.deepEqual(result.menus.footer.map((group) => group.id), ['navigation', 'explore', 'legal']);
  assert.equal(result.menus.footer[1].assigned, true);
  assert.deepEqual(result.menus.footer[1].items, []);
});

test('site-settings contract adapts the previous single footer menu payload', () => {
  const legacyMenu = {
    id: 3,
    label: 'About',
    ariaLabel: '',
    href: '/nosotros',
    external: false,
    target: '_self' as const,
    cta: false,
    children: [],
  };
  const legacyPayload = structuredClone(settingsFixture) as unknown as {
    menus: { footer: unknown };
  };
  legacyPayload.menus.footer = [legacyMenu];

  const result = WpSiteSettingsSchema.safeParse(legacyPayload);

  assert.equal(result.success, true);
  if (result.success) {
    assert.equal(result.data.menus.footer[0].assigned, true);
    assert.deepEqual(result.data.menus.footer[0].items, [legacyMenu]);
    assert.equal(result.data.menus.footer[1].assigned, false);
  }
});

test('message overrides only replace keys that exist in the locale fallback', () => {
  const base = {
    nav: { contacto: 'Contact', openMenu: 'Open menu' },
    a11y: { skipToContent: 'Skip to content' },
  };
  const result = mergeWpMessageOverrides(base, {
    nav: { contacto: 'Reach us', injected: 'Unexpected content' },
    a11y: { skipToContent: 'Jump to main content' },
    extra: { secret: 'Not allowed' },
  });

  assert.deepEqual(result, {
    nav: { contacto: 'Reach us', openMenu: 'Open menu' },
    a11y: { skipToContent: 'Jump to main content' },
  });
});

test('published settings use cache tags and preview requests keep the secret server-side', async () => {
  const previousFetch = globalThis.fetch;
  const previousRestUrl = process.env.WP_REST_URL;
  const previousSecret = process.env.WP_API_SECRET;
  const calls: Array<{ url: string; init?: RequestInit }> = [];
  process.env.WP_REST_URL = 'https://cms.example.org/wp-json/';
  process.env.WP_API_SECRET = 'test-server-secret';
  globalThis.fetch = (async (input: URL | RequestInfo, init?: RequestInit) => {
    calls.push({ url: String(input), init });
    return new Response(JSON.stringify(settingsFixture), { status: 200 });
  }) as typeof fetch;

  try {
    assert.ok(await getWpSiteSettings('en'));
    assert.ok(await getWpSiteSettings('en', { preview: true }));
    assert.match(calls[0].url, /locale=en/);
    assert.match(calls[0].url, /lf\/v1\/site-settings/);
    assert.deepEqual(calls[0].init?.next, { revalidate: 300, tags: ['wp-site-settings'] });
    assert.equal((calls[0].init?.headers as Record<string, string>)['X-LF-Secret'], undefined);
    assert.match(calls[1].url, /preview=1/);
    assert.equal(calls[1].init?.cache, 'no-store');
    assert.equal((calls[1].init?.headers as Record<string, string>)['X-LF-Secret'], 'test-server-secret');
  } finally {
    globalThis.fetch = previousFetch;
    if (previousRestUrl === undefined) delete process.env.WP_REST_URL;
    else process.env.WP_REST_URL = previousRestUrl;
    if (previousSecret === undefined) delete process.env.WP_API_SECRET;
    else process.env.WP_API_SECRET = previousSecret;
  }
});
