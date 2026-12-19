import { timingSafeEqual } from 'node:crypto';
import { draftMode } from 'next/headers';
import { NextResponse } from 'next/server';
import { isSafePreviewTarget, verifySignedPreviewToken } from '@/lib/wp-preview';

function safeCompare(a: string, b: string): boolean {
  const bufA = Buffer.from(a);
  const bufB = Buffer.from(b);
  if (bufA.length !== bufB.length) return false;
  return timingSafeEqual(bufA, bufB);
}

function rejectPreview(message: string, status = 401): Response {
  return new Response(message, {
    status,
    headers: {
      'Cache-Control': 'no-store, private, max-age=0',
      'X-Robots-Tag': 'noindex, nofollow',
    },
  });
}

async function verifyPreviewWithWp(params: {
  id: number;
  postType: string;
  nonce: string;
}): Promise<{ ok: boolean; status: number }> {
  const restUrl = process.env.WP_REST_URL?.trim().replace(/\/$/, '');
  const apiSecret = process.env.WP_API_SECRET?.trim();
  if (!restUrl || !apiSecret) {
    return { ok: true, status: 200 };
  }
  try {
    const qs = new URLSearchParams({
      id: String(params.id),
      postType: params.postType,
      nonce: params.nonce,
    });
    const res = await fetch(`${restUrl}/lf/v1/preview-verify?${qs.toString()}`, {
      headers: { 'X-LF-Secret': apiSecret },
      cache: 'no-store',
    });
    if (res.status === 403 || res.status === 404) {
      return { ok: false, status: res.status };
    }
    return { ok: true, status: 200 };
  } catch {
    // Allow signed token verification when local REST check is unavailable.
    return { ok: true, status: 200 };
  }
}

export async function GET(request: Request) {
  const reqUrl = new URL(request.url);
  const { searchParams } = reqUrl;
  const expected = process.env.WP_PREVIEW_SECRET?.trim() ?? '';
  if (!expected) {
    return rejectPreview('Preview not configured', 401);
  }

  const token = searchParams.get('token')?.trim() ?? '';
  if (token) {
    const verified = verifySignedPreviewToken(token, expected);
    if (!verified.valid) {
      return rejectPreview('Invalid or expired preview token', 401);
    }

    const wpCheck = await verifyPreviewWithWp({
      id: verified.claims.id,
      postType: verified.claims.postType,
      nonce: verified.claims.nonce,
    });
    if (!wpCheck.ok) {
      return rejectPreview('Preview link revoked or unavailable', wpCheck.status === 404 ? 404 : 403);
    }

    (await draftMode()).enable();
    const res = NextResponse.redirect(new URL(verified.claims.target, reqUrl.origin));
    res.headers.set('Cache-Control', 'private, no-store, max-age=0');
    res.headers.set('X-Robots-Tag', 'noindex, nofollow');
    return res;
  }

  const secret = searchParams.get('secret')?.trim() ?? '';
  if (!secret || !safeCompare(expected, secret)) {
    return rejectPreview('Invalid preview token', 401);
  }

  const locale = searchParams.get('locale') === 'en' ? 'en' : 'es';
  const type = searchParams.get('type')?.trim();
  const slug = searchParams.get('slug')?.trim();
  const id = searchParams.get('id')?.trim();
  const target = slug || id;

  let destination = `/${locale}`;
  if (type === 'site-settings' || type === 'form-settings') {
    destination = `/${locale}`;
  } else {
    const segment = locale === 'en' ? 'essays' : 'ensayos';
    destination = target
      ? `/${locale}/${segment}/${encodeURIComponent(target)}`
      : `/${locale}/${segment}`;
  }

  if (!isSafePreviewTarget(destination, locale)) {
    return rejectPreview('Unsafe preview destination', 400);
  }

  (await draftMode()).enable();
  const res = NextResponse.redirect(new URL(destination, reqUrl.origin));
  res.headers.set('Cache-Control', 'private, no-store, max-age=0');
  res.headers.set('X-Robots-Tag', 'noindex, nofollow');
  return res;
}
