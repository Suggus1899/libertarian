import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import { getWpPageData } from '../lib/wp-pages';
import { WpClientError, wpQuery } from '../lib/wordpress';

const originalFetch = global.fetch;
const originalGraphqlUrl = process.env.WP_GRAPHQL_URL;

afterEach(() => {
  global.fetch = originalFetch;
  if (originalGraphqlUrl === undefined) {
    delete process.env.WP_GRAPHQL_URL;
  } else {
    process.env.WP_GRAPHQL_URL = originalGraphqlUrl;
  }
});

function mockGraphqlResponse(nodes: unknown[], requests?: Array<Record<string, unknown>>) {
  process.env.WP_GRAPHQL_URL = 'https://wordpress.example.test/graphql';
  global.fetch = async (_input, init) => {
    if (requests && typeof init?.body === 'string') {
      requests.push(JSON.parse(init.body) as Record<string, unknown>);
    }
    return new Response(JSON.stringify({ data: { pages: { nodes } } }), {
      status: 200,
      headers: { 'Content-Type': 'application/json' },
    });
  };
}

function mockGraphqlBody(body: unknown, status = 200) {
  process.env.WP_GRAPHQL_URL = 'https://wordpress.example.test/graphql';
  global.fetch = async () =>
    new Response(JSON.stringify(body), {
      status,
      headers: { 'Content-Type': 'application/json' },
    });
}

const homePage = (data: string | null, version: number | null = 1) => ({
  databaseId: 41,
  slug: 'inicio',
  title: 'Inicio',
  content: null,
  lfPageKey: 'home',
  lfPageData: data,
  lfPageDataVersion: version,
});

test('returns available page data and preserves transitional fallback fields', async () => {
  mockGraphqlResponse([
    homePage(JSON.stringify({ hero: { h1: 'WordPress', ctaPrimary: 'Explorar' } })),
  ]);

  const data = await getWpPageData('es', 'home', {
    hero: { h1: 'Local', ctaPrimary: 'Fallback', ctaSecondary: 'Conocer más' },
  });

  assert.equal(data.wpStatus, 'available');
  assert.equal(data.wpDataVersion, 1);
  assert.equal(data.hero.h1, 'WordPress');
  assert.equal(data.hero.ctaPrimary, 'Explorar');
  assert.equal(data.hero.ctaSecondary, 'Conocer más');
});

test('requests English pages with the WordPress EN locale and returns typed content', async () => {
  const requests: Array<Record<string, unknown>> = [];
  mockGraphqlResponse(
    [homePage(JSON.stringify({ hero: { h1: 'WordPress English' } }))],
    requests,
  );

  const data = await getWpPageData('en', 'home', { hero: { h1: 'Local fallback' } });

  assert.equal(data.wpStatus, 'available');
  assert.equal(data.hero.h1, 'WordPress English');
  assert.equal((requests[0]?.variables as Record<string, unknown>)?.language, 'EN');
});

test('preserves donation destinations from WordPress and honors an intentionally empty methods list', async () => {
  const donationPage = {
    databaseId: 52,
    slug: 'donar',
    title: 'Donar',
    content: null,
    lfPageKey: 'donar',
    lfPageData: JSON.stringify({
      donatePage: {
        methods: [{ name: 'Online support', description: 'Contribute securely', url: 'https://donate.example.org/' }],
      },
    }),
    lfPageDataVersion: 1,
  };
  const fallback = {
    donatePage: {
      pageTitle: 'Donate',
      methods: [{ name: 'Fallback method', description: 'Local fallback' }],
    },
  };
  mockGraphqlResponse([donationPage]);

  const linked = await getWpPageData('es', 'donar', fallback);
  assert.deepEqual(linked.donatePage.methods, [
    { name: 'Online support', description: 'Contribute securely', url: 'https://donate.example.org/' },
  ]);

  donationPage.lfPageData = JSON.stringify({ donatePage: { methods: [] } });
  mockGraphqlResponse([donationPage]);

  const empty = await getWpPageData('es', 'donar', fallback);
  assert.deepEqual(empty.donatePage.methods, []);
});

test('reads featured-item counts from WordPress page settings', async () => {
  mockGraphqlResponse([{
    databaseId: 61,
    slug: 'servicios',
    title: 'Services',
    content: null,
    lfPageKey: 'servicios',
    lfPageData: JSON.stringify({ servicesHeader: { featuredCount: 5 } }),
    lfPageDataVersion: 1,
  }]);

  const data = await getWpPageData('en', 'servicios', { servicesHeader: { featuredCount: 3 } });

  assert.equal(data.servicesHeader.featuredCount, 5);
});

test('distinguishes an empty page from a retired page key', async () => {
  mockGraphqlResponse([homePage(null)]);
  const empty = await getWpPageData('es', 'home', { hero: { h1: 'Fallback' } });
  assert.equal(empty.wpStatus, 'empty');

  mockGraphqlResponse([]);
  const retired = await getWpPageData('es', 'home', { hero: { h1: 'Fallback' } });
  assert.equal(retired.wpStatus, 'retired');
  assert.equal(retired.hero.h1, 'Fallback');
});

test('marks malformed, unknown-section, and unsupported-version payloads invalid', async () => {
  mockGraphqlResponse([homePage('{invalid json')]);
  const malformed = await getWpPageData('es', 'home', { hero: { h1: 'Fallback' } });
  assert.equal(malformed.wpStatus, 'invalid');
  assert.equal(malformed.wpError, 'invalid_json');

  mockGraphqlResponse([homePage(JSON.stringify({ hidden: { value: 'unknown' } }))]);
  const unknownSection = await getWpPageData('es', 'home', { hero: { h1: 'Fallback' } });
  assert.equal(unknownSection.wpStatus, 'invalid');
  assert.equal(unknownSection.wpError, 'invalid_data');

  mockGraphqlResponse([homePage(JSON.stringify({ hero: { h1: 'Future' } }), 2)]);
  const unsupportedVersion = await getWpPageData('es', 'home', { hero: { h1: 'Fallback' } });
  assert.equal(unsupportedVersion.wpStatus, 'invalid');
  assert.equal(unsupportedVersion.wpError, 'invalid_data');
});

test('reports an unconfigured WordPress connection without making a request', async () => {
  delete process.env.WP_GRAPHQL_URL;
  global.fetch = async () => {
    throw new Error('fetch should not run');
  };

  const data = await getWpPageData('en', 'home', { hero: { h1: 'Fallback' } });
  assert.equal(data.wpStatus, 'unconfigured');
  assert.equal(data.wpError, undefined);
});

test('reports network failures with a typed connection state', async () => {
  process.env.WP_GRAPHQL_URL = 'https://wordpress.example.test/graphql';
  global.fetch = async () => {
    throw new TypeError('network unavailable');
  };

  const data = await getWpPageData('en', 'home', { hero: { h1: 'Fallback' } });
  assert.equal(data.wpStatus, 'connection_error');
  assert.equal(data.wpError, 'network_error');
});

test('wpQuery classifies transport and GraphQL failures without exposing response bodies', async () => {
  await assert.rejects(wpQuery('query { hello }'), (error: unknown) =>
    error instanceof WpClientError && error.code === 'not_configured',
  );

  process.env.WP_GRAPHQL_URL = 'https://wordpress.example.test/graphql';
  global.fetch = async () => new Response('upstream failure', { status: 503 });
  await assert.rejects(wpQuery('query { hello }'), (error: unknown) =>
    error instanceof WpClientError && error.code === 'http_error' && error.httpStatus === 503,
  );

  global.fetch = async () => new Response('not-json', { status: 200 });
  await assert.rejects(wpQuery('query { hello }'), (error: unknown) =>
    error instanceof WpClientError && error.code === 'invalid_json',
  );

  mockGraphqlBody({ errors: [{ message: 'private endpoint detail' }] });
  await assert.rejects(wpQuery('query { hello }'), (error: unknown) =>
    error instanceof WpClientError &&
      error.code === 'graphql_error' &&
      !error.message.includes('private endpoint detail'),
  );

  mockGraphqlBody({});
  await assert.rejects(wpQuery('query { hello }'), (error: unknown) =>
    error instanceof WpClientError && error.code === 'missing_data',
  );
});
