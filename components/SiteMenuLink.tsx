'use client';

import { ReactNode } from 'react';
import { Link } from '@/i18n/routing';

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
