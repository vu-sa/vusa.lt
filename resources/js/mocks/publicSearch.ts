import type { ApiRoutes } from './emptyApi';
import { answerSearch, type SearchDocument, type SearchParams } from './searchAnswer';

export type PublicCollection =
  | 'calendar'
  | 'documents'
  | 'public_institutions'
  | 'public_meetings'
  | 'public_pages'
  | 'public_news';

/** `$page.props.typesenseConfig` as a visitor gets it, without search profiles, so any facet or sort is accepted. */
export const publicTypesenseConfig = {
  apiKey: 'storybook-api-key',
  nodes: [{ protocol: 'http', host: 'localhost', port: 8108 }],
  collections: {},
};

/**
 * Public search over a story's own documents: one collection (`GET …/documents/search`) and several at once
 * (`multi_search`). Pass `pending` or `failed` instead of documents for the loading and error states.
 */
export function publicSearchRoutes(
  collections: Partial<Record<PublicCollection, SearchDocument[]>> | 'pending' | 'failed',
): ApiRoutes {
  if (typeof collections === 'string') {
    return { '/documents/search': collections, multi_search: collections };
  }

  const answer = (params: SearchParams) =>
    answerSearch(collections[params.collection as PublicCollection] ?? [], params);

  return {
    '/documents/search': (_request: unknown, url: URL) =>
      answer({
        ...Object.fromEntries(url.searchParams),
        collection: /\/collections\/([^/]+)\//.exec(url.pathname)?.[1],
      }),
    multi_search: ({ searches = [] }: { searches?: SearchParams[] }) => ({
      results: searches.map(answer),
    }),
  };
}
