import Link from 'next/link';
import { draftMode } from 'next/headers';
import { notFound, permanentRedirect } from 'next/navigation';
import { setRequestLocale } from 'next-intl/server';
import type { Metadata } from 'next';
import { PageHero } from '@/components/PageHero';
import { WpPageContent } from '@/components/WpPageContent';
import { resolveDynamicWpPage, sanitizeSlugSegments } from '@/lib/wp-dynamic-pages';
import { getWpPageSectionsHtml } from '@/lib/wp-page-content';

type Props = {
  params: Promise<{ locale: string; slug: string[] }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale, slug } = await params;
  const safeLocale = locale === 'en' ? 'en' : 'es';
  const { isEnabled: isPreview } = await draftMode();
  const resolved = await resolveDynamicWpPage(safeLocale, slug, { preview: isPreview });

  if (resolved.kind !== 'page') {
    return {
      title: safeLocale === 'en' ? 'Page not found' : 'Página no encontrada',
      robots: { index: false, follow: false },
    };
  }

  const base = (process.env.NEXT_PUBLIC_SITE_URL || 'http://localhost:3000').replace(/\/$/, '');
  const canonical = `${base}/${safeLocale}${resolved.path}`;
  const languages: Record<string, string> = {
    [safeLocale]: canonical,
  };
  if (resolved.translation) {
    languages[resolved.translation.locale] = `${base}${resolved.translation.absolutePath}`;
  }

  const title = resolved.seo.title || resolved.title;
  const description = resolved.seo.metaDesc || resolved.excerpt;

  return {
    title: resolved.seo.title ? { absolute: title } : title,
    description,
    alternates: {
      canonical,
      languages,
    },
    ...(resolved.status !== 'publish' ? { robots: { index: false, follow: false } } : {}),
    openGraph: {
      title,
      description,
      url: canonical,
      type: 'website',
    },
  };
}

export default async function DynamicWpPage({ params }: Props) {
  const { locale, slug } = await params;
  const safeLocale = locale === 'en' ? 'en' : 'es';
  setRequestLocale(safeLocale);

  const relPath = sanitizeSlugSegments(slug);
  if (!relPath) {
    notFound();
  }

  const { isEnabled: isPreview } = await draftMode();
  const resolved = await resolveDynamicWpPage(safeLocale, slug, { preview: isPreview });

  if (resolved.kind === 'redirect') {
    permanentRedirect(resolved.to);
  }
  if (resolved.kind !== 'page') {
    notFound();
  }

  const availableLocales = resolved.translation
    ? `${safeLocale},${resolved.translation.locale}`
    : safeLocale;
  const visualSections = getWpPageSectionsHtml(resolved.contentHtml);

  return (
    <>
      <meta name="lf-available-locales" content={availableLocales} />
      {visualSections ? (
        <WpPageContent html={visualSections} />
      ) : (
        <>
          <PageHero
            eyebrowKey="nav.home"
            titleKey="notFound.h1"
            introKey="notFound.description"
            eyebrow={resolved.breadcrumbs.map((b) => b.title).join(' / ') || (safeLocale === 'en' ? 'Page' : 'Página')}
            title={resolved.title}
            intro={resolved.excerpt}
            bgText={resolved.slug.toUpperCase()}
          />
          <div className="gold-divider" />
          <section className="bg-blanco px-6 py-16 lg:px-14">
            <div className="mx-auto max-w-4xl">
              {resolved.breadcrumbs.length > 0 && (
                <nav
                  aria-label={safeLocale === 'en' ? 'Breadcrumb' : 'Ruta de navegación'}
                  className="mb-8 flex flex-wrap items-center gap-2 text-xs uppercase tracking-widest text-gris-med"
                >
                  <Link href={`/${safeLocale}`} className="transition hover:text-negro">
                    {safeLocale === 'en' ? 'Home' : 'Inicio'}
                  </Link>
                  {resolved.breadcrumbs.map((crumb) => (
                    <span key={crumb.href} className="flex items-center gap-2">
                      <span aria-hidden="true">/</span>
                      <Link href={`/${safeLocale}${crumb.href}`} className="transition hover:text-negro">
                        {crumb.title}
                      </Link>
                    </span>
                  ))}
                  <span aria-hidden="true">/</span>
                  <span className="text-negro">{resolved.title}</span>
                </nav>
              )}
              <div
                className="essay-body prose max-w-none text-negro"
                dangerouslySetInnerHTML={{ __html: resolved.contentHtml }}
              />
            </div>
          </section>
        </>
      )}
    </>
  );
}
