import { ImageResponse } from 'next/og';
import { getWpSiteSettings } from '@/lib/wp-site-settings';

export const size = { width: 1200, height: 630 };
export const contentType = 'image/png';

export default async function OpengraphImage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale } = await params;
  const settings = await getWpSiteSettings(locale === 'en' ? 'en' : 'es');
  const siteName = settings?.identity.name ?? 'Libertarian Forum';
  const tagline = settings?.identity.tagline ?? 'Think Tank Libertario';
  const accent = settings?.appearance.accentDark ?? '#d4a017';
  return new ImageResponse(
    (
      <div
        style={{
          width: '100%',
          height: '100%',
          display: 'flex',
          flexDirection: 'column',
          alignItems: 'center',
          justifyContent: 'center',
          background: '#0d0d0d',
          color: '#ffffff',
          fontFamily: 'Georgia, serif',
        }}
      >
        <div
          style={{
            fontSize: 22,
            letterSpacing: 8,
            textTransform: 'uppercase',
          color: accent,
            marginBottom: 24,
          }}
        >
          {tagline}
        </div>
        <div
          style={{
            fontSize: 72,
            fontWeight: 900,
            textTransform: 'uppercase',
            textAlign: 'center',
            padding: '0 60px',
            lineHeight: 1.1,
          }}
        >
          {siteName}
        </div>
      </div>
    ),
    { ...size },
  );
}
