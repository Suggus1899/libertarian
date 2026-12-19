import { setRequestLocale } from 'next-intl/server';
import { Metadata } from 'next';
import { draftMode } from 'next/headers';
import { PageHero } from '@/components/PageHero';
import { ContactForm } from '@/components/ContactForm';
import { WpPageContent } from '@/components/WpPageContent';
import { buildAlternates } from '@/lib/seo';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';
import { getWpPageData } from '@/lib/wp-pages';
import { getWpFormSchema } from '@/lib/wp-forms';
import { getWpSiteSettings } from '@/lib/wp-site-settings';

type Props = {
  params: Promise<{ locale: string }>;
};

async function loadContactPageData(locale: string) {
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const msgs = (await import(`../../../messages/${safeLocale}.json`)).default as {
    contactPage: {
      pageTitle: string;
      eyebrow: string;
      h1: string;
      intro: string;
      infoTitle: string;
      infoDescription: string;
      formTitle: string;
      serviceOptions: string[];
    };
  };
  return getWpPageData(safeLocale, 'contacto', { contactPage: msgs.contactPage }, { strictCms: true });
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const data = await loadContactPageData(locale);
  return {
    title: data.contactPage.pageTitle,
    description: data.contactPage.intro,
    alternates: buildAlternates(locale, '/contacto'),
  };
}

export default async function ContactPage({ params }: Props) {
  const { locale } = await params;
  setRequestLocale(locale);

  const data = await loadContactPageData(locale);
  const cp = data.contactPage;
  const isPreview = (await draftMode()).isEnabled;
  const settings = await getWpSiteSettings(locale === 'en' ? 'en' : 'es', { preview: isPreview });
  const formSchema = await getWpFormSchema(locale === 'en' ? 'en' : 'es', { preview: isPreview });
  const contactEmail = settings?.identity.contactEmail ?? 'info@libertarianforum.org';
  const visualLayout = getWpPageSectionsHtml(data.wpContentHtml);

  if (visualLayout) {
    return (
      <>
        <WpPageContent html={visualLayout} />
        <section className="bg-blanco px-6 py-16 lg:px-14">
          <div className="mx-auto max-w-3xl">
            <ContactForm
              formTitle={cp.formTitle}
              serviceOptions={cp.serviceOptions}
              schema={formSchema.contact}
              formVersion={formSchema.version}
            />
          </div>
        </section>
      </>
    );
  }

  return (
    <>
      <PageHero
        eyebrowKey="contactPage.eyebrow"
        titleKey="contactPage.h1"
        introKey="contactPage.intro"
        eyebrow={cp.eyebrow}
        title={cp.h1}
        intro={cp.intro}
        bgText="CONTACT"
      />
      <div className="gold-divider" />

      <section className="bg-blanco px-6 py-16 lg:px-14">
        <div className="mx-auto grid max-w-6xl gap-16 lg:grid-cols-[1fr_2fr]">
          <div>
            <h3 className="font-display text-[1.4rem] font-bold text-negro">
              {cp.infoTitle}
            </h3>
            <p className="mt-4 text-[0.92rem] leading-[1.75] text-gris-med">
              {cp.infoDescription}
            </p>

            <a
              href={`mailto:${contactEmail}`}
              className="mt-8 flex items-center gap-3 text-sm text-gris-med transition hover:text-negro"
            >
              <span className="flex h-9 w-9 flex-shrink-0 items-center justify-center bg-negro text-[0.8rem] font-bold text-blanco">
                @
              </span>
              {contactEmail}
            </a>
          </div>

          <ContactForm
            formTitle={cp.formTitle}
            serviceOptions={cp.serviceOptions}
            schema={formSchema.contact}
            formVersion={formSchema.version}
          />
        </div>
      </section>
    </>
  );
}
