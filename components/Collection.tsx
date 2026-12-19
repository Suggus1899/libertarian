import { useLocale } from 'next-intl';
import { Link } from '@/i18n/routing';
import type { RelatedArticle } from '@/lib/wp-connection';

export function CollectionEmpty() {
  const en = useLocale() === 'en';
  return <p className="col-span-full py-10 text-center text-gris-med" role="status">
    {en ? 'No items are available yet.' : 'Todavía no hay elementos disponibles.'}
  </p>;
}

export function RelatedLinks({ articles }: { articles?: RelatedArticle[] }) {
  if (!articles?.length) return null;
  return <ul className="mt-3 space-y-2 text-sm underline">
    {articles.map(article => (
      <li key={article.databaseId}>
        <Link href={{ pathname: '/ensayos/[slug]', params: { slug: article.slug } }}>{article.title}</Link>
      </li>
    ))}
  </ul>;
}

export async function collectionPage<T>(
  searchParams: Promise<{ pagina?: string }>, load: (limit: number) => Promise<T[]>,
) {
  const requested = Number((await searchParams).pagina);
  const page = Number.isSafeInteger(requested) && requested > 0 ? requested : 1;
  const size = 12;
  const all = await load(page * size + 1);
  return {
    items: all.slice((page - 1) * size, page * size),
    navigation: <CollectionNavigation page={page} more={all.length > page * size} />,
  };
}

function CollectionNavigation({ page, more }: { page: number; more: boolean }) {
  const en = useLocale() === 'en';
  if (!more && page === 1) return null;
  return <nav aria-label={en ? 'Pagination' : 'Paginación'} className="flex justify-center gap-6 pb-10">
    {page > 1 && <a className="btn-o" href={'?pagina=' + (page - 1)}>{en ? 'Previous' : 'Anterior'}</a>}
    {more && <a className="btn-o" href={'?pagina=' + (page + 1)}>{en ? 'Next' : 'Siguiente'}</a>}
  </nav>;
}
