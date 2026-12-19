import type { MetadataRoute } from 'next';
import { getSitemapEssays } from '@/lib/essays';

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

  const [esEssays, enEssays] = await Promise.all([getSitemapEssays('es'), getSitemapEssays('en')]);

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
