import { timingSafeEqual } from 'node:crypto';
import { revalidatePath, revalidateTag } from 'next/cache';
import { NextResponse } from 'next/server';

interface RevalidatePayload {
  id?: number;
  postType?: string;
  slug?: string;
  locale?: string;
  pageKey?: string;
  siteSettings?: boolean;
}

function safeCompare(a: string, b: string): boolean {
  const bufA = Buffer.from(a);
  const bufB = Buffer.from(b);
  if (bufA.length !== bufB.length) return false;
  return timingSafeEqual(bufA, bufB);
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

  const tags = new Set<string>(['wp-content']);

  if (body.siteSettings) {
    tags.add('wp-site-settings');
    revalidatePath('/es', 'layout');
    revalidatePath('/en', 'layout');
  } else if (body.postType === 'post') {
    tags.add('wp-posts');
    tags.add('wp-posts-es');
    tags.add('wp-posts-en');
    if (body.slug) {
      tags.add(`wp-post-${body.slug}`);
      revalidatePath(`/es/ensayos/${body.slug}`);
      revalidatePath(`/en/essays/${body.slug}`);
    }
    revalidatePath('/es');
    revalidatePath('/en');
    revalidatePath('/es/ensayos');
    revalidatePath('/en/essays');
    revalidatePath('/sitemap.xml');
    revalidatePath('/rss.xml');
  } else {
    tags.add('wp-pages');
    tags.add('wp-pages-es');
    tags.add('wp-pages-en');
    tags.add('wp-services');
    tags.add('wp-services-es');
    tags.add('wp-services-en');
    tags.add('wp-team');
    tags.add('wp-team-es');
    tags.add('wp-team-en');
    tags.add('wp-resources');
    tags.add('wp-resources-es');
    tags.add('wp-resources-en');
    revalidatePath('/es', 'layout');
    revalidatePath('/en', 'layout');
  }

  for (const tag of tags) {
    revalidateTag(tag, { expire: 0 });
  }

  return NextResponse.json({
    ok: true,
    revalidated: Array.from(tags),
  });
}
