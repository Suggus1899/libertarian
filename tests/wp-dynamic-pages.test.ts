import assert from 'node:assert/strict';
import test from 'node:test';
import {
  normalizeDynamicPath,
  resolveDynamicWpPage,
  sanitizeSlugSegments,
} from '../lib/wp-dynamic-pages';

test('dynamic page path helpers sanitize hierarchical segments safely', () => {
  assert.equal(sanitizeSlugSegments(['campanas-qa', 'Reforma-Fiscal!']), 'campanas-qa/reforma-fiscal');
  assert.equal(sanitizeSlugSegments(['..', '.', 'ok']), 'ok');
  assert.equal(normalizeDynamicPath('/campanas//reforma/'), '/campanas/reforma');
});

test('resolveDynamicWpPage handles redirects, localized pages, and 404 without mutating URLs', async () => {
  const prevGraph = process.env.WP_GRAPHQL_URL;
  const prevRest = process.env.WP_REST_URL;
  const origFetch = globalThis.fetch;

  process.env.WP_GRAPHQL_URL = 'http://wp.example.test/graphql';
  process.env.WP_REST_URL = 'http://wp.example.test/wp-json';

  try {
    globalThis.fetch = (async (input: string | URL) => {
      const url = String(input);
      if (url.includes('old-slug')) {
        return new Response(JSON.stringify({ kind: 'redirect', code: 301, to: '/en/campaigns/new-slug' }), { status: 200 });
      }
      if (url.includes('tax-reform')) {
        return new Response(
          JSON.stringify({
            kind: 'page',
            id: 501,
            status: 'publish',
            locale: 'en',
            title: 'Tax Reform',
            slug: 'tax-reform',
            path: '/campaigns/tax-reform',
            excerpt: 'English child page',
            contentHtml: '<p>Body</p>',
            breadcrumbs: [{ title: 'Campaigns', href: '/campaigns' }],
            translation: null,
            seo: { title: '', metaDesc: '' },
          }),
          { status: 200 },
        );
      }
      return new Response(JSON.stringify({ kind: 'not_found' }), { status: 200 });
    }) as typeof fetch;

    const redir = await resolveDynamicWpPage('en', ['campaigns', 'old-slug']);
    assert.deepEqual(redir, { kind: 'redirect', code: 301, to: '/en/campaigns/new-slug' });

    const page = await resolveDynamicWpPage('en', ['campaigns', 'tax-reform']);
    assert.equal(page.kind, 'page');
    if (page.kind === 'page') {
      assert.equal(page.title, 'Tax Reform');
      assert.equal(page.translation, null);
    }

    const missing = await resolveDynamicWpPage('en', ['missing', 'page']);
    assert.deepEqual(missing, { kind: 'not_found' });
  } finally {
    globalThis.fetch = origFetch;
    if (prevGraph === undefined) delete process.env.WP_GRAPHQL_URL;
    else process.env.WP_GRAPHQL_URL = prevGraph;
    if (prevRest === undefined) delete process.env.WP_REST_URL;
    else process.env.WP_REST_URL = prevRest;
  }
});
