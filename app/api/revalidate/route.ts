import { timingSafeEqual } from 'node:crypto';
import { revalidatePath, revalidateTag } from 'next/cache';
import { NextResponse } from 'next/server';
import { purgeWpSnapshots, purgeWpSnapshotsByPrefix } from '@/lib/wp-resilience';

export interface RevalidatePayload {
  id?: number;
  postType?: string;
  action?: string;
  slug?: string;
  oldSlug?: string;
  uriPath?: string;
  oldPath?: string;
  locale?: string;
  pageKey?: string;
  siteSettings?: boolean;
  media?: boolean;
  purgeAll?: boolean;
}

function safeCompare(a: string, b: string): boolean {
  const bufA = Buffer.from(a);
  const bufB = Buffer.from(b);
  if (bufA.length !== bufB.length) return false;
  return timingSafeEqual(bufA, bufB);
}

export function collectRevalidationTargets(body: RevalidatePayload): {
  tags: string[];
  paths: Array<{ path: string; type?: 'layout' | 'page' }>;
  purgePrefixes: string[];
  purgeAllSnapshots: boolean;
} {
  const tags = new Set<string>(['wp-content']);
  const paths: Array<{ path: string; type?: 'layout' | 'page' }> = [];
  const purgePrefixes = new Set<string>();
  const isRemoval = body.action === 'delete' || body.action === 'unpublish' || body.action === 'trash';

  if (body.purgeAll) {
    [
      'wp-site-settings',
      'wp-form-schema',
      'wp-redirects',
      'wp-posts',
      'wp-posts-es',
      'wp-posts-en',
      'wp-pages',
      'wp-pages-es',
      'wp-pages-en',
      'wp-services',
      'wp-services-es',
      'wp-services-en',
      'wp-team',
      'wp-team-es',
      'wp-team-en',
      'wp-resources',
      'wp-resources-es',
      'wp-resources-en',
    ].forEach((t) => tags.add(t));
    paths.push({ path: '/es', type: 'layout' }, { path: '/en', type: 'layout' });
    paths.push({ path: '/sitemap.xml' }, { path: '/rss.xml' });
    return {
      tags: Array.from(tags),
      paths,
      purgePrefixes: ['*'],
      purgeAllSnapshots: true,
    };
  }

  if (body.siteSettings) {
    tags.add('wp-site-settings');
    tags.add('wp-form-schema');
    tags.add('wp-redirects');
    purgePrefixes.add('settings:');
    paths.push({ path: '/es', type: 'layout' }, { path: '/en', type: 'layout' });
  } else if (body.media) {
    ['wp-pages', 'wp-posts', 'wp-team', 'wp-resources'].forEach((t) => tags.add(t));
    paths.push({ path: '/es', type: 'layout' }, { path: '/en', type: 'layout' });
  } else if (body.postType === 'post' || body.postType === 'term') {
    tags.add('wp-posts');
    tags.add('wp-posts-es');
    tags.add('wp-posts-en');
    tags.add('wp-pages');
    tags.add('wp-redirects');
    purgePrefixes.add('essay:');
    purgePrefixes.add('essays:');
    if (body.slug) {
      tags.add(`wp-post-${body.slug}`);
      paths.push({ path: `/es/ensayos/${body.slug}` }, { path: `/en/essays/${body.slug}` });
    }
    if (body.oldSlug) {
      tags.add(`wp-post-${body.oldSlug}`);
      paths.push({ path: `/es/ensayos/${body.oldSlug}` }, { path: `/en/essays/${body.oldSlug}` });
    }
    paths.push(
      { path: '/es' },
      { path: '/en' },
      { path: '/es/ensayos' },
      { path: '/en/essays' },
      { path: '/es/servicios' },
      { path: '/en/services' },
      { path: '/es/equipo' },
      { path: '/en/team' },
      { path: '/es/recursos' },
      { path: '/en/resources' },
      { path: '/sitemap.xml' },
      { path: '/rss.xml' },
    );
  } else {
    tags.add('wp-pages');
    tags.add('wp-pages-es');
    tags.add('wp-pages-en');
    tags.add('wp-redirects');
    tags.add('wp-services');
    tags.add('wp-services-es');
    tags.add('wp-services-en');
    tags.add('wp-team');
    tags.add('wp-team-es');
    tags.add('wp-team-en');
    tags.add('wp-resources');
    tags.add('wp-resources-es');
    tags.add('wp-resources-en');
    purgePrefixes.add('page:');
    purgePrefixes.add('pages:');
    purgePrefixes.add('dynamic:');
    purgePrefixes.add('collection:');
    if (body.uriPath && body.uriPath.startsWith('/')) {
      const locPrefix = body.locale === 'en' ? '/en' : '/es';
      paths.push({ path: `${locPrefix}${body.uriPath}` });
    }
    if (body.oldPath && body.oldPath.startsWith('/')) {
      const locPrefix = body.locale === 'en' ? '/en' : '/es';
      paths.push({ path: `${locPrefix}${body.oldPath}` });
    }
    paths.push(
      { path: '/es', type: 'layout' },
      { path: '/en', type: 'layout' },
      { path: '/sitemap.xml' },
    );
  }

  return {
    tags: Array.from(tags),
    paths,
    purgePrefixes: Array.from(purgePrefixes),
    purgeAllSnapshots: isRemoval,
  };
}

export async function POST(request: Request) {
  const expected = process.env.WP_REVALIDATE_SECRET?.trim() ?? '';
  const provided = request.headers.get('x-lf-revalidate-token')?.trim() ?? '';

  if (!expected || !provided || !safeCompare(expected, provided)) {
    return NextResponse.json({ ok: false, error: 'Unauthorized' }, { status: 401 });
  }

  let body: RevalidatePayload = {};
  try {
    body = (await request.json()) as RevalidatePayload;
  } catch {
    body = {};
  }

  const plan = collectRevalidationTargets(body);

  if (plan.purgeAllSnapshots) {
    purgeWpSnapshots();
  } else {
    for (const prefix of plan.purgePrefixes) {
      purgeWpSnapshotsByPrefix(prefix);
    }
  }

  for (const p of plan.paths) {
    revalidatePath(p.path, p.type);
  }
  for (const tag of plan.tags) {
    revalidateTag(tag, { expire: 0 });
  }

  return NextResponse.json({
    ok: true,
    revalidated: plan.tags,
    paths: plan.paths.map((p) => p.path),
  });
}
