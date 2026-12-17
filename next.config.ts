import type { NextConfig } from 'next';
import createNextIntlPlugin from 'next-intl/plugin';

const wpMediaHostname = process.env.WP_MEDIA_HOSTNAME?.trim();

const nextConfig: NextConfig = {
  images: {
    unoptimized: true,
    remotePatterns: [
      { protocol: 'https', hostname: '**.public.blob.vercel-storage.com' },
      { protocol: 'https', hostname: '**.supabase.co' },
      { protocol: 'http', hostname: 'libertarian-cms.local' },
      { protocol: 'https', hostname: 'libertarian-cms.local' },
      ...(wpMediaHostname
        ? [
            { protocol: 'https' as const, hostname: wpMediaHostname },
            { protocol: 'http' as const, hostname: wpMediaHostname },
          ]
        : []),
    ],
  },
};

export default createNextIntlPlugin('./i18n/request.ts')(nextConfig);
