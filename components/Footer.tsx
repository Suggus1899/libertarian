'use client';

import Image from 'next/image';
import { useTranslations } from 'next-intl';
import { Link } from '@/i18n/routing';
import { SiteMenuLink } from './SiteMenuLink';
import type { WpFooterMenuGroup, WpMenuItem, WpSiteSettings } from '@/lib/wp-site-settings';

type FooterEntry = Omit<WpMenuItem, 'id' | 'children' | 'ariaLabel' | 'cta' | 'external' | 'target'> & {
  id: string | number;
  children: FooterEntry[];
  ariaLabel?: string;
  external?: boolean;
  target?: '_blank' | '_self';
};

function FooterMenuItems({ items, depth = 0 }: { items: FooterEntry[]; depth?: number }) {
  return (
    <ul className={depth > 0 ? 'ml-4 mt-2 space-y-2 border-l border-white/15 pl-4' : 'space-y-2'}>
      {items.map((item) => (
        <li key={item.id}>
          <SiteMenuLink
            href={item.href}
            external={item.external}
            target={item.target}
            ariaLabel={item.ariaLabel}
            className="block min-h-11 py-2 text-[0.85rem] text-white/65 transition-colors hover:text-blanco focus-visible:text-blanco"
          >
            {item.label}
          </SiteMenuLink>
          {item.children.length > 0 && <FooterMenuItems items={item.children} depth={depth + 1} />}
        </li>
      ))}
    </ul>
  );
}

export function Footer({
  settings,
  siteName = 'Libertarian Forum',
}: {
  settings: WpSiteSettings | null;
  siteName?: string;
}) {
  const t = useTranslations();
  const footerMenus: WpFooterMenuGroup[] = settings?.menus.footer ?? [];
  const fallbackGroups: Array<{ id: string; heading: string; items: FooterEntry[] }> = [
    {
      id: 'navigation',
      heading: t('footer.navigation'),
      items: [
        { id: 'home', label: t('nav.home'), href: '/', children: [] },
        { id: 'about', label: t('nav.nosotros'), href: '/nosotros', children: [] },
        { id: 'services', label: t('nav.servicios'), href: '/servicios', children: [] },
        { id: 'essays', label: t('nav.ensayos'), href: '/ensayos', children: [] },
        { id: 'contact', label: t('nav.contacto'), href: '/contacto', children: [] },
      ],
    },
    {
      id: 'explore',
      heading: t('footer.explore'),
      items: [
        { id: 'team', label: t('teamPage.pageTitle'), href: '/equipo', children: [] },
        { id: 'resources', label: t('resourcesPage.pageTitle'), href: '/recursos', children: [] },
        { id: 'subscribe', label: t('subscribePage.pageTitle'), href: '/suscribirse', children: [] },
        { id: 'donate', label: t('donatePage.pageTitle'), href: '/donar', children: [] },
      ],
    },
    {
      id: 'legal',
      heading: t('footer.legal'),
      items: [
        { id: 'privacy', label: t('privacyPage.pageTitle'), href: '/privacidad', children: [] },
        { id: 'terms', label: t('termsPage.pageTitle'), href: '/terminos', children: [] },
      ],
    },
  ];

  const menuGroups = fallbackGroups
    .map((fallback) => {
      const configured = footerMenus.find((group) => group.id === fallback.id);
      if (!configured?.assigned) return fallback;
      return {
        id: fallback.id,
        heading: configured.heading || fallback.heading,
        items: configured.items,
      };
    })
    .filter((group) => group.items.length > 0);
  const logo = settings?.identity.logoUrl ?? '/images/logo-icon.png';
  const logoAlt = settings?.identity.logoAlt || '';
  const email = settings?.identity.contactEmail;
  const socialLinks = (['instagram', 'twitter', 'linkedin'] as const)
    .map((network) => ({ href: settings?.social[network] ?? '', label: t(`footer.social.${network}`) }))
    .filter((item) => item.href.length > 0);

  return (
    <footer className="section-dark bg-negro px-6 py-14 lg:px-14">
      <div className="mx-auto grid max-w-7xl gap-8 md:grid-cols-2 lg:grid-cols-5 lg:gap-10">
        <div className="lg:col-span-2">
          <Link href="/" aria-label={siteName} className="mb-4 flex min-h-11 items-center gap-3">
            <Image
              src={logo}
              alt={logoAlt}
              height={48}
              width={50}
              className="h-12 w-auto brightness-0 invert"
              unoptimized
            />
            <span className="font-black uppercase leading-[1.05] tracking-tight text-blanco" style={{ fontSize: '0.95rem' }}>
              {siteName}
            </span>
          </Link>
          <p className="max-w-sm text-[0.85rem] leading-[1.75] text-white/65">
            {t('footer.tagline')}
          </p>
        </div>

        {menuGroups.map((group) => (
          <nav key={group.id} aria-label={group.heading}>
            <h2 className="mb-4 font-display text-[0.72rem] font-bold uppercase tracking-[3px] text-dorado">
              {group.heading}
            </h2>
            <FooterMenuItems items={group.items} />
          </nav>
        ))}

        <div>
          <h2 className="mb-4 font-display text-[0.72rem] font-bold uppercase tracking-[3px] text-dorado">
            {t('footer.contact')}
          </h2>
          <ul className="space-y-2 text-[0.85rem] text-white/65">
            {email && <li><a href={`mailto:${email}`} className="block min-h-11 py-2 transition-colors hover:text-blanco">{email}</a></li>}
            {socialLinks.map((social) => (
              <li key={social.href}>
                <a href={social.href} target="_blank" rel="noopener noreferrer" aria-label={social.label} className="block min-h-11 py-2 transition-colors hover:text-blanco">
                  {social.label}
                </a>
              </li>
            ))}
          </ul>
        </div>
      </div>

      <div className="mx-auto mt-12 flex max-w-7xl flex-col items-center justify-between gap-4 border-t border-white/[0.12] pt-6 text-[0.75rem] text-white/60 md:flex-row">
        <span>{t('footer.copy')}</span>
        <span>{t('footer.motto')}</span>
      </div>
    </footer>
  );
}
