import assert from 'node:assert/strict';
import test from 'node:test';
import { spawnSync } from 'node:child_process';
import { getWpPageData } from '../lib/wp-pages';

test('strictCms excludes local messages/* editorial demo copy when WP page is empty or retired', async () => {
  const prevGraphql = process.env.WP_GRAPHQL_URL;
  const origFetch = globalThis.fetch;
  process.env.WP_GRAPHQL_URL = 'https://wp.example.test/graphql';

  try {
    // WordPress has an intentionally empty page without lf_page_data
    globalThis.fetch = async () =>
      new Response(
        JSON.stringify({
          data: {
            pages: {
              nodes: [
                {
                  databaseId: 35,
                  slug: 'donar',
                  title: 'Donar',
                  content: '',
                  lfPageKey: 'donar',
                  lfPageData: null,
                  lfPageDataVersion: 1,
                },
              ],
            },
          },
        }),
        { status: 200, headers: { 'Content-Type': 'application/json' } },
      );

    const data = await getWpPageData(
      'es',
      'donar',
      {
        donatePage: {
          pageTitle: 'Demo Fallback Title',
          eyebrow: 'Demo Eyebrow',
          h1: 'Demo Heading',
          intro: 'Demo Intro',
          methodsTitle: 'Demo Methods',
          methods: [{ name: 'Demo Bank', description: 'Demo Desc' }],
          cta: 'Demo CTA',
        },
      },
      { strictCms: true },
    );

    assert.equal(data.wpStatus, 'empty');
    assert.equal(data.donatePage.pageTitle, '');
    assert.equal(data.donatePage.h1, '');
    assert.deepEqual(data.donatePage.methods, []);
  } finally {
    globalThis.fetch = origFetch;
    if (prevGraphql === undefined) delete process.env.WP_GRAPHQL_URL;
    else process.env.WP_GRAPHQL_URL = prevGraphql;
  }
});

test('legacy initial migration script refuses accidental write execution without opt-in flag', () => {
  const res = spawnSync(process.execPath, ['--import', 'tsx', 'scripts/migrate-to-wp.ts'], {
    encoding: 'utf-8',
  });
  assert.notEqual(res.status, 0);
  assert.match(res.stderr + res.stdout, /Migración bloqueada/);
});
