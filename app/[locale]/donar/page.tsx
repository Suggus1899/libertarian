import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import { PageHero } from '@/components/PageHero';
import { Link } from '@/i18n/routing';
import { Heart } from 'lucide-react';
import { buildAlternates } from '@/lib/seo';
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
      methods: Array<{ name: string; description: string }>;
      cta: string;
    };
  };
  return getWpPageData(safeLocale, 'donar', { donatePage: msgs.donatePage });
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
            {dp.methods.map((method) => (
              <div
                key={method.name}
                className="flex flex-col items-start border border-gris-brd bg-gris-bg p-6 sm:p-8 transition hover:shadow-[0_8px_32px_rgba(0,0,0,0.07)]"
              >
                <div className="mb-4 flex h-12 w-12 items-center justify-center bg-negro text-blanco">
                  <Heart className="h-6 w-6" strokeWidth={1.5} />
                </div>
                <h3 className="font-display text-lg font-bold text-negro">
                  {method.name}
                </h3>
                <p className="mt-2 flex-1 text-sm leading-[1.75] text-gris-med">
                  {method.description}
                </p>
              </div>
            ))}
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
