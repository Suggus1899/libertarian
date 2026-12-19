import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import { PageHero } from '@/components/PageHero';
import { Button } from '@/components/Button';
import { WpPageContent } from '@/components/WpPageContent';
import type { FeaturesData } from '@/components/Features';
import type { AboutPreviewData } from '@/components/AboutPreview';
import { renderRichInline } from '@/lib/rich-text';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData } from '@/lib/wp-pages';

type Props = {
  params: Promise<{ locale: string }>;
};

async function loadAboutData(locale: string) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    aboutPage: {
      pageTitle: string;
      eyebrow: string;
      h1: string;
      intro: string;
      p1: string;
      p2: string;
      missionTitle: string;
      mission: string;
      visionTitle: string;
      vision: string;
      ctaPrimary: string;
      ctaSecondary: string;
    };
    features: FeaturesData;
    about: AboutPreviewData;
  };

  const [aboutPageData, homeData] = await Promise.all([
    getWpPageData(safeLocale, 'nosotros', {
      aboutPage: { ...msgs.aboutPage, valueOrder: ['research', 'debate', 'advice', 'network'] },
      values: msgs.about.values,
    }, { strictCms: true }),
    getWpPageData(safeLocale, 'home', {
      features: msgs.features,
      about: msgs.about,
    }, { strictCms: true }),
  ]);

  return { aboutPageData, homeData };
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const { aboutPageData } = await loadAboutData(locale);
  return {
    title: aboutPageData.aboutPage.pageTitle,
    description: aboutPageData.aboutPage.intro,
    alternates: buildAlternates(locale, '/nosotros'),
  };
}

export default async function AboutPage({ params }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const { aboutPageData, homeData } = await loadAboutData(locale);
  const ap = aboutPageData.aboutPage;
  const visualLayout = getWpPageSectionsHtml(aboutPageData.wpContentHtml);

  const values = [
    {
      key: 'research',
      title: homeData.features.research.title,
      description: homeData.features.research.description,
    },
    {
      key: 'debate',
      title: homeData.features.debate.title,
      description: homeData.features.debate.description,
    },
    {
      key: 'advice',
      title: homeData.features.advice.title,
      description: homeData.features.advice.description,
    },
    {
      key: 'network',
      title: aboutPageData.values.network.title,
      description: aboutPageData.values.network.description,
    },
  ];

  if (visualLayout) return <WpPageContent html={visualLayout} />;

  return (
    <>
      <PageHero
        eyebrowKey="aboutPage.eyebrow"
        titleKey="aboutPage.h1"
        introKey="aboutPage.intro"
        eyebrow={ap.eyebrow}
        title={ap.h1}
        intro={ap.intro}
        bgText="IDEAS"
      />
      <div className="gold-divider" />

      <section className="bg-blanco px-6 py-16 lg:px-14">
        <div className="mx-auto max-w-4xl">
          <p className="text-base leading-[1.9] text-gris-med">{renderRichInline(ap.p1)}</p>
          <p className="mt-5 text-base leading-[1.9] text-gris-med">{renderRichInline(ap.p2)}</p>

          <div className="mt-12 grid gap-6 md:grid-cols-2">
            <div className="border-l-[3px] border-l-dorado bg-gris-bg p-6 sm:p-8">
              <h3 className="font-display text-[1.5rem] font-bold text-negro">{ap.missionTitle}</h3>
              <p className="mt-4 leading-[1.8] text-gris-med">{ap.mission}</p>
            </div>
            <div className="border-l-[3px] border-l-dorado bg-gris-bg p-6 sm:p-8">
              <h3 className="font-display text-[1.5rem] font-bold text-negro">{ap.visionTitle}</h3>
              <p className="mt-4 leading-[1.8] text-gris-med">{ap.vision}</p>
            </div>
          </div>

          <div className="mt-12 grid gap-6 sm:grid-cols-2">
            {ap.valueOrder.flatMap((id) => values.filter((value) => value.key === id)).map(({ key, title, description }, index) => (
              <div
                key={`${key}-${index}`}
                className="relative border border-gris-brd bg-gris-bg p-6 sm:p-8"
              >
                <span className="absolute left-0 top-0 h-full w-[3px] bg-dorado" />
                <h4 className="font-display text-[0.9rem] font-extrabold uppercase tracking-[2px] text-negro">
                  {title}
                </h4>
                <p className="mt-2.5 text-[0.9rem] leading-[1.72] text-gris-med">{description}</p>
              </div>
            ))}
          </div>

          <div className="mt-12 flex flex-wrap gap-3.5">
            <Button href="/servicios">{ap.ctaPrimary}</Button>
            <Button href="/contacto" variant="outline">
              {ap.ctaSecondary}
            </Button>
          </div>
        </div>
      </section>
    </>
  );
}
