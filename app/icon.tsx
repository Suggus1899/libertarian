import { ImageResponse } from 'next/og';
import { getWpSiteSettings } from '@/lib/wp-site-settings';

export const size = { width: 192, height: 192 };
export const contentType = 'image/png';

export default async function Icon() {
  const settings = await getWpSiteSettings('es');
  let imageSource: string | null = null;

  if (settings?.identity.iconUrl) {
    try {
      const response = await fetch(settings.identity.iconUrl, {
        next: { revalidate: 300, tags: ['wp-site-settings'] },
      });
      const mime = response.headers.get('content-type')?.split(';')[0].trim();
      if (response.ok && mime && ['image/png', 'image/jpeg', 'image/webp'].includes(mime)) {
        const image = Buffer.from(await response.arrayBuffer()).toString('base64');
        imageSource = `data:${mime};base64,${image}`;
      }
    } catch {
      imageSource = null;
    }
  }

  if (imageSource) {
    return new ImageResponse(
      <div style={{ display: 'flex', width: '100%', height: '100%', alignItems: 'center', justifyContent: 'center', background: '#ffffff' }}>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={imageSource} width={192} height={192} alt="" style={{ objectFit: 'contain' }} />
      </div>,
      { ...size },
    );
  }

  const firstLetter = settings?.identity.shortName.trim().charAt(0) || 'L';
  const foreground = settings?.appearance.accentDark ?? '#d4a017';
  return new ImageResponse(
    (
      <div
        style={{
          width: '100%',
          height: '100%',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          background: '#0d0d0d',
          color: foreground,
          fontSize: 132,
          fontWeight: 900,
          fontFamily: 'Georgia, serif',
        }}
      >
        {firstLetter}
      </div>
    ),
    { ...size },
  );
}
