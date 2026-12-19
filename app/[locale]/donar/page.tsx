import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import { PageHero } from '@/components/PageHero';
import { Link } from '@/i18n/routing';
import { DonationMethodCard, type DonationMethod } from '@/components/DonationMethodCard';
import { WpPageContent } from '@/components/WpPageContent';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData } from '@/lib/wp-pages';

type Props = {
  params: Promise<{ locale: string }>;
};

async function loadDonatePageData(locale: string) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    donatePage: {
      pageTitle: string;
      eyebrow: string;
      h1: string;
      intro: string;
      methodsTitle: string;
      methods: DonationMethod[];
      cta: string;
    };
  };
  return getWpPageData(safeLocale, 'donar', { donatePage: msgs.donatePage }, { strictCms: true });
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const data = await loadDonatePageData(locale);
  return {
    title: data.donatePage.pageTitle,
    description: data.donatePage.intro,
    alternates: buildAlternates(locale, '/donar'),
  };
}

export default async function DonatePage({ params }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const data = await loadDonatePageData(locale);
  const dp = data.donatePage;
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);

  if (visualLayout) {
    return (
      <>
        <WpPageContent html={visualLayout} />
        <section className="bg-blanco px-6 py-16 lg:px-14">
          <div className="mx-auto max-w-5xl">
            <h2 className="mb-10 text-center font-display text-2xl font-black uppercase tracking-[1px] text-negro">{dp.methodsTitle}</h2>
            <div className="grid gap-6 md:grid-cols-2">
              {dp.methods.map((method) => <DonationMethodCard key={method.name} method={method} />)}
            </div>
            <div className="mt-14 text-center"><Link href="/contacto" className="btn-p">{dp.cta}</Link></div>
          </div>
        </section>
      </>
    );
  }

  return (
    <>
      <PageHero
        eyebrowKey="donatePage.eyebrow"
        titleKey="donatePage.h1"
        introKey="donatePage.intro"
        eyebrow={dp.eyebrow}
        title={dp.h1}
        intro={dp.intro}
        bgText="SUPPORT"
      />
      <div className="gold-divider" />
      <section className="bg-blanco px-6 py-16 lg:px-14">
        <div className="mx-auto max-w-5xl">
          <h2 className="mb-10 text-center font-display text-2xl font-black uppercase tracking-[1px] text-negro">
            {dp.methodsTitle}
          </h2>
          <div className="grid gap-6 md:grid-cols-2">
            {dp.methods.map((method) => <DonationMethodCard key={method.name} method={method} />)}
          </div>
          <div className="mt-14 text-center">
            <Link href="/contacto" className="btn-p">
              {dp.cta}
            </Link>
          </div>
        </div>
      </section>
    </>
  );
}
