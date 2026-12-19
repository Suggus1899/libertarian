import { collectionPage } from '@/components/Collection';
import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import { PageHero } from '@/components/PageHero';
import { ServicesList } from '@/components/ServicesList';
import { WpPageContent } from '@/components/WpPageContent';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData, getWpServices } from '@/lib/wp-pages';

type Props = {
  searchParams: Promise<{ pagina?: string }>;
  params: Promise<{ locale: string }>;
};

async function loadServicesPageData(locale: string) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    servicesPage: { pageTitle: string; eyebrow: string; h1: string; intro: string };
    services: { request: string };
  };

  return getWpPageData(safeLocale, 'servicios', {
    servicesPage: msgs.servicesPage,
    servicesHeader: { request: msgs.services.request },
  });
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const data = await loadServicesPageData(locale);
  return {
    title: data.servicesPage.pageTitle,
    description: data.servicesPage.intro,
    alternates: buildAlternates(locale, '/servicios'),
  };
}

export default async function ServicesPage({ params, searchParams }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const [data, { items, navigation }] = await Promise.all([
    loadServicesPageData(locale),
    collectionPage(searchParams, limit => getWpServices(locale, limit)),
  ]);
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);

  return (
    <>
      {visualLayout ? <WpPageContent html={visualLayout} /> : <>
        <PageHero
          eyebrowKey="servicesPage.eyebrow"
          titleKey="servicesPage.h1"
          introKey="servicesPage.intro"
          eyebrow={data.servicesPage.eyebrow}
          title={data.servicesPage.h1}
          intro={data.servicesPage.intro}
          bgText="STRATEGY"
        />
        <div className="gold-divider" />
      </>}
      <ServicesList items={items} requestLabel={data.servicesHeader.request} />
      {navigation}
    </>
  );
}
