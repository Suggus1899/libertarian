import { NextResponse } from 'next/server';
import { getEssays } from '@/lib/essays';

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const locale = searchParams.get('locale') === 'en' ? 'en' : 'es';
  const typeFilter = searchParams.get('type');
  const limitParam = Number(searchParams.get('limit') ?? '50');
  const limit = Number.isFinite(limitParam) && limitParam > 0 ? Math.min(limitParam, 100) : 50;

  let items = await getEssays(locale);

  if (typeFilter === 'ensayo' || typeFilter === 'opinion') {
    items = items.filter((item) => item.type === typeFilter);
  }

  return NextResponse.json(
    {
      locale,
      count: Math.min(items.length, limit),
      items: items.slice(0, limit).map((item) => ({
        slug: item.slug,
        title: item.title,
        description: item.description,
        category: item.category,
        type: item.type,
        author: item.author,
        date: item.date,
        readingTime: item.readingTime,
        featuredImage: item.featuredImage,
        views: item.views ?? 0,
        publishedAt: item.publishedAt?.toISOString() ?? null,
      })),
    },
    {
      headers: {
        'Cache-Control': 'public, s-maxage=300, stale-while-revalidate=600',
      },
    },
  );
}
