import type { Metadata } from 'next';
import type { WpSiteSettings } from './wp-site-settings';

export function buildWpSeoMetadata(input: {
  locale: 'es' | 'en';
  title?: string | null;
  seoTitle?: string | null;
  description?: string | null;
  seoDescription?: string | null;
  canonical: string;
  languages?: Record<string, string>;
  ogImage?: string | null;
  type?: 'website' | 'article';
  preview?: boolean;
  siteSettings?: WpSiteSettings | null;
}): Metadata {
  const siteName = input.siteSettings?.identity.name || 'Libertarian Forum';
  const resolvedTitle = (input.seoTitle || input.title || siteName).trim();
  const resolvedDescription = (
    input.seoDescription ||
    input.description ||
    input.siteSettings?.identity.description ||
    ''
  ).trim();
  const resolvedImage = input.ogImage || input.siteSettings?.identity.ogImageUrl || undefined;

  return {
    title: input.seoTitle?.trim() ? { absolute: resolvedTitle } : resolvedTitle,
    description: resolvedDescription,
    alternates: {
      canonical: input.canonical,
      ...(input.languages ? { languages: input.languages } : {}),
    },
    ...(input.preview ? { robots: { index: false, follow: false } } : {}),
    openGraph: {
      title: resolvedTitle,
      description: resolvedDescription,
      siteName,
      locale: input.locale === 'es' ? 'es_ES' : 'en_US',
      type: input.type ?? 'website',
      url: input.canonical,
      ...(resolvedImage ? { images: [resolvedImage] } : {}),
    },
    twitter: {
      card: 'summary_large_image',
      title: resolvedTitle,
      description: resolvedDescription,
      ...(resolvedImage ? { images: [resolvedImage] } : {}),
    },
  };
}
