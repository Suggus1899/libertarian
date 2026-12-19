import { createHmac, timingSafeEqual } from 'node:crypto';
import type { WpLocale } from './wordpress';

export type PreviewPostType =
  | 'post'
  | 'page'
  | 'lf_service'
  | 'lf_team'
  | 'lf_resource'
  | 'site-settings'
  | 'form-settings';

export interface SignedPreviewClaims {
  v: number;
  id: number;
  postType: PreviewPostType;
  locale: WpLocale;
  target: string;
  iat: number;
  exp: number;
  nonce: string;
}

const ALLOWED_POST_TYPES = new Set<string>([
  'post',
  'page',
  'lf_service',
  'lf_team',
  'lf_resource',
  'site-settings',
  'form-settings',
]);

function toBase64Url(input: Buffer | string): string {
  return Buffer.from(input)
    .toString('base64')
    .replace(/\+/g, '-')
    .replace(/\//g, '_')
    .replace(/=+$/g, '');
}

function fromBase64Url(input: string): Buffer {
  const padded = input.replace(/-/g, '+').replace(/_/g, '/');
  const padLen = (4 - (padded.length % 4)) % 4;
  return Buffer.from(padded + '='.repeat(padLen), 'base64');
}

export function isSafePreviewTarget(target: string, locale: WpLocale): boolean {
  if (!target.startsWith('/') || target.startsWith('//') || /[\r\n]/.test(target)) {
    return false;
  }
  return target === `/${locale}` || target.startsWith(`/${locale}/`) || target.startsWith(`/${locale}?`);
}

export function signPreviewToken(
  claims: Omit<SignedPreviewClaims, 'v' | 'iat' | 'exp'> & { ttlSeconds?: number; nowSec?: number },
  secret: string,
): string {
  const nowSec = claims.nowSec ?? Math.floor(Date.now() / 1000);
  const ttl = Math.max(60, claims.ttlSeconds ?? 900);
  const payload: SignedPreviewClaims = {
    v: 1,
    id: claims.id,
    postType: claims.postType,
    locale: claims.locale,
    target: claims.target,
    iat: nowSec,
    exp: nowSec + ttl,
    nonce: claims.nonce,
  };
  const encoded = toBase64Url(JSON.stringify(payload));
  const sig = toBase64Url(createHmac('sha256', secret).update(encoded).digest());
  return `${encoded}.${sig}`;
}

export function verifySignedPreviewToken(
  token: string,
  secret: string,
  nowSec = Math.floor(Date.now() / 1000),
): { valid: true; claims: SignedPreviewClaims } | { valid: false; reason: string } {
  if (!secret || !token || !token.includes('.')) {
    return { valid: false, reason: 'malformed_token' };
  }
  const parts = token.split('.');
  if (parts.length !== 2 || !parts[0] || !parts[1]) {
    return { valid: false, reason: 'malformed_token' };
  }
  const [encoded, sigPart] = parts;
  const expectedSig = toBase64Url(createHmac('sha256', secret).update(encoded).digest());
  const bufA = Buffer.from(expectedSig);
  const bufB = Buffer.from(sigPart);
  if (bufA.length !== bufB.length || !timingSafeEqual(bufA, bufB)) {
    return { valid: false, reason: 'invalid_signature' };
  }

  let raw: unknown;
  try {
    raw = JSON.parse(fromBase64Url(encoded).toString('utf-8'));
  } catch {
    return { valid: false, reason: 'invalid_payload' };
  }

  if (!raw || typeof raw !== 'object') {
    return { valid: false, reason: 'invalid_payload' };
  }
  const obj = raw as Partial<SignedPreviewClaims>;
  if (obj.v !== 1 || typeof obj.exp !== 'number' || obj.exp <= nowSec) {
    return { valid: false, reason: 'expired_token' };
  }
  if (obj.locale !== 'es' && obj.locale !== 'en') {
    return { valid: false, reason: 'invalid_locale' };
  }
  if (!obj.postType || !ALLOWED_POST_TYPES.has(obj.postType)) {
    return { valid: false, reason: 'invalid_type' };
  }
  if (typeof obj.target !== 'string' || !isSafePreviewTarget(obj.target, obj.locale)) {
    return { valid: false, reason: 'unsafe_target' };
  }
  if (typeof obj.id !== 'number' || !Number.isInteger(obj.id) || obj.id < 0) {
    return { valid: false, reason: 'invalid_id' };
  }

  return {
    valid: true,
    claims: {
      v: 1,
      id: obj.id,
      postType: obj.postType as PreviewPostType,
      locale: obj.locale,
      target: obj.target,
      iat: typeof obj.iat === 'number' ? obj.iat : nowSec,
      exp: obj.exp,
      nonce: typeof obj.nonce === 'string' ? obj.nonce : '',
    },
  };
}
