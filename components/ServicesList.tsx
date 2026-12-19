'use client';

import { CollectionEmpty, RelatedLinks } from './Collection';
import { useTranslations } from 'next-intl';
import { FileText, Megaphone, Target, Search, GraduationCap } from 'lucide-react';
import type { ServiceItem } from '@/lib/wp-pages';
import { Button } from './Button';

const ICONS = [FileText, Megaphone, Target, Search, GraduationCap];

export function ServicesList({
  items,
  requestLabel,
  highlightId,
}: {
  items: ServiceItem[];
  requestLabel?: string;
  highlightId?: number;
}) {
  const t = useTranslations('services');

  return (
    <section className="bg-blanco px-6 py-16 lg:px-14">
      <div className="mx-auto max-w-6xl">
        {!items.length && <CollectionEmpty />}
        {items.map((svc, idx) => {
          const Icon = ICONS[idx % ICONS.length];
          return (
            <article
              key={svc.id}
              id={`service-${svc.id}`}
              className={`mb-5 grid items-start gap-8 border p-10 transition hover:shadow-[0_8px_32px_rgba(0,0,0,0.07)] md:grid-cols-[80px_1fr] ${
                highlightId && svc.id === highlightId ? 'border-dorado ring-2 ring-dorado' : 'border-gris-brd'
              }`}
            >
              <div className="flex h-20 w-20 items-center justify-center bg-negro text-blanco">
                <Icon className="h-9 w-9" strokeWidth={1.5} />
              </div>
              <div>
                <h3 className="font-display text-[1.2rem] font-extrabold uppercase tracking-[1.5px] text-negro">
                  {svc.title}
                </h3>
                <p className="mt-2.5 text-[0.95rem] leading-[1.8] text-gris-med">
                  {svc.description}
                </p>
                <RelatedLinks articles={svc.related} />
                <div className="mt-5">
                  <Button href="/contacto" className="py-2.5 text-xs">
                    {requestLabel ?? t('request')}
                  </Button>
                </div>
              </div>
            </article>
          );
        })}
      </div>
    </section>
  );
}
