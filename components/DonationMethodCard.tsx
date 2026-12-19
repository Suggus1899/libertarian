import { Heart } from 'lucide-react';

export type DonationMethod = { name: string; description: string; url?: string };

function safeDonationDestination(value?: string): string | null {
  if (!value?.trim()) return null;

  try {
    const protocol = new URL(value, 'https://example.invalid').protocol;
    return ['http:', 'https:', 'mailto:', 'tel:'].includes(protocol) ? value : null;
  } catch {
    return null;
  }
}

export function DonationMethodCard({ method }: { method: DonationMethod }) {
  const className = 'flex flex-col items-start border border-gris-brd bg-gris-bg p-6 sm:p-8';
  const destination = safeDonationDestination(method.url);
  const content = (
    <>
      <div className="mb-4 flex h-12 w-12 items-center justify-center bg-negro text-blanco"><Heart className="h-6 w-6" strokeWidth={1.5} /></div>
      <h3 className="font-display text-lg font-bold text-negro">{method.name}</h3>
      <p className="mt-2 flex-1 text-sm leading-[1.75] text-gris-med">{method.description}</p>
    </>
  );

  if (destination) {
    return (
      <a
        href={destination}
        target="_blank"
        rel="noopener noreferrer"
        aria-label={`${method.name}: ${method.description}`}
        className={`${className} transition hover:shadow-[0_8px_32px_rgba(0,0,0,0.07)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-dorado`}
      >
        {content}
      </a>
    );
  }

  return <div className={className}>{content}</div>;
}
