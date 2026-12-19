import type { MetadataRoute } from 'next';
import { getSitemapEssays } from '@/lib/essays';
import { isWordPressConfigured } from '@/lib/wordpress';

const siteUrl = (process.env.NEXT_PUBLIC_SITE_URL ?? 'https://libertarianforum.org').replace(/\/$/, '');

const STATIC_ROUTES: Array<{ es: string; en: string; priority: number; changeFrequency: 'weekly' | 'monthly' }> = [
  { es: '', en: '', priority: 1.0, changeFrequency: 'weekly' },
  { es: '/nosotros', en: '/about', priority: 0.8, changeFrequency: 'monthly' },
  { es: '/servicios', en: '/services', priority: 0.8, changeFrequency: 'monthly' },
  { es: '/ensayos', en: '/essays', priority: 0.9, changeFrequency: 'weekly' },
  { es: '/contacto', en: '/contact', priority: 0.7, changeFrequency: 'monthly' },
  { es: '/equipo', en: '/team', priority: 0.7, changeFrequency: 'monthly' },
  { es: '/recursos', en: '/resources', priority: 0.7, changeFrequency: 'monthly' },
  { es: '/suscribirse', en: '/subscribe', priority: 0.6, changeFrequency: 'monthly' },
  { es: '/donar', en: '/donate', priority: 0.6, changeFrequency: 'monthly' },
  { es: '/privacidad', en: '/privacy', priority: 0.3, changeFrequency: 'monthly' },
  { es: '/terminos', en: '/terms', priority: 0.3, changeFrequency: 'monthly' },
];

interface PublicDynamicPage {
  locale: 'es' | 'en';
  path: string;
  modified?: string;
  translationPath?: string | null;
}

async function getPublishedDynamicPages(): Promise<PublicDynamicPage[]> {
  const restUrl = process.env.WP_REST_URL?.trim().replace(/\/$/, '');
  if (!restUrl || !isWordPressConfigured()) return [];
  try {
    const res = await fetch(`${restUrl}/lf/v1/public-pages`, {
      next: { revalidate: 300, tags: ['wp-pages', 'wp-content'] },
    });
    if (!res.ok) return [];
    const data = (await res.json()) as { pages?: PublicDynamicPage[] };
    return Array.isArray(data.pages) ? data.pages : [];
  } catch {
    return [];
  }
}

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const now = new Date();
  const entries: MetadataRoute.Sitemap = [];

  for (const route of STATIC_ROUTES) {
    const esUrl = `${siteUrl}/es${route.es}`;
    const enUrl = `${siteUrl}/en${route.en}`;
    const languages = { es: esUrl, en: enUrl };

    entries.push(
      {
        url: esUrl,
        lastModified: now,
        changeFrequency: route.changeFrequency,
        priority: route.priority,
        alternates: { languages },
      },
      {
        url: enUrl,
        lastModified: now,
        changeFrequency: route.changeFrequency,
        priority: route.priority,
        alternates: { languages },
      },
    );
  }

  const [esEssays, enEssays, dynamicPages] = await Promise.all([
    getSitemapEssays('es'),
    getSitemapEssays('en'),
    getPublishedDynamicPages(),
  ]);

  for (const dyn of dynamicPages) {
    const url = `${siteUrl}/${dyn.locale}${dyn.path}`;
    const modified = dyn.modified ? new Date(dyn.modified) : now;
    const languages = dyn.translationPath
      ? {
          [dyn.locale]: url,
          [dyn.locale === 'es' ? 'en' : 'es']: `${siteUrl}${dyn.translationPath}`,
        }
      : undefined;
    entries.push({
      url,
      lastModified: Number.isNaN(modified.getTime()) ? now : modified,
      changeFrequency: 'monthly',
      priority: 0.7,
      ...(languages ? { alternates: { languages } } : {}),
    });
  }

  for (const essay of esEssays) {
    const esUrl = `${siteUrl}/es/ensayos/${essay.slug}`;
    entries.push({
      url: esUrl,
      lastModified: essay.updatedAt ?? essay.publishedAt ?? now,
      changeFrequency: 'weekly',
      priority: 0.8,
      alternates: essay.translationSlug
        ? {
            languages: {
              es: esUrl,
              en: `${siteUrl}/en/essays/${essay.translationSlug}`,
            },
          }
        : undefined,
    });
  }

  for (const essay of enEssays) {
    const enUrl = `${siteUrl}/en/essays/${essay.slug}`;
    entries.push({
      url: enUrl,
      lastModified: essay.updatedAt ?? essay.publishedAt ?? now,
      changeFrequency: 'weekly',
      priority: 0.8,
      alternates: essay.translationSlug
        ? {
            languages: {
              es: `${siteUrl}/es/ensayos/${essay.translationSlug}`,
              en: enUrl,
            },
          }
        : undefined,
    });
  }

  return entries;
}
