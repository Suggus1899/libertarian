import { notFound } from 'next/navigation';
import { hasLocale, NextIntlClientProvider } from 'next-intl';
import { getTranslations, setRequestLocale } from 'next-intl/server';
import { ReactNode } from 'react';
import { Metadata } from 'next';
import { draftMode } from 'next/headers';
import { routing, getPathname } from '@/i18n/routing';
import { Navigation } from '@/components/Navigation';
import { Footer } from '@/components/Footer';
import { SkipLink } from '@/components/SkipLink';
import { Intro } from '@/components/Intro';
import { buildCanonical } from '@/lib/seo';
import { getWpSiteSettings } from '@/lib/wp-site-settings';

type Props = {
  params: Promise<{ locale: string }>;
};

// Default Open Graph / Twitter Card metadata inherited by every page in the
// site unless a page overrides it (e.g. the essay detail page sets its own
// image). Without this, sharing most pages on WhatsApp/Twitter/Slack shows no
// preview image or title.
export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale } = await params;
  const msgs = (await import(`../../messages/${locale}.json`)).default as { metadata: { title: string; description: string } };
  const isPreview = (await draftMode()).isEnabled;
  const settings = await getWpSiteSettings(locale === 'en' ? 'en' : 'es', { preview: isPreview });
  const siteName = settings?.identity.name || msgs.metadata.title;
  const description = settings?.identity.description || msgs.metadata.description;
  const socialImage = settings?.identity.ogImageUrl;

  return {
    title: {
      template: `%s — ${siteName}`,
      default: siteName,
    },
    description,
    keywords: [
      'libertarianismo',
      'think tank',
      'libertad',
      'mercado libre',
      'ensayos políticos',
      'libertarian forum',
      'libertarianism',
    ],
    authors: [{ name: siteName }],
    creator: siteName,
    publisher: siteName,
    metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL || 'http://localhost:3000'),
    robots: isPreview
      ? { index: false, follow: false }
      : {
          index: true,
          follow: true,
          googleBot: {
            index: true,
            follow: true,
            'max-video-preview': -1,
            'max-image-preview': 'large',
            'max-snippet': -1,
          },
        },
    alternates: {
      canonical: buildCanonical(locale, '/'),
      languages: {
        es: getPathname({ locale: 'es', href: '/' }),
        en: getPathname({ locale: 'en', href: '/' }),
        'x-default': getPathname({ locale: 'es', href: '/' }),
      },
    },
    // `images` is intentionally omitted so the file-based
    // app/[locale]/opengraph-image.tsx convention supplies the default image.
    openGraph: {
      siteName,
      locale: locale === 'es' ? 'es_ES' : 'en_US',
      type: 'website',
      url: buildCanonical(locale, '/'),
      ...(socialImage ? { images: [socialImage] } : {}),
    },
    twitter: {
      card: 'summary_large_image',
      ...(socialImage ? { images: [socialImage] } : {}),
    },
  };
}

export default async function LocaleLayout({
  children,
  params,
}: {
  children: ReactNode;
  params: Promise<{ locale: string }>;
}) {
  const { locale } = await params;
  if (!hasLocale(routing.locales, locale)) {
    notFound();
  }
  setRequestLocale(locale);

  const settings = await getWpSiteSettings(locale === 'en' ? 'en' : 'es', { preview: (await draftMode()).isEnabled });
  const messages = (await import(`../../messages/${locale}.json`)).default;
  const t = await getTranslations({ locale, namespace: 'metadata' });
  const siteUrl = process.env.NEXT_PUBLIC_SITE_URL || 'http://localhost:3000';
  const siteName = settings?.identity.name || 'Libertarian Forum';
  const siteDescription = settings?.identity.description || t('description');

  const jsonLd = [
    {
      '@context': 'https://schema.org',
      '@type': 'Organization',
      name: siteName,
      url: siteUrl,
      logo: settings?.identity.iconUrl || `${siteUrl}/icon`,
      description: siteDescription,
    },
    {
      '@context': 'https://schema.org',
      '@type': 'WebSite',
      name: siteName,
      url: buildCanonical(locale, '/'),
      inLanguage: locale === 'es' ? 'es-ES' : 'en-US',
    },
  ];

  return (
    <NextIntlClientProvider messages={messages} locale={locale}>
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }}
      />
      <Intro siteName={siteName} emblemUrl={settings?.identity.emblemUrl ?? null} />
      <SkipLink />
      <Navigation settings={settings} siteName={siteName} />
      <main id="main-content">{children}</main>
      <Footer settings={settings} siteName={siteName} />
    </NextIntlClientProvider>
  );
}
