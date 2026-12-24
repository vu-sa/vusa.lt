import type { RawFacet } from '@/Search/core/facets';

export type SearchDocument = Record<string, unknown>;

/** The Typesense parameters the story search understands; the rest are ignored. */
export interface SearchParams {
  collection?: string;
  q?: string;
  query_by?: string;
  filter_by?: string;
  facet_by?: string;
  facet_query?: string;
  per_page?: number | string;
  page?: number | string;
}

const valuesOf = (value: unknown): string[] => (Array.isArray(value) ? value : [value])
  .filter(item => item !== null && item !== undefined && item !== '')
  .map(String);

/** `[a,b]`, `` [`a, b`] `` or a bare value; back-quotes protect commas. */
const listItems = (list: string): string[] => [...list.replace(/^\[|\]$/g, '').matchAll(/`([^`]*)`|([^,]+)/g)]
  .map(([, quoted, bare]) => (quoted ?? bare ?? '').trim())
  .filter(Boolean);

function matchesClause(document: SearchDocument, clause: string): boolean {
  const [, field = '', operator = '', operand = ''] = /^\(*(\w+):(!=|>=|<=|=|>|<|)(.*?)\)*$/.exec(clause.trim()) ?? [];
  if (!field || document[field] === undefined) return true;

  if (['>=', '<=', '>', '<'].includes(operator)) {
    const left = Number(document[field]);
    const right = Number(operand);

    return { '>=': left >= right, '<=': left <= right, '>': left > right, '<': left < right }[operator]!;
  }

  const wanted = listItems(operand.trim());
  const found = valuesOf(document[field]).some(value => wanted.includes(value));

  return operator === '!=' ? !found : found;
}

/** `a && (b || c)`; a field the document does not carry never hides it. */
export const matchesFilter = (document: SearchDocument, filterBy = ''): boolean => filterBy.split('&&')
  .filter(clause => clause.trim())
  .every(clause => clause.split('||').some(option => matchesClause(document, option)));

/** How many documents carry each value of the asked fields, most common first. */
export function facetCounts(documents: SearchDocument[], facetBy = '', facetQuery = ''): RawFacet[] {
  const [, typed = ''] = /^[^:]+:(.*)$/.exec(facetQuery) ?? [];

  return facetBy.split(',').map(field => field.trim()).filter(Boolean).map((field) => {
    const counts = new Map<string, number>();
    documents.flatMap(document => valuesOf(document[field])).forEach(value => counts.set(value, (counts.get(value) ?? 0) + 1));

    return {
      field_name: field,
      counts: [...counts]
        .map(([value, count]) => ({ value, count }))
        .filter(({ value }) => value.toLocaleLowerCase('lt').includes(typed.toLocaleLowerCase('lt')))
        .sort((a, b) => b.count - a.count),
    };
  });
}

const markMatch = (text: string, needle: string): string | undefined => {
  const start = text.toLocaleLowerCase('lt').indexOf(needle);

  return start === -1 ? undefined : `${text.slice(0, start)}<mark>${text.slice(start, start + needle.length)}</mark>${text.slice(start + needle.length)}`;
};

/** One Typesense answer over `documents`: text match in `query_by`, filters, facets, highlights and pages. */
export function answerSearch(documents: SearchDocument[], params: SearchParams) {
  const needle = (params.q ?? '*').replaceAll('"', '').trim().toLocaleLowerCase('lt');
  const fields = (params.query_by ?? 'title').split(',').map(field => field.trim());
  const perPage = Number(params.per_page ?? 10);
  const page = Math.max(1, Number(params.page ?? 1));

  const matches = documents
    .filter(document => matchesFilter(document, params.filter_by))
    .map(document => ({
      document,
      highlights: needle === '' || needle === '*'
        ? []
        : fields.flatMap((field) => {
            const snippet = valuesOf(document[field]).map(text => markMatch(text, needle)).find(Boolean);

            return snippet ? [{ field, snippet }] : [];
          }),
    }))
    .filter(({ highlights }) => needle === '' || needle === '*' || highlights.length > 0);

  return {
    hits: matches.slice((page - 1) * perPage, page * perPage),
    found: matches.length,
    page,
    request_params: { per_page: perPage },
    facet_counts: facetCounts(matches.map(({ document }) => document), params.facet_by, params.facet_query),
  };
}
