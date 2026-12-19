import { collectionPage } from '@/components/Collection';
import { setRequestLocale } from 'next-intl/server';
import { draftMode } from 'next/headers';
import { Metadata } from 'next';
import { PageHero } from '@/components/PageHero';
import { PreviewBanner } from '@/components/PreviewBanner';
import { ServicesList } from '@/components/ServicesList';
import { WpPageContent } from '@/components/WpPageContent';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData, getWpServices, getWpSinglePageSeo } from '@/lib/wp-pages';
import { getWpSiteSettings } from '@/lib/wp-site-settings';
import { buildWpSeoMetadata } from '@/lib/wp-seo-meta';

type Props = {
  searchParams: Promise<{ pagina?: string; preview_highlight?: string }>;
  params: Promise<{ locale: string }>;
};

async function loadServicesPageData(locale: string, preview = false) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    servicesPage: { pageTitle: string; eyebrow: string; h1: string; intro: string };
    services: { request: string };
  };

  return getWpPageData(
    safeLocale,
    'servicios',
    {
      servicesPage: msgs.servicesPage,
      servicesHeader: { request: msgs.services.request },
    },
    { preview, strictCms: true },
  );
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const { isEnabled: isPreview } = await draftMode();
  const [data, settings] = await Promise.all([
    loadServicesPageData(safeLocale, isPreview),
    getWpSiteSettings(safeLocale, { preview: isPreview }),
  ]);
  const seo = data.wpDatabaseId
    ? await getWpSinglePageSeo(data.wpDatabaseId, { preview: isPreview })
    : { seoTitle: null, seoDescription: null };
  const alt = buildAlternates(safeLocale, '/servicios');
  return buildWpSeoMetadata({
    locale: safeLocale,
    title: data.servicesPage.pageTitle,
    seoTitle: seo.seoTitle,
    description: data.servicesPage.intro,
    seoDescription: seo.seoDescription,
    canonical: alt.canonical,
    languages: alt.languages,
    preview: isPreview,
    siteSettings: settings,
  });
}

export default async function ServicesPage({ params, searchParams }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);
  const { isEnabled: isPreview } = await draftMode();
  const sp = await searchParams;
  const highlightId = isPreview && sp.preview_highlight ? Number(sp.preview_highlight) : undefined;

  const [data, { items, navigation }] = await Promise.all([
    loadServicesPageData(locale, isPreview),
    collectionPage(searchParams, (limit) => getWpServices(locale, limit, { preview: isPreview })),
  ]);
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);

  return (
    <>
      {isPreview && <PreviewBanner locale={locale} redirectPath={`/${locale}/${locale === 'en' ? 'services' : 'servicios'}`} />}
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
      <ServicesList items={items} requestLabel={data.servicesHeader.request} highlightId={highlightId} />
      {navigation}
    </>
  );
}
