import { draftMode } from 'next/headers';
import { NextResponse } from 'next/server';

export async function GET(request: Request) {
  const reqUrl = new URL(request.url);
  const rawRedirect = reqUrl.searchParams.get('redirect')?.trim() ?? '/';
  const safeRedirect =
    rawRedirect.startsWith('/') && !rawRedirect.startsWith('//') && !/[\r\n]/.test(rawRedirect)
      ? rawRedirect
      : '/';

  (await draftMode()).disable();
  const res = NextResponse.redirect(new URL(safeRedirect, reqUrl.origin));
  res.headers.set('Cache-Control', 'private, no-store, max-age=0');
  return res;
}
