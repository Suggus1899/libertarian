'use client';

import { useSyncExternalStore } from 'react';
import { useLocale, useTranslations } from 'next-intl';

function readAvailableLocalesSnapshot(currentLocale: string): string {
  const safeCurrent: 'es' | 'en' = currentLocale === 'en' ? 'en' : 'es';
  if (typeof document === 'undefined') return 'es,en';
  const meta = document.querySelector<HTMLMetaElement>('meta[name="lf-available-locales"]');
  if (meta?.content) {
    const parsed = meta.content
      .split(',')
      .map((s) => s.trim())
      .filter((s): s is 'es' | 'en' => s === 'es' || s === 'en');
    if (parsed.length > 0) {
      if (!parsed.includes(safeCurrent)) parsed.unshift(safeCurrent);
      return Array.from(new Set(parsed)).join(',');
    }
  }
  return 'es,en';
}

function subscribeHead(callback: () => void): () => void {
  if (typeof document === 'undefined') return () => {};
  const observer = new MutationObserver(callback);
  observer.observe(document.head, { childList: true, subtree: true, attributes: true });
  return () => observer.disconnect();
}

export function LocaleSwitcher() {
  const t = useTranslations('nav');
  const currentLocale = useLocale();
  const snapshot = useSyncExternalStore(
    subscribeHead,
    () => readAvailableLocalesSnapshot(currentLocale),
    () => 'es,en',
  );
  const available = snapshot.split(',').filter((l) => l === 'es' || l === 'en');

  function onChange(nextLocale: string) {
    const altLink = document.querySelector<HTMLLinkElement>(
      `link[rel="alternate"][hreflang="${nextLocale}"]`,
    );
    if (altLink?.href) {
      try {
        const target = new URL(altLink.href, window.location.origin);
        window.location.href = target.pathname + window.location.search;
        return;
      } catch {
        // Fallback to prefix swap below
      }
    }

    const path = window.location.pathname;
    const match = path.match(/^\/(es|en)(\/.*)?$/);
    const rest = match?.[2] ?? '/';
    window.location.href =
      `/${nextLocale}${rest === '/' ? '' : rest}` + window.location.search;
  }

  return (
    <div className="flex items-center">
      <label htmlFor="locale-switch" className="sr-only">
        {t('selectLanguage')}
      </label>
      <select
        id="locale-switch"
        value={currentLocale}
        onChange={(e) => onChange(e.target.value)}
        className="border border-gris-brd bg-blanco px-2 py-1.5 text-[0.72rem] font-semibold uppercase tracking-[1.5px] text-negro outline-none transition focus:border-negro"
      >
        {available.includes('es') && <option value="es">{t('lang.es')}</option>}
        {available.includes('en') && <option value="en">{t('lang.en')}</option>}
      </select>
    </div>
  );
}
