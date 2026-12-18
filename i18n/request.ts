import { getRequestConfig } from 'next-intl/server';
import { hasLocale } from 'next-intl';
import { draftMode } from 'next/headers';
import { routing } from './routing';
import { getWpSiteSettings, mergeWpMessageOverrides } from '@/lib/wp-site-settings';

export default getRequestConfig(async ({ requestLocale }) => {
  const resolvedLocale = await requestLocale;
  const locale = hasLocale(routing.locales, resolvedLocale)
    ? resolvedLocale
    : routing.defaultLocale;

  const messages = (await import(`../messages/${locale}.json`)).default;
  const isPreview = (await draftMode()).isEnabled;
  const settings = await getWpSiteSettings(locale, { preview: isPreview });

  return {
    locale,
    messages: settings
      ? mergeWpMessageOverrides(messages, settings.texts)
      : messages,
  };
});
