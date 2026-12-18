import { Montserrat } from 'next/font/google';
import { draftMode, headers } from 'next/headers';
import { CSSProperties, ReactNode } from 'react';
import { Metadata } from 'next';
import { getWpSiteSettings } from '@/lib/wp-site-settings';
import './globals.css';

const montserrat = Montserrat({
  weight: ['400', '500', '600', '700', '800', '900'],
  style: ['normal', 'italic'],
  subsets: ['latin'],
  variable: '--font-montserrat',
  display: 'swap',
});

const siteUrl = process.env.NEXT_PUBLIC_SITE_URL || 'http://localhost:3000';

export const metadata: Metadata = {
  metadataBase: new URL(siteUrl),
};

export default async function RootLayout({ children }: { children: ReactNode }) {
  // Resolves the locale negotiated by the next-intl middleware for the current
  // request. Works even here in the true root layout — which sits *above* the
  // `[locale]` segment and therefore has no access to it via `params` — because
  // it reads the middleware's own resolution instead of a route param. This
  // keeps the whole layout a Server Component (no client-side JS needed just
  // to set <html lang>).
  const headersList = await headers();
  const locale = headersList.get('x-next-intl-locale') ?? 'es';
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const settings = await getWpSiteSettings(safeLocale, { preview: (await draftMode()).isEnabled });
  const appearance = settings?.appearance;
  const rootStyle = appearance
    ? ({
        '--lf-accent-light': appearance.accentLight,
        '--lf-accent-dark': appearance.accentDark,
        '--lf-accent-action': appearance.accentDark,
        '--lf-accent-on-dark': appearance.accentDark,
        '--spacing': `calc(0.25rem * ${appearance.spacingScale})`,
        '--lf-button-radius': appearance.buttonStyle === 'pill'
          ? '9999px'
          : appearance.buttonStyle === 'rounded'
            ? '0.5rem'
            : '0',
        fontSize: `${appearance.fontScale * 100}%`,
      } as CSSProperties)
    : undefined;

  if (rootStyle && appearance?.fontFamily !== 'brand') {
    Object.assign(rootStyle, {
        '--font-montserrat': appearance?.fontFamily === 'serif'
        ? 'ui-serif, Georgia, Cambria, "Times New Roman", serif'
        : 'ui-sans-serif, system-ui, sans-serif',
    });
  }

  return (
    <html lang={safeLocale} data-button-style={appearance?.buttonStyle} style={rootStyle} data-scroll-behavior="smooth" className={`${montserrat.variable} antialiased`} suppressHydrationWarning>
      <head>
        {/* Prevents flash of wrong theme on load */}
        <script dangerouslySetInnerHTML={{ __html: `(function(){try{var t=localStorage.getItem('theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}})();` }} />
      </head>
      <body className="min-h-screen bg-blanco text-negro font-sans">
        {children}
      </body>
    </html>
  );
}
