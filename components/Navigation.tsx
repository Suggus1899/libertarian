'use client';

import { ReactNode, useState } from 'react';
import Image from 'next/image';
import { ChevronDown, X } from 'lucide-react';
import { useTranslations } from 'next-intl';
import { Link, usePathname } from '@/i18n/routing';
import { LocaleSwitcher } from './LocaleSwitcher';
import { ThemeToggle } from './ThemeToggle';
import { SiteMenuLink } from './SiteMenuLink';
import type { WpMenuItem, WpSiteSettings } from '@/lib/wp-site-settings';

type MenuEntry = Omit<WpMenuItem, 'id' | 'children' | 'ariaLabel' | 'cta' | 'external' | 'target'> & {
  id: string | number;
  children: MenuEntry[];
  ariaLabel?: string;
  cta?: boolean;
  external?: boolean;
  target?: '_blank' | '_self';
};

export function Navigation({
  settings,
  siteName = 'Libertarian Forum',
}: {
  settings: WpSiteSettings | null;
  siteName?: string;
}) {
  const t = useTranslations('nav');
  const pathname = usePathname();
  const [isOpen, setIsOpen] = useState(false);
  const [openDropdown, setOpenDropdown] = useState<string | number | null>(null);
  const menuId = 'site-primary-navigation';

  const fallbackItems: MenuEntry[] = [
    {
      id: 'about',
      label: t('nosotros'),
      href: '/nosotros',
      children: [
        { id: 'who', label: t('dropdown.who'), href: '/nosotros', children: [] },
        { id: 'mission', label: t('dropdown.mission'), href: '/nosotros', children: [] },
        { id: 'values', label: t('dropdown.values'), href: '/nosotros', children: [] },
      ],
    },
    { id: 'services', label: t('servicios'), href: '/servicios', children: [] },
    {
      id: 'essays',
      label: t('ensayos'),
      href: '/ensayos',
      children: [
        { id: 'all-essays', label: t('dropdown.allEssays'), href: '/ensayos', children: [] },
        { id: 'essays-only', label: t('dropdown.essaysOnly'), href: '/ensayos?type=ensayo', children: [] },
        { id: 'opinions', label: t('dropdown.opinionOnly'), href: '/ensayos?type=opinion', children: [] },
      ],
    },
    { id: 'contact', label: t('contacto'), href: '/contacto', cta: true, children: [] },
  ];

  const items = settings?.menus.primary.length ? settings.menus.primary : fallbackItems;
  const logo = settings?.identity.logoUrl ?? '/images/logo-icon.png';
  const logoAlt = settings?.identity.logoAlt || '';

  function renderMobileItems(entries: MenuEntry[], depth = 0): ReactNode {
    return entries.map((entry) => (
      <div key={entry.id}>
        <SiteMenuLink
          href={entry.href}
          external={entry.external}
          target={entry.target}
          ariaLabel={entry.ariaLabel}
          onClick={() => setIsOpen(false)}
          className={`block min-h-11 py-3 text-sm font-semibold uppercase tracking-widest transition-colors hover:text-dorado focus-visible:outline-offset-2 ${depth > 0 ? 'text-gris-med' : 'text-negro'} ${entry.cta ? 'font-bold text-negro' : ''}`}
        >
          {entry.label}
        </SiteMenuLink>
        {entry.children.length > 0 && (
          <div className="ml-4 border-l border-gris-brd pl-4">
            {renderMobileItems(entry.children, depth + 1)}
          </div>
        )}
      </div>
    ));
  }

  return (
    <header className="fixed left-0 right-0 top-0 z-50 h-20 border-b border-gris-brd bg-blanco/97 backdrop-blur-md">
      <nav aria-label={t('brand')} className="mx-auto flex h-full max-w-7xl items-center justify-between px-6 lg:px-14">
        <Link href="/" aria-label={siteName} className="flex min-h-11 flex-shrink-0 items-center gap-3">
          <Image
            src={logo}
            alt={logoAlt}
            height={40}
            width={42}
            className="h-10 w-auto"
            priority
            unoptimized
          />
          <span className="font-black uppercase leading-[1.05] tracking-tight text-negro" style={{ fontSize: '0.875rem' }}>
            {siteName}
          </span>
        </Link>

        <div className="hidden items-center gap-1 md:flex">
          {items.map((item) => {
            const hasChildren = item.children.length > 0;
            const isExpanded = openDropdown === item.id;
            const isActive = pathname === item.href || (item.href !== '/' && pathname.startsWith(`${item.href}/`));
            return (
              <div
                key={item.id}
                className="group relative"
                onMouseEnter={() => hasChildren && setOpenDropdown(item.id)}
                onMouseLeave={() => hasChildren && setOpenDropdown(null)}
                onFocus={() => hasChildren && setOpenDropdown(item.id)}
                onBlur={(event) => {
                  if (hasChildren && !event.currentTarget.contains(event.relatedTarget as Node | null)) {
                    setOpenDropdown(null);
                  }
                }}
                onKeyDown={(event) => {
                  if (event.key === 'Escape') setOpenDropdown(null);
                }}
              >
                <SiteMenuLink
                  href={item.href}
                  external={item.external}
                  target={item.target}
                  ariaLabel={item.ariaLabel}
                  className={`${item.cta ? 'btn-contacto ml-2 bg-negro px-6 py-2.5 text-blanco hover:bg-gris-osc focus-visible:outline-offset-4' : 'flex min-h-11 items-center gap-1 px-4 py-2 text-[0.78rem] font-semibold uppercase tracking-[1.2px] text-gris-med transition-colors hover:text-negro'} ${isActive ? 'text-negro' : ''}`}
                >
                  {item.label}
                  {hasChildren && <ChevronDown aria-hidden="true" className="h-3.5 w-3.5" />}
                </SiteMenuLink>

                {hasChildren && (
                  <ul
                    role="menu"
                    aria-label={item.label}
                    className={`absolute left-0 top-full min-w-[220px] border border-gris-brd bg-blanco p-2 shadow-lg transition-all ${isExpanded ? 'pointer-events-auto translate-y-0 opacity-100' : 'pointer-events-none translate-y-[-6px] opacity-0'} group-hover:pointer-events-auto group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:pointer-events-auto group-focus-within:translate-y-0 group-focus-within:opacity-100`}
                  >
                    {item.children.map((child) => (
                      <li role="none" key={child.id}>
                        <SiteMenuLink
                          href={child.href}
                          external={child.external}
                          target={child.target}
                          ariaLabel={child.ariaLabel}
                          className="block min-h-11 px-5 py-3 text-[0.78rem] font-semibold uppercase tracking-[1px] text-gris-med transition-all hover:bg-gris-bg hover:pl-6 hover:text-negro focus-visible:bg-gris-bg"
                        >
                          {child.label}
                        </SiteMenuLink>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
            );
          })}

          <div className="ml-3 flex items-center gap-1">
            <ThemeToggle />
            <LocaleSwitcher />
          </div>
        </div>

        <button
          type="button"
          className="flex min-h-11 min-w-11 items-center justify-center md:hidden"
          onClick={() => setIsOpen(!isOpen)}
          onKeyDown={(event) => event.key === 'Escape' && setIsOpen(false)}
          aria-label={isOpen ? t('closeMenu') : t('openMenu')}
          aria-controls={menuId}
          aria-expanded={isOpen}
        >
          {isOpen ? <X aria-hidden="true" className="h-6 w-6 text-negro" /> : (
            <span aria-hidden="true" className="flex flex-col gap-[5px]">
              <span className="block h-[2px] w-6 bg-negro" />
              <span className="block h-[2px] w-6 bg-negro" />
              <span className="block h-[2px] w-6 bg-negro" />
            </span>
          )}
        </button>
      </nav>

      {isOpen && (
        <div id={menuId} className="border-b border-gris-brd bg-blanco px-6 pb-6 md:hidden">
          <div className="flex flex-col gap-1 pt-4">{renderMobileItems(items)}</div>
          <div className="mt-6 flex gap-2 border-t border-gris-brd pt-4">
            <ThemeToggle />
            <LocaleSwitcher />
          </div>
        </div>
      )}
    </header>
  );
}
