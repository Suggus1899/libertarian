import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import { PageHero } from '@/components/PageHero';
import { WpPageContent } from '@/components/WpPageContent';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData } from '@/lib/wp-pages';

type Props = {
  params: Promise<{ locale: string }>;
};

async function loadPrivacyPageData(locale: string) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    metadata: { description: string };
    privacyPage: { pageTitle: string; eyebrow: string; h1: string; content: string[] };
  };
  const data = await getWpPageData(safeLocale, 'privacidad', { privacyPage: msgs.privacyPage }, { strictCms: true });
  return { data, fallbackIntro: msgs.metadata.description };
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const { data } = await loadPrivacyPageData(locale);
  return {
    title: data.privacyPage.pageTitle,
    description: data.privacyPage.content[0] ?? '',
    alternates: buildAlternates(locale, '/privacidad'),
  };
}

export default async function PrivacyPage({ params }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const { data, fallbackIntro } = await loadPrivacyPageData(locale);
  const pp = data.privacyPage;
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);
  if (visualLayout) return <WpPageContent html={visualLayout} />;

  return (
    <>
      <PageHero
        eyebrowKey="privacyPage.eyebrow"
        titleKey="privacyPage.h1"
        introKey="metadata.description"
        eyebrow={pp.eyebrow}
        title={pp.h1}
        intro={fallbackIntro}
        bgText="PRIVACY"
      />
      <div className="gold-divider" />
      <section className="bg-blanco px-6 py-16 lg:px-14">
        <div className="mx-auto max-w-3xl">
          {data.wpContentHtml ? (
            <div
              className="prose prose-lg max-w-none prose-headings:font-display prose-headings:text-negro prose-p:text-gris-med prose-a:text-dorado"
              dangerouslySetInnerHTML={{ __html: data.wpContentHtml }}
            />
          ) : (
            pp.content.map((p) => (
              <p key={p.slice(0, 20)} className="mb-6 text-base leading-[1.9] text-gris-med">
                {p}
              </p>
            ))
          )}
        </div>
      </section>
    </>
  );
}
