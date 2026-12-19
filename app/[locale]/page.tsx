import { setRequestLocale } from 'next-intl/server';
import { draftMode } from 'next/headers';
import { Metadata } from 'next';
import { Hero, type HeroData } from '@/components/Hero';
import { Features, type FeaturesData } from '@/components/Features';
import { AboutPreview, type AboutPreviewData } from '@/components/AboutPreview';
import { ServicesPreview, type ServicesHeaderData } from '@/components/ServicesPreview';
import { EssaysPreview, type EssaysSectionData } from '@/components/EssaysPreview';
import { FinalCta, type FinalCtaData } from '@/components/FinalCta';
import { PreviewBanner } from '@/components/PreviewBanner';
import { RevealSection } from '@/components/RevealSection';
import { WpPageContent } from '@/components/WpPageContent';
import { essayCard, getEssays } from '@/lib/essays';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml, selectHighlights } from '@/lib/wp-page-content';
import { getWpPageData, getWpServices, getWpSinglePageSeo } from '@/lib/wp-pages';
import { getWpSiteSettings } from '@/lib/wp-site-settings';
import { buildWpSeoMetadata } from '@/lib/wp-seo-meta';

type Props = {
  params: Promise<{ locale: string }>;
};

async function loadHomePageData(locale: string, preview = false) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../messages/${safeLocale}.json`)).default as {
    metadata: { title: string; description: string };
    hero: HeroData;
    features: FeaturesData;
    about: AboutPreviewData;
    cta: FinalCtaData;
    services: ServicesHeaderData;
    essays: EssaysSectionData;
  };

  const [homeData, servicesPageData, essaysPageData] = await Promise.all([
    getWpPageData(
      safeLocale,
      'home',
      {
        metadata: msgs.metadata,
        hero: msgs.hero,
        features: msgs.features,
        about: msgs.about,
        cta: msgs.cta,
      },
      { preview, strictCms: true },
    ),
    getWpPageData(
      safeLocale,
      'servicios',
      {
        servicesHeader: {
          eyebrow: msgs.services.eyebrow,
          h2: msgs.services.h2,
          description: msgs.services.description,
          cta: msgs.services.cta,
          featuredCount: 3,
          featuredIds: [] as number[],
        },
      },
      { preview, strictCms: true },
    ),
    getWpPageData(
      safeLocale,
      'ensayos',
      {
        essaysSection: {
          eyebrow: msgs.essays.eyebrow,
          h2: msgs.essays.h2,
          description: msgs.essays.description,
          cta: msgs.essays.cta,
          featuredCount: 3,
          featuredIds: [] as number[],
        },
      },
      { preview, strictCms: true },
    ),
  ]);

  return {
    homeData,
    servicesHeader: servicesPageData.servicesHeader,
    essaysSection: essaysPageData.essaysSection,
  };
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const { isEnabled: isPreview } = await draftMode();
  const [{ homeData }, settings] = await Promise.all([
    loadHomePageData(safeLocale, isPreview),
    getWpSiteSettings(safeLocale, { preview: isPreview }),
  ]);
  const seo = homeData.wpDatabaseId
    ? await getWpSinglePageSeo(homeData.wpDatabaseId, { preview: isPreview })
    : { seoTitle: null, seoDescription: null };
  const alt = buildAlternates(safeLocale, '/');
  return buildWpSeoMetadata({
    locale: safeLocale,
    title: homeData.metadata.title,
    seoTitle: seo.seoTitle || homeData.metadata.title,
    description: homeData.metadata.description,
    seoDescription: seo.seoDescription,
    canonical: alt.canonical,
    languages: alt.languages,
    preview: isPreview,
    siteSettings: settings,
  });
}

export default async function HomePage({ params }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);
  const { isEnabled: isPreview } = await draftMode();

  const { homeData, servicesHeader, essaysSection } = await loadHomePageData(locale, isPreview);
  const [essays, services] = await Promise.all([
    getEssays(locale, essaysSection.featuredIds?.length ? Infinity : essaysSection.featuredCount),
    getWpServices(locale, servicesHeader.featuredIds?.length ? Infinity : servicesHeader.featuredCount, { preview: isPreview }),
  ]);

  const highlightedServices = selectHighlights(services, servicesHeader.featuredIds, (item) => item.id);
  const highlightedEssays = selectHighlights(essays, essaysSection.featuredIds, (item) => item.wpId).slice(0, essaysSection.featuredCount ?? 3).map(essayCard);
  const visualLayout = getWpPageSectionsHtml(homeData.wpContentHtml);
  if (visualLayout) {
    return (
      <>
        {isPreview && <PreviewBanner locale={locale} redirectPath={`/${locale}`} />}
        <WpPageContent html={visualLayout} />
        <RevealSection><ServicesPreview header={servicesHeader} items={highlightedServices} /></RevealSection>
        <RevealSection><EssaysPreview items={highlightedEssays} section={essaysSection} /></RevealSection>
      </>
    );
  }

  return (
    <>
      {isPreview && <PreviewBanner locale={locale} redirectPath={`/${locale}`} />}
      <Hero data={homeData.hero} />
      <RevealSection><Features data={homeData.features} /></RevealSection>
      <RevealSection><AboutPreview data={homeData.about} /></RevealSection>
      <RevealSection><ServicesPreview header={servicesHeader} items={highlightedServices} /></RevealSection>
      <RevealSection><EssaysPreview items={highlightedEssays} section={essaysSection} /></RevealSection>
      <RevealSection><FinalCta data={homeData.cta} /></RevealSection>
    </>
  );
}
