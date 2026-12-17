'use client';

import { useTranslations } from 'next-intl';
import { renderRichInline } from '@/lib/rich-text';

interface PageHeroProps {
  eyebrowKey: string;
  titleKey: string;
  introKey: string;
  eyebrow?: string;
  title?: string;
  intro?: string;
  bgText?: string;
  as?: 'h1' | 'p';
}

export function PageHero({
  eyebrowKey,
  titleKey,
  introKey,
  eyebrow,
  title,
  intro,
  bgText,
  as = 'h1',
}: PageHeroProps) {
  const t = useTranslations();
  const Heading = as;

  return (
    <div className="section-dark relative overflow-hidden bg-negro px-6 py-20 lg:px-14 lg:py-24">
      {bgText && (
        <div className="pointer-events-none absolute -right-4 top-1/2 -translate-y-1/2 select-none overflow-hidden sm:right-0">
          <span className="page-hero-watermark block -translate-x-5 font-display font-black uppercase">
            {bgText}
          </span>
        </div>
      )}

      <div className="relative z-10 mx-auto max-w-3xl lg:mx-0">
        <div className="eyebrow mb-3.5">{eyebrow ?? t(eyebrowKey)}</div>
        <Heading className="font-display text-[clamp(1.6rem,5.5vw,3.6rem)] font-black leading-[1.1] text-blanco">
          {title
            ? renderRichInline(title)
            : t.rich(titleKey, {
                br: () => <br />,
                em: (chunks) => <em className="italic text-dorado">{chunks}</em>,
              })}
        </Heading>
        <p className="mt-5 max-w-[640px] text-base leading-[1.8] text-white/60">
          {intro ?? t(introKey)}
        </p>
      </div>
    </div>
  );
}
