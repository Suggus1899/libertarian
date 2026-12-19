import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import { getEssays, getEssayBySlug, getEssayFacets } from '../lib/essays';
import { getWpServices, getWpTeam, getWpResources } from '../lib/wp-pages';
import { GET as list } from '../app/api/essays/route';
import { GET as rss } from '../app/rss.xml/route';
import sitemap from '../app/sitemap';

const original = global.fetch;
const url = process.env.WP_GRAPHQL_URL;

afterEach(() => {
  global.fetch = original;
  if (url === undefined) delete process.env.WP_GRAPHQL_URL;
  else process.env.WP_GRAPHQL_URL = url;
});

function mock(options: { empty?: boolean; stalled?: boolean } = {}) {
  process.env.WP_GRAPHQL_URL = 'https://wp.example.test/graphql';
  global.fetch = async (_url, init) => {
    const { query, variables } = JSON.parse(String(init?.body));
    const response = (data: unknown) => Response.json({ data });
    if (query.includes('FeedLimit')) return response({ lfRssLimit: 7 });
    if (query.includes('GetPostBySlug')) {
      return response({ post: { slug: 'draft', status: 'draft', lfVisible: true, language: { slug: 'es' } } });
    }
    const field = query.match(/(posts|lfTeamMembers|lfServices|lfResources)\(first:/)?.[1];
    assert.ok(field);
    assert.match(query, /after: \$after/);
    assert.match(query, /status: PUBLISH/);
    assert.doesNotMatch(query, /\bseo\b/);
    const locale = variables.language.toLowerCase();
    const size = options.empty ? 0 : field === 'posts' ? 101 : 51;
    const nodes = Array.from({ length: size }, (_, index) => ({
      databaseId: index + 1, lfVisible: true, status: 'publish', language: { slug: locale },
      slug: locale + '-article-' + index, title: 'Title ' + index, customAuthor: 'Author ' + (index % 3),
      categories: { nodes: [{ name: 'Main' }, { name: 'Secondary' }] },
      articleTypes: { nodes: [{ slug: index % 2 ? 'ensayo' : 'opinion' }] },
      featuredImage: { node: { altText: 'Alt ' + index } },
    }));
    const base = nodes[0];
    const rows = !size ? [] : [
      { ...base, databaseId: 500, status: 'draft' },
      { ...base, databaseId: 501, language: { slug: locale === 'es' ? 'en' : 'es' } },
      { ...base, databaseId: 502, lfVisible: false },
      ...nodes,
    ];
    const start = Number(variables.after ?? 0);
    const edges = rows.slice(start, start + 50).map((node, i) => ({ node, cursor: String(start + i + 1) }));
    const pageInfo = { endCursor: options.stalled ? '50' : edges.at(-1)?.cursor, hasNextPage: start + 50 < rows.length };
    return response({ [field]: { edges, pageInfo } });
  };
}

test('both locales traverse 101 posts and 51 items per collection, excluding drafts, hidden and wrong-language records', async () => {
  mock();
  for (const locale of ['es', 'en']) {
    const posts = await getEssays(locale);
    assert.equal(posts.length, 101);
    assert.equal(posts.at(-1)?.slug, locale + '-article-100');
    assert.equal((await getWpTeam(locale)).at(50)?.photoAlt, 'Alt 50');
    assert.equal((await getWpServices(locale)).length, 51);
    assert.equal((await getWpResources(locale)).length, 51);
    assert.equal((await getWpResources(locale, 13)).length, 13);
    assert.deepEqual((await getEssayFacets(locale)).categories, ['Main', 'Secondary']);
  }
  assert.equal((await sitemap()).filter(item => item.url.includes('-article-')).length, 202);
  assert.equal(((await (await rss()).text()).match(/<item>/g) ?? []).length, 7);
});

test('API advances from the last matching cursor across batches with secondary category, type, author and search', async () => {
  mock();
  const slugs = [];
  const url = new URL('https://example.test/api/essays?locale=en&type=opinion&category=Secondary&autor=Author+0&q=TITLE&limit=4');
  for (let i = 0; i < 10; i++) {
    const { pageInfo, items, count } = await (await list(new Request(url))).json();
    assert.equal(count, items.length);
    for (const item of items) {
      assert.equal(item.contentHtml, undefined);
      slugs.push(item.slug);
    }
    if (!pageInfo.hasNextPage) break;
    url.searchParams.set('after', pageInfo.endCursor);
  }
  assert.deepEqual(slugs, Array.from({ length: 17 }, (_, i) => 'en-article-' + (i * 6)));
  assert.equal((await list(new Request('https://example.test/api/essays?limit=0'))).status, 400);
});

test('empty configured CMS never revives examples and draft detail requires preview', async () => {
  mock({ empty: true });
  for (const load of [getEssays, getWpTeam, getWpResources, getWpServices]) {
    assert.deepEqual(await load('es'), []);
  }
  assert.equal(await getEssayBySlug('es', 'draft'), null);
  assert.equal(await getEssayBySlug('en', 'draft', { preview: true }), null);
  assert.equal((await getEssayBySlug('es', 'draft', { preview: true }))?.slug, 'draft');
});

test('stalled cursor fails explicitly instead of looping or serving partial results', async () => {
  mock({ stalled: true });
  await assert.rejects(getEssays('es'), /cursor did not advance/);
});
