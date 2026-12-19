'use client';

import { ReactNode } from 'react';
import NextLink from 'next/link';
import { useLocale } from 'next-intl';
import { Link, routing } from '@/i18n/routing';

const KNOWN_ROUTES = new Set<string>(Object.keys(routing.pathnames));

function isKnownStaticRoute(href: string): boolean {
  if (href.startsWith('#')) return true;
  const basePath = href.split(/[?#]/)[0] || '/';
  if (KNOWN_ROUTES.has(basePath)) return true;
  return basePath.startsWith('/ensayos/') || basePath.startsWith('/essays/');
}

export function SiteMenuLink({
  href,
  external = false,
  target = '_self',
  ariaLabel,
  className,
  onClick,
  children,
}: {
  href: string;
  external?: boolean;
  target?: '_blank' | '_self';
  ariaLabel?: string;
  className: string;
  onClick?: () => void;
  children: ReactNode;
}) {
  const locale = useLocale();

  if (external || href.startsWith('mailto:') || href.startsWith('tel:')) {
    return (
      <a
        href={href}
        target={target}
        rel={target === '_blank' ? 'noopener noreferrer' : undefined}
        aria-label={ariaLabel || undefined}
        className={className}
        onClick={onClick}
      >
        {children}
      </a>
    );
  }

  if (!isKnownStaticRoute(href)) {
    const cleanPath = href.startsWith('/') ? href : `/${href}`;
    const prefixed = cleanPath.startsWith(`/${locale}/`) || cleanPath === `/${locale}`
      ? cleanPath
      : `/${locale}${cleanPath}`;
    return (
      <NextLink
        href={prefixed}
        aria-label={ariaLabel || undefined}
        className={className}
        onClick={onClick}
      >
        {children}
      </NextLink>
    );
  }

  return (
    <Link
      href={href as Parameters<typeof Link>[0]['href']}
      aria-label={ariaLabel || undefined}
      className={className}
      onClick={onClick}
    >
      {children}
    </Link>
  );
}
