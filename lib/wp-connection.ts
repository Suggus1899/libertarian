import { toWpLanguageEnum, wpQuery, WpClientError, type WpLocale } from './wordpress';

export type RelatedArticle = { databaseId: number; slug: string; title: string };
export interface PublicNode {
  databaseId: number;
  status: string;
  lfVisible: boolean;
  language?: { slug?: string | null } | null;
  lfRelated?: RelatedArticle[];
}

type Connection<T> = {
  edges: { cursor: string; node: T }[];
  pageInfo: { hasNextPage: boolean; endCursor: string | null };
};

export async function* publicEdges<T extends PublicNode>(
  query: string,
  field: string,
  locale: WpLocale,
  tags: string[],
  after: string | null = null,
  options: { preview?: boolean } = {},
) {
  const cursors = new Set<string>();
  const ids = new Set<number>();
  const isPreview = options.preview === true;
  while (true) {
    if (after) cursors.add(after);
    const data = await wpQuery<Record<string, Connection<T>>>(
      query,
      { language: toWpLanguageEnum(locale), after },
      isPreview ? { preview: true } : { tags },
    );
    const connection = data[field];
    if (!connection?.pageInfo || !Array.isArray(connection.edges)) {
      throw new WpClientError('invalid_data', 'Invalid WordPress connection');
    }
    for (const edge of connection.edges) {
      const node = edge?.node;
      if (!node || node.language?.slug !== locale || ids.has(node.databaseId)) continue;
      if (!isPreview && (!node.lfVisible || node.status !== 'publish')) continue;
      ids.add(node.databaseId);
      yield edge;
    }
    if (!connection.pageInfo.hasNextPage) return;
    after = connection.pageInfo.endCursor;
    if (!after || cursors.has(after)) throw new WpClientError('invalid_data', 'WordPress cursor did not advance');
  }
}
