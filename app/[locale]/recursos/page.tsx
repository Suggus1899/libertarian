import { collectionPage, CollectionEmpty, RelatedLinks } from '@/components/Collection';
import { setRequestLocale } from 'next-intl/server';
import { draftMode } from 'next/headers';
import { Metadata } from 'next';
import { PageHero } from '@/components/PageHero';
import { PreviewBanner } from '@/components/PreviewBanner';
import { FileText } from 'lucide-react';
import { WpPageContent } from '@/components/WpPageContent';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData, getWpResources, getWpSinglePageSeo } from '@/lib/wp-pages';
import { getWpSiteSettings } from '@/lib/wp-site-settings';
import { buildWpSeoMetadata } from '@/lib/wp-seo-meta';

type Props = {
  searchParams: Promise<{ pagina?: string; preview_highlight?: string }>;
  params: Promise<{ locale: string }>;
};

async function loadResourcesPageData(locale: string, preview = false) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    resourcesPage: { pageTitle: string; eyebrow: string; h1: string; intro: string };
    resources: { download: string; soon: string };
  };
  return getWpPageData(
    safeLocale,
    'recursos',
    {
      resourcesPage: msgs.resourcesPage,
      labels: {
        download: msgs.resources.download,
        soon: msgs.resources.soon,
      },
    },
    { preview, strictCms: true },
  );
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const { isEnabled: isPreview } = await draftMode();
  const [data, settings] = await Promise.all([
    loadResourcesPageData(safeLocale, isPreview),
    getWpSiteSettings(safeLocale, { preview: isPreview }),
  ]);
  const seo = data.wpDatabaseId
    ? await getWpSinglePageSeo(data.wpDatabaseId, { preview: isPreview })
    : { seoTitle: null, seoDescription: null };
  const alt = buildAlternates(safeLocale, '/recursos');
  return buildWpSeoMetadata({
    locale: safeLocale,
    title: data.resourcesPage.pageTitle,
    seoTitle: seo.seoTitle,
    description: data.resourcesPage.intro,
    seoDescription: seo.seoDescription,
    canonical: alt.canonical,
    languages: alt.languages,
    preview: isPreview,
    siteSettings: settings,
  });
}

export default async function ResourcesPage({ params, searchParams }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);
  const { isEnabled: isPreview } = await draftMode();
  const sp = await searchParams;
  const highlightId = isPreview && sp.preview_highlight ? Number(sp.preview_highlight) : undefined;

  const [data, { items, navigation }] = await Promise.all([
    loadResourcesPageData(locale, isPreview),
    collectionPage(searchParams, (limit) => getWpResources(locale, limit, { preview: isPreview })),
  ]);
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);

  return (
    <>
      {isPreview && <PreviewBanner locale={locale} redirectPath={`/${locale}/${locale === 'en' ? 'resources' : 'recursos'}`} />}
      {visualLayout ? <WpPageContent html={visualLayout} /> : <>
        <PageHero
          eyebrowKey="resourcesPage.eyebrow"
          titleKey="resourcesPage.h1"
          introKey="resourcesPage.intro"
          eyebrow={data.resourcesPage.eyebrow}
          title={data.resourcesPage.h1}
          intro={data.resourcesPage.intro}
          bgText="RESOURCES"
        />
        <div className="gold-divider" />
      </>}
      <section className="bg-blanco px-6 py-16 lg:px-14">
        <div className="mx-auto max-w-6xl">
          <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            {!items.length && <CollectionEmpty />}
            {items.map((item) => (
              <article
                key={item.id}
                id={`resource-${item.id}`}
                className={`flex flex-col border bg-gris-bg p-6 sm:p-8 transition hover:shadow-[0_8px_32px_rgba(0,0,0,0.07)] ${
                  highlightId && item.id === highlightId ? 'border-dorado ring-2 ring-dorado' : 'border-gris-brd'
                }`}
              >
                <div className="mb-5 flex h-14 w-14 items-center justify-center bg-negro text-blanco">
                  <FileText className="h-7 w-7" strokeWidth={1.5} />
                </div>
                <h3 className="font-display text-lg font-bold text-negro">
                  {item.title}
                </h3>
                <p className="mt-2 flex-1 text-sm leading-[1.75] text-gris-med">
                  {item.description}
                </p>
                <RelatedLinks articles={item.related} />
                <div className="mt-5 flex items-center justify-between">
                  <span className="text-xs font-semibold uppercase tracking-widest text-gris-cla">
                    {item.format}
                    {item.size ? ` · ${item.size}` : ''}
                  </span>
                  {item.fileUrl ? (
                    <a
                      href={item.fileUrl}
                      target="_blank"
                      rel="noopener noreferrer"
                      download
                      className="btn-p py-2.5 text-xs"
                    >
                      {data.labels.download}
                    </a>
                  ) : (
                    <span className="btn-p pointer-events-none py-2.5 text-xs opacity-60">
                      {data.labels.download}
                    </span>
                  )}
                </div>
              </article>
            ))}
          </div>
          <p className="mt-12 text-center text-gris-med">{data.labels.soon}</p>
        </div>
      </section>
      {navigation}
    </>
  );
}
