import type { MetadataRoute } from 'next';
import { getWpSiteSettings } from '@/lib/wp-site-settings';

export default async function manifest(): Promise<MetadataRoute.Manifest> {
  const settings = await getWpSiteSettings('es');
  return {
    name: settings?.identity.name ?? 'Libertarian Forum',
    short_name: settings?.identity.shortName ?? 'Libertarian Forum',
    description: settings?.identity.description ?? 'Laboratorio de ideas libertario. Investigación, análisis y estrategia.',
    start_url: '/',
    display: 'standalone',
    background_color: '#ffffff',
    theme_color: settings?.appearance.accentDark ?? '#0d0d0d',
    icons: [
      {
        src: '/icon',
        sizes: '192x192',
        type: 'image/png',
      },
    ],
  };
}
