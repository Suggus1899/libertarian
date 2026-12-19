import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import { draftMode } from 'next/headers';
import { PageHero } from '@/components/PageHero';
import { SubscribeForm } from '@/components/SubscribeForm';
import { WpPageContent } from '@/components/WpPageContent';
import { buildAlternates } from '@/lib/seo';
import { getWpFormSchema } from '@/lib/wp-forms';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData } from '@/lib/wp-pages';

type Props = {
  params: Promise<{ locale: string }>;
};

async function loadSubscribePageData(locale: string) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    subscribePage: { pageTitle: string; eyebrow: string; h1: string; intro: string };
  };
  return getWpPageData(safeLocale, 'suscribirse', { subscribePage: msgs.subscribePage }, { strictCms: true });
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const data = await loadSubscribePageData(locale);
  return {
    title: data.subscribePage.pageTitle,
    description: data.subscribePage.intro,
    alternates: buildAlternates(locale, '/suscribirse'),
  };
}

export default async function SubscribePage({ params }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const data = await loadSubscribePageData(locale);
  const sp = data.subscribePage;
  const isPreview = (await draftMode()).isEnabled;
  const formSchema = await getWpFormSchema(locale === 'en' ? 'en' : 'es', { preview: isPreview });
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);

  if (visualLayout) {
    return (
      <>
        <WpPageContent html={visualLayout} />
        <section className="bg-blanco px-6 py-20 text-center lg:px-14">
          <div className="mx-auto max-w-2xl">
            <SubscribeForm schema={formSchema.subscribe} formVersion={formSchema.version} />
          </div>
        </section>
      </>
    );
  }

  return (
    <>
      <PageHero
        eyebrowKey="subscribePage.eyebrow"
        titleKey="subscribePage.h1"
        introKey="subscribePage.intro"
        eyebrow={sp.eyebrow}
        title={sp.h1}
        intro={sp.intro}
        bgText="NEWSLETTER"
      />
      <div className="gold-divider" />
      <section className="bg-blanco px-6 py-20 text-center lg:px-14">
        <div className="mx-auto max-w-2xl">
          <SubscribeForm schema={formSchema.subscribe} formVersion={formSchema.version} />
        </div>
      </section>
    </>
  );
}
