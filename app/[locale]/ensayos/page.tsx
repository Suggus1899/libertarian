import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import { Suspense } from 'react';
import { PageHero } from '@/components/PageHero';
import { EssaysList } from '@/components/EssaysList';
import { WpPageContent } from '@/components/WpPageContent';
import { getEssays } from '@/lib/essays';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData } from '@/lib/wp-pages';

type Props = {
  params: Promise<{ locale: string }>;
};

async function loadEssaysPageData(locale: string) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    essaysPage: { pageTitle: string; eyebrow: string; h1: string; intro: string };
  };

  return getWpPageData(safeLocale, 'ensayos', {
    essaysPage: msgs.essaysPage,
  });
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const data = await loadEssaysPageData(locale);
  const base = (process.env.NEXT_PUBLIC_SITE_URL || 'https://libertarianforum.org').replace(/\/$/, '');
  const alternates = buildAlternates(locale, '/ensayos');
  return {
    title: data.essaysPage.pageTitle,
    description: data.essaysPage.intro,
    alternates:
      locale === 'es'
        ? { ...alternates, types: { 'application/rss+xml': `${base}/rss.xml` } }
        : alternates,
  };
}

export default async function EssaysPage({ params }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const [data, items] = await Promise.all([loadEssaysPageData(locale), getEssays(locale)]);
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);

  if (visualLayout) {
    return <><WpPageContent html={visualLayout} /><Suspense fallback={null}><EssaysList items={items} /></Suspense></>;
  }

  return (
    <>
      <PageHero
        eyebrowKey="essaysPage.eyebrow"
        titleKey="essaysPage.h1"
        introKey="essaysPage.intro"
        eyebrow={data.essaysPage.eyebrow}
        title={data.essaysPage.h1}
        intro={data.essaysPage.intro}
        bgText="ENSAYOS"
      />
      <div className="gold-divider" />
      <Suspense fallback={null}>
        <EssaysList items={items} />
      </Suspense>
    </>
  );
}
