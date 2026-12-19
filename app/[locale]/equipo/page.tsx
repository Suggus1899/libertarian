import { collectionPage, CollectionEmpty, RelatedLinks } from '@/components/Collection';
import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import Image from 'next/image';
import { PageHero } from '@/components/PageHero';
import { WpPageContent } from '@/components/WpPageContent';
import { Users } from 'lucide-react';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData, getWpTeam } from '@/lib/wp-pages';

type Props = {
  searchParams: Promise<{ pagina?: string }>;
  params: Promise<{ locale: string }>;
};

async function loadTeamPageData(locale: string) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    teamPage: { pageTitle: string; eyebrow: string; h1: string; intro: string };
  };
  return getWpPageData(safeLocale, 'equipo', { teamPage: msgs.teamPage });
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const data = await loadTeamPageData(locale);
  return {
    title: data.teamPage.pageTitle,
    description: data.teamPage.intro,
    alternates: buildAlternates(locale, '/equipo'),
  };
}

export default async function TeamPage({ params, searchParams }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const [data, { items: members, navigation }] = await Promise.all([
    loadTeamPageData(locale),
    collectionPage(searchParams, limit => getWpTeam(locale, limit)),
  ]);
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);

  return (
    <>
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
                className="flex gap-6 border border-gris-brd bg-gris-bg p-6 sm:p-8 transition hover:shadow-[0_8px_32px_rgba(0,0,0,0.07)]"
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
