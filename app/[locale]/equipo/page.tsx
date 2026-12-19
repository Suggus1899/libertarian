import { collectionPage, CollectionEmpty, RelatedLinks } from '@/components/Collection';
import { setRequestLocale } from 'next-intl/server';
import { draftMode } from 'next/headers';
import { Metadata } from 'next';
import Image from 'next/image';
import { PageHero } from '@/components/PageHero';
import { PreviewBanner } from '@/components/PreviewBanner';
import { WpPageContent } from '@/components/WpPageContent';
import { Users } from 'lucide-react';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData, getWpSinglePageSeo, getWpTeam } from '@/lib/wp-pages';
import { getWpSiteSettings } from '@/lib/wp-site-settings';
import { buildWpSeoMetadata } from '@/lib/wp-seo-meta';

type Props = {
  searchParams: Promise<{ pagina?: string; preview_highlight?: string }>;
  params: Promise<{ locale: string }>;
};

async function loadTeamPageData(locale: string, preview = false) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    teamPage: { pageTitle: string; eyebrow: string; h1: string; intro: string };
  };
  return getWpPageData(safeLocale, 'equipo', { teamPage: msgs.teamPage }, { preview, strictCms: true });
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const { isEnabled: isPreview } = await draftMode();
  const [data, settings] = await Promise.all([
    loadTeamPageData(safeLocale, isPreview),
    getWpSiteSettings(safeLocale, { preview: isPreview }),
  ]);
  const seo = data.wpDatabaseId
    ? await getWpSinglePageSeo(data.wpDatabaseId, { preview: isPreview })
    : { seoTitle: null, seoDescription: null };
  const alt = buildAlternates(safeLocale, '/equipo');
  return buildWpSeoMetadata({
    locale: safeLocale,
    title: data.teamPage.pageTitle,
    seoTitle: seo.seoTitle,
    description: data.teamPage.intro,
    seoDescription: seo.seoDescription,
    canonical: alt.canonical,
    languages: alt.languages,
    preview: isPreview,
    siteSettings: settings,
  });
}

export default async function TeamPage({ params, searchParams }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);
  const { isEnabled: isPreview } = await draftMode();
  const sp = await searchParams;
  const highlightId = isPreview && sp.preview_highlight ? Number(sp.preview_highlight) : undefined;

  const [data, { items: members, navigation }] = await Promise.all([
    loadTeamPageData(locale, isPreview),
    collectionPage(searchParams, (limit) => getWpTeam(locale, limit, { preview: isPreview })),
  ]);
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);

  return (
    <>
      {isPreview && <PreviewBanner locale={locale} redirectPath={`/${locale}/${locale === 'en' ? 'team' : 'equipo'}`} />}
      {visualLayout ? <WpPageContent html={visualLayout} /> : <>
        <PageHero
          eyebrowKey="teamPage.eyebrow"
          titleKey="teamPage.h1"
          introKey="teamPage.intro"
          eyebrow={data.teamPage.eyebrow}
          title={data.teamPage.h1}
          intro={data.teamPage.intro}
          bgText="TEAM"
        />
        <div className="gold-divider" />
      </>}
      <section className="bg-blanco px-6 py-16 lg:px-14">
        <div className="mx-auto max-w-6xl">
          <div className="grid gap-6 md:grid-cols-2">
            {!members.length && <CollectionEmpty />}
            {members.map((member) => (
              <article
                key={member.id}
                id={`team-${member.id}`}
                className={`flex gap-6 border bg-gris-bg p-6 sm:p-8 transition hover:shadow-[0_8px_32px_rgba(0,0,0,0.07)] ${
                  highlightId && member.id === highlightId ? 'border-dorado ring-2 ring-dorado' : 'border-gris-brd'
                }`}
              >
                <div className="relative flex h-16 w-16 flex-shrink-0 items-center justify-center overflow-hidden bg-negro text-blanco">
                  {member.photoUrl ? (
                    <Image src={member.photoUrl} alt={member.photoAlt ?? member.name} fill className="object-cover" />
                  ) : (
                    <Users className="h-7 w-7" strokeWidth={1.5} />
                  )}
                </div>
                <div>
                  <h3 className="font-display text-lg font-bold text-negro">
                    {member.name}
                  </h3>
                  <span className="mt-1 inline-block font-display text-[0.72rem] font-bold uppercase tracking-[2px] text-dorado">
                    {member.role}
                  </span>
                  <p className="mt-3 text-sm leading-[1.75] text-gris-med">
                    {member.bio}
                  </p>
                  <RelatedLinks articles={member.related} />
                </div>
              </article>
            ))}
          </div>
        </div>
      </section>
      {navigation}
    </>
  );
}
