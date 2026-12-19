import { NextResponse } from 'next/server';
import { getEssayPage } from '@/lib/essays';
import { withWpResilience, WpServiceUnavailableError } from '@/lib/wp-resilience';

export async function GET(request: Request) {
  const params = new URL(request.url).searchParams;
  const locale = params.get('locale') === 'en' ? 'en' : 'es';
  const type = params.get('type');
  const limit = Number(params.get('limit') ?? 50);
  const after = params.get('after');
  if (!Number.isInteger(limit) || limit < 1 || (after && (after.length > 256 || !/^[\w+=/-]+$/.test(after)))) {
    return NextResponse.json({ error: 'Invalid pagination' }, { status: 400 });
  }

  const filterKey = `${type || 'all'}:${params.get('category') ?? ''}:${params.get('autor') ?? ''}:${params.get('q') ?? ''}:${limit}:${after ?? ''}`;
  try {
    const { data: page, stale } = await withWpResilience(
      `essays:api:${locale}:${filterKey}`,
      () =>
        getEssayPage(
          locale,
          {
            type: type === 'ensayo' || type === 'opinion' ? type : undefined,
            category: params.get('category') ?? '',
            author: params.get('autor') ?? '',
            q: params.get('q') ?? '',
          },
          Math.min(limit, 100),
          after,
        ),
    );

    return NextResponse.json(
      { locale, count: page.items.length, stale, ...page },
      {
        headers: {
          'Cache-Control': stale
            ? 'public, s-maxage=30, stale-while-revalidate=60'
            : 'public, s-maxage=300, stale-while-revalidate=600',
        },
      },
    );
  } catch (err) {
    if (err instanceof WpServiceUnavailableError) {
      return NextResponse.json({ error: 'CMS unavailable', code: 503 }, { status: 503 });
    }
    throw err;
  }
}
