import { NextResponse } from 'next/server';
import { getEssayPage } from '@/lib/essays';

export async function GET(request: Request) {
  const params = new URL(request.url).searchParams;
  const locale = params.get('locale') === 'en' ? 'en' : 'es';
  const type = params.get('type');
  const limit = Number(params.get('limit') ?? 50);
  const after = params.get('after');
  if (!Number.isInteger(limit) || limit < 1 || (after && (after.length > 256 || !/^[\w+=/-]+$/.test(after)))) {
    return NextResponse.json({ error: 'Invalid pagination' }, { status: 400 });
  }
  const page = await getEssayPage(locale, {
    type: type === 'ensayo' || type === 'opinion' ? type : undefined,
    category: params.get('category') ?? '', author: params.get('autor') ?? '', q: params.get('q') ?? '',
  }, Math.min(limit, 100), after);

  return NextResponse.json({ locale, count: page.items.length, ...page }, {
    headers: { 'Cache-Control': 'public, s-maxage=300, stale-while-revalidate=600' },
  });
}
