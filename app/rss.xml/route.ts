import { wpQuery, isWordPressConfigured } from '@/lib/wordpress';
import { getEssays } from '@/lib/essays';

const siteUrl = (process.env.NEXT_PUBLIC_SITE_URL ?? 'https://libertarianforum.org').replace(/\/$/, '');

function escapeXml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&apos;');
}

export async function GET() {
  const limit = isWordPressConfigured()
    ? (await wpQuery<{ lfRssLimit: number }>('query FeedLimit { lfRssLimit }', {}, { tags: ['wp-posts'] })).lfRssLimit
    : 10;
  const [esEssays, enEssays] = await Promise.all([getEssays('es', limit), getEssays('en', limit)]);

  const combined = [
    ...esEssays.map((item) => ({
      ...item,
      locale: 'es' as const,
      url: `${siteUrl}/es/ensayos/${item.slug}`,
    })),
    ...enEssays.map((item) => ({
      ...item,
      locale: 'en' as const,
      url: `${siteUrl}/en/essays/${item.slug}`,
    })),
  ].sort((a, b) => (b.publishedAt?.getTime() ?? 0) - (a.publishedAt?.getTime() ?? 0));

  const itemsXml = combined.slice(0, limit)
    .map((item) => {
      const pubDate = (item.publishedAt ?? new Date()).toUTCString();
      return `    <item>
      <title>${escapeXml(item.title)}</title>
      <link>${escapeXml(item.url)}</link>
      <guid isPermaLink="true">${escapeXml(item.url)}</guid>
      <description>${escapeXml(item.description)}</description>
      <author>${escapeXml(item.author)}</author>
      <category>${escapeXml(item.category)}</category>
      <pubDate>${pubDate}</pubDate>
    </item>`;
    })
    .join('\n');

  const xml = `<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title>Libertarian Forum — Ensayos y Opinión</title>
    <link>${escapeXml(siteUrl)}</link>
    <description>Plataforma digital libertaria de investigación, análisis y opinión</description>
    <language>es</language>
    <atom:link href="${escapeXml(`${siteUrl}/rss.xml`)}" rel="self" type="application/rss+xml" />
${itemsXml}
  </channel>
</rss>`;

  return new Response(xml, {
    headers: {
      'Content-Type': 'application/rss+xml; charset=utf-8',
      'Cache-Control': 'public, s-maxage=600, stale-while-revalidate=1200',
    },
  });
}
