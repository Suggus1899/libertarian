'use client';

import { useLocale } from 'next-intl';
import { Button } from '@/components/Button';

export default function LocaleError({
  reset,
}: {
  error: Error & { digest?: string };
  reset: () => void;
}) {
  const locale = useLocale();
  const isEn = locale === 'en';

  return (
    <section className="flex min-h-[70vh] flex-col items-center justify-center bg-blanco px-6 py-24 text-center">
      <span className="font-display text-sm font-bold uppercase tracking-[3px] text-dorado">
        503
      </span>
      <h1 className="mt-4 font-display text-3xl font-black uppercase tracking-[1px] text-negro">
        {isEn ? 'Service temporarily unavailable' : 'Servicio temporalmente no disponible'}
      </h1>
      <p className="mt-4 max-w-md text-gris-med">
        {isEn
          ? 'We could not connect to the content server right now. Please try again in a few moments.'
          : 'No pudimos conectar con el gestor de contenidos en este momento. Intenta de nuevo en unos instantes.'}
      </p>
      <div className="mt-8">
        <Button type="button" variant="primary" onClick={() => reset()}>
          {isEn ? 'Retry' : 'Reintentar'}
        </Button>
      </div>
    </section>
  );
}
