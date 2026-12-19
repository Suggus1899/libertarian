import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import { Hero, type HeroData } from '@/components/Hero';
import { Features, type FeaturesData } from '@/components/Features';
import { AboutPreview, type AboutPreviewData } from '@/components/AboutPreview';
import { ServicesPreview, type ServicesHeaderData } from '@/components/ServicesPreview';
import { EssaysPreview, type EssaysSectionData } from '@/components/EssaysPreview';
import { FinalCta, type FinalCtaData } from '@/components/FinalCta';
import { RevealSection } from '@/components/RevealSection';
import { WpPageContent } from '@/components/WpPageContent';
import { essayCard, getEssays } from '@/lib/essays';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml, selectHighlights } from '@/lib/wp-page-content';
import { getWpPageData, getWpServices } from '@/lib/wp-pages';

type Props = {
  params: Promise<{ locale: string }>;
};

async function loadHomePageData(locale: string) {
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
    getWpPageData(safeLocale, 'home', {
      metadata: msgs.metadata,
      hero: msgs.hero,
      features: msgs.features,
      about: msgs.about,
      cta: msgs.cta,
    }),
    getWpPageData(safeLocale, 'servicios', {
      servicesHeader: {
        eyebrow: msgs.services.eyebrow,
        h2: msgs.services.h2,
        description: msgs.services.description,
        cta: msgs.services.cta,
        featuredCount: 3,
        featuredIds: [] as number[],
      },
    }),
    getWpPageData(safeLocale, 'ensayos', {
      essaysSection: {
        eyebrow: msgs.essays.eyebrow,
        h2: msgs.essays.h2,
        description: msgs.essays.description,
        cta: msgs.essays.cta,
        featuredCount: 3,
        featuredIds: [] as number[],
      },
    }),
  ]);

  return {
    homeData,
    servicesHeader: servicesPageData.servicesHeader,
    essaysSection: essaysPageData.essaysSection,
  };
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const { homeData } = await loadHomePageData(locale);
  return {
    title: { absolute: homeData.metadata.title },
    description: homeData.metadata.description,
    alternates: buildAlternates(locale, '/'),
  };
}

export default async function HomePage({ params }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const { homeData, servicesHeader, essaysSection } = await loadHomePageData(locale);
  const [essays, services] = await Promise.all([
    getEssays(locale, essaysSection.featuredIds?.length ? Infinity : essaysSection.featuredCount),
    getWpServices(locale, servicesHeader.featuredIds?.length ? Infinity : servicesHeader.featuredCount),
  ]);

  const highlightedServices = selectHighlights(services, servicesHeader.featuredIds, (item) => item.id);
  const highlightedEssays = selectHighlights(essays, essaysSection.featuredIds, (item) => item.wpId).slice(0, essaysSection.featuredCount ?? 3).map(essayCard);
  const visualLayout = getWpPageSectionsHtml(homeData.wpContentHtml);
  if (visualLayout) {
    return (
      <>
        <WpPageContent html={visualLayout} />
        <RevealSection><ServicesPreview header={servicesHeader} items={highlightedServices} /></RevealSection>
        <RevealSection><EssaysPreview items={highlightedEssays} section={essaysSection} /></RevealSection>
      </>
    );
  }

  return (
    <>
      <Hero data={homeData.hero} />
      <RevealSection><Features data={homeData.features} /></RevealSection>
      <RevealSection><AboutPreview data={homeData.about} /></RevealSection>
      <RevealSection><ServicesPreview header={servicesHeader} items={highlightedServices} /></RevealSection>
      <RevealSection><EssaysPreview items={highlightedEssays} section={essaysSection} /></RevealSection>
      <RevealSection><FinalCta data={homeData.cta} /></RevealSection>
    </>
  );
}
