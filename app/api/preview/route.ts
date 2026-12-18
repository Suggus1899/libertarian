import { timingSafeEqual } from 'node:crypto';
import { draftMode } from 'next/headers';
import { redirect } from 'next/navigation';

function safeCompare(a: string, b: string): boolean {
  const bufA = Buffer.from(a);
  const bufB = Buffer.from(b);
  if (bufA.length !== bufB.length) return false;
  return timingSafeEqual(bufA, bufB);
}

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const secret = searchParams.get('secret')?.trim() ?? '';
  const expected = process.env.WP_PREVIEW_SECRET?.trim() ?? '';

  if (!expected || !secret || !safeCompare(expected, secret)) {
    return new Response('Invalid preview token', { status: 401 });
  }

  const locale = searchParams.get('locale') === 'en' ? 'en' : 'es';
  const type = searchParams.get('type')?.trim();
  const slug = searchParams.get('slug')?.trim();
  const id = searchParams.get('id')?.trim();
  const target = slug || id;

  (await draftMode()).enable();

  if (type === 'site-settings') {
    redirect(`/${locale}`);
  }

  const segment = locale === 'en' ? 'essays' : 'ensayos';
  const destination = target
    ? `/${locale}/${segment}/${encodeURIComponent(target)}`
    : `/${locale}/${segment}`;

  redirect(destination);
}
