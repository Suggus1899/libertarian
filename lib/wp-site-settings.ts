import { z } from 'zod';

export type WpLocale = 'es' | 'en';

export interface WpMenuItem {
  id: number;
  label: string;
  ariaLabel: string;
  href: string;
  external: boolean;
  target: '_blank' | '_self';
  cta: boolean;
  children: WpMenuItem[];
}

export interface WpFooterMenuGroup {
  id: 'navigation' | 'explore' | 'legal';
  heading: string;
  assigned: boolean;
  items: WpMenuItem[];
}

export interface WpSiteSettings {
  identity: {
    name: string;
    shortName: string;
    tagline: string;
    description: string;
    contactEmail: string;
    logoUrl: string | null;
    logoMime: string | null;
    logoAlt: string;
    emblemUrl: string | null;
    iconUrl: string | null;
    iconMime: string | null;
    ogImageUrl: string | null;
  };
  appearance: {
    accentLight: string;
    accentDark: string;
    fontFamily: 'brand' | 'system' | 'serif';
    fontScale: number;
    spacingScale: number;
    buttonStyle: 'square' | 'rounded' | 'pill';
  };
  social: {
    instagram: string;
    twitter: string;
    linkedin: string;
  };
  texts: WpUiTextOverrides;
  menus: {
    primary: WpMenuItem[];
    footer: WpFooterMenuGroup[];
  };
}

export interface WpUiTextOverrides {
  a11y?: { skipToContent?: string };
  intro?: { tagline?: string; tapToContinue?: string };
  nav?: {
    brand?: string;
    nosotros?: string;
    servicios?: string;
    ensayos?: string;
    contacto?: string;
    home?: string;
    openMenu?: string;
    closeMenu?: string;
    dropdown?: {
      who?: string;
      mission?: string;
      values?: string;
      allEssays?: string;
      essaysOnly?: string;
      opinionOnly?: string;
    };
    lang?: { es?: string; en?: string };
    selectLanguage?: string;
  };
  footer?: {
    tagline?: string;
    navigation?: string;
    explore?: string;
    legal?: string;
    contact?: string;
    copy?: string;
    motto?: string;
    social?: { instagram?: string; twitter?: string; linkedin?: string };
  };
}

const optionalText = z.string().max(1000).optional();

const UiTextOverridesSchema = z.object({
  a11y: z.object({ skipToContent: optionalText }).partial().optional(),
  intro: z.object({ tagline: optionalText, tapToContinue: optionalText }).partial().optional(),
  nav: z.object({
    brand: optionalText,
    nosotros: optionalText,
    servicios: optionalText,
    ensayos: optionalText,
    contacto: optionalText,
    home: optionalText,
    openMenu: optionalText,
    closeMenu: optionalText,
    dropdown: z.object({
      who: optionalText,
      mission: optionalText,
      values: optionalText,
      allEssays: optionalText,
      essaysOnly: optionalText,
      opinionOnly: optionalText,
    }).partial().optional(),
    lang: z.object({ es: optionalText, en: optionalText }).partial().optional(),
    selectLanguage: optionalText,
  }).partial().optional(),
  footer: z.object({
    tagline: optionalText,
    navigation: optionalText,
    explore: optionalText,
    legal: optionalText,
    contact: optionalText,
    copy: optionalText,
    motto: optionalText,
    social: z.object({ instagram: optionalText, twitter: optionalText, linkedin: optionalText }).partial().optional(),
  }).partial().optional(),
});

const safeMenuHref = z.string().max(2048).refine((href) => (
  (/^\/(?!\/)/.test(href))
  || /^#[a-zA-Z0-9_-]+$/.test(href)
  || /^https?:\/\/[^\s]+$/i.test(href)
  || /^mailto:[^\s]+$/i.test(href)
  || /^tel:\+?[0-9(). -]+$/i.test(href)
), 'Unsafe menu destination');

const MenuItemSchema: z.ZodType<WpMenuItem> = z.lazy(() => z.object({
  id: z.number().int().positive(),
  label: z.string().min(1).max(300),
  ariaLabel: z.string().max(160),
  href: safeMenuHref,
  external: z.boolean(),
  target: z.enum(['_blank', '_self']),
  cta: z.boolean(),
  children: z.array(MenuItemSchema).max(100),
}));

const FooterMenuGroupSchema: z.ZodType<WpFooterMenuGroup> = z.object({
  id: z.enum(['navigation', 'explore', 'legal']),
  heading: z.string().max(300),
  assigned: z.boolean(),
  items: z.array(MenuItemSchema).max(100),
});

const FooterMenusSchema: z.ZodType<WpFooterMenuGroup[]> = z.preprocess((value) => {
  if (!Array.isArray(value)) return value;

  const isLegacyMenu = value.every((item) => (
    Boolean(item)
    && typeof item === 'object'
    && 'label' in item
    && !('items' in item)
  ));
  if (!isLegacyMenu) return value;

  return [
    { id: 'navigation', heading: '', assigned: value.length > 0, items: value },
    { id: 'explore', heading: '', assigned: false, items: [] },
    { id: 'legal', heading: '', assigned: false, items: [] },
  ];
}, z.array(FooterMenuGroupSchema).max(3));

export const WpSiteSettingsSchema: z.ZodType<WpSiteSettings> = z.object({
  identity: z.object({
    name: z.string().min(1).max(200),
    shortName: z.string().min(1).max(100),
    tagline: z.string().max(500),
    description: z.string().max(1000),
    contactEmail: z.string().email().max(254),
    logoUrl: z.string().url().nullable(),
    logoMime: z.string().max(100).nullable(),
    logoAlt: z.string().max(300),
    emblemUrl: z.string().url().nullable(),
    iconUrl: z.string().url().nullable(),
    iconMime: z.string().max(100).nullable(),
    ogImageUrl: z.string().url().nullable(),
  }),
  appearance: z.object({
    accentLight: z.string().regex(/^#[0-9A-Fa-f]{6}$/),
    accentDark: z.string().regex(/^#[0-9A-Fa-f]{6}$/),
    fontFamily: z.enum(['brand', 'system', 'serif']),
    fontScale: z.number().min(1).max(1.2),
    spacingScale: z.number().min(0.9).max(1.1),
    buttonStyle: z.enum(['square', 'rounded', 'pill']),
  }),
  social: z.object({
    instagram: z.string().url().or(z.literal('')),
    twitter: z.string().url().or(z.literal('')),
    linkedin: z.string().url().or(z.literal('')),
  }),
  texts: UiTextOverridesSchema,
  menus: z.object({
    primary: z.array(MenuItemSchema).max(100),
    footer: FooterMenusSchema,
  }),
});

export function mergeWpMessageOverrides<T>(base: T, overrides: unknown): T {
  if (typeof base === 'string') {
    return (typeof overrides === 'string' && overrides.trim() ? overrides : base) as T;
  }
  if (!base || typeof base !== 'object' || Array.isArray(base)) return base;
  if (!overrides || typeof overrides !== 'object' || Array.isArray(overrides)) return base;

  const overrideRecord = overrides as Record<string, unknown>;
  const merged: Record<string, unknown> = {};
  for (const [key, baseValue] of Object.entries(base as Record<string, unknown>)) {
    merged[key] = mergeWpMessageOverrides(baseValue, overrideRecord[key]);
  }
  return merged as T;
}

export async function getWpSiteSettings(
  locale: WpLocale,
  options: { preview?: boolean } = {},
): Promise<WpSiteSettings | null> {
  const baseUrl = process.env.WP_REST_URL?.trim().replace(/\/+$/, '');
  if (!baseUrl) return null;

  const preview = options.preview === true;
  const headers: Record<string, string> = {};
  if (preview) {
    const secret = process.env.WP_API_SECRET?.trim();
    if (!secret) return null;
    headers['X-LF-Secret'] = secret;
  }

  const url = new URL(`${baseUrl}/lf/v1/site-settings`);
  url.searchParams.set('locale', locale);
  if (preview) url.searchParams.set('preview', '1');

  const init: RequestInit & { next?: { revalidate?: number; tags?: string[] } } = preview
    ? { method: 'GET', headers, cache: 'no-store' }
    : { method: 'GET', headers, next: { revalidate: 300, tags: ['wp-site-settings'] } };

  try {
    const response = await fetch(url, init);
    if (!response.ok) return null;
    const payload: unknown = await response.json();
    const parsed = WpSiteSettingsSchema.safeParse(payload);
    return parsed.success ? parsed.data : null;
  } catch {
    return null;
  }
}
