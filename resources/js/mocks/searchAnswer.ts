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

const valuesOf = (value: unknown): string[] =>
  (Array.isArray(value) ? value : [value])
    .filter((item) => item !== null && item !== undefined && item !== '')
    .map(String);

/** `[a,b]`, `` [`a, b`] `` or a bare value; quotes protect commas, as `quoteFilterValue()` writes them. */
const listItems = (list: string): string[] =>
  [...list.replace(/^\[|\]$/g, '').matchAll(/`((?:\\.|[^`\\])*)`|"([^"]*)"|([^,]+)/g)]
    .map(([, escaped, quoted, bare]) =>
      (escaped?.replace(/\\(.)/g, '$1') ?? quoted ?? bare ?? '').trim(),
    )
    .filter(Boolean);

function matchesClause(document: SearchDocument, clause: string): boolean {
  const [, field = '', operator = '', operand = ''] =
    /^(\w+):(!=|>=|<=|=|>|<|)(.*)$/.exec(clause.trim()) ?? [];
  if (!field) return true;
  // Typesense hides a document without the field; fixtures may leave out anything but the flag asked for.
  if (document[field] === undefined) return operand.trim() !== 'true' || operator === '!=';

  if (['>=', '<=', '>', '<'].includes(operator)) {
    const left = Number(document[field]);
    const right = Number(operand);

    return { '>=': left >= right, '<=': left <= right, '>': left > right, '<': left < right }[
      operator
    ]!;
  }

  const wanted = listItems(operand.trim());
  const found = valuesOf(document[field]).some((value) =>
    wanted.some((item) => {
      const [, from, to] = /^(-?[\d.]+?)\.\.(-?[\d.]+)$/.exec(item) ?? [];

      return from === undefined
        ? item === value
        : Number(value) >= Number(from) && Number(value) <= Number(to);
    }),
  );

  return operator === '!=' ? !found : found;
}

/** Splits on `separator` outside quotes, brackets and parentheses. */
function splitOutside(filter: string, separator: '&&' | '||'): string[] {
  const parts = [''];
  let depth = 0;
  let quote = '';

  for (let index = 0; index < filter.length; index++) {
    const character = filter[index]!;
    if (quote && character === '\\') {
      parts[parts.length - 1] += character + (filter[++index] ?? '');
      continue;
    }
    if (quote ? character === quote : '`"'.includes(character)) quote = quote ? '' : character;
    else if (!quote && '(['.includes(character)) depth++;
    else if (!quote && ')]'.includes(character)) depth--;

    if (!quote && depth === 0 && filter.startsWith(separator, index)) {
      parts.push('');
      index++;
    } else {
      parts[parts.length - 1] += character;
    }
  }

  return parts.map((part) => part.trim()).filter(Boolean);
}

/** `a && (b || c)`; a field the document does not carry hides it only when the filter asks for a `true` flag. */
export function matchesFilter(document: SearchDocument, filterBy = ''): boolean {
  const options = splitOutside(filterBy, '||');
  if (options.length > 1) return options.some((option) => matchesFilter(document, option));

  const clauses = splitOutside(filterBy, '&&');
  if (clauses.length > 1) return clauses.every((clause) => matchesFilter(document, clause));

  const [clause = ''] = clauses;

  return clause.startsWith('(')
    ? matchesFilter(document, clause.slice(1, -1))
    : matchesClause(document, clause);
}

/** How many documents carry each value of the asked fields, most common first. */
export function facetCounts(
  documents: SearchDocument[],
  facetBy = '',
  facetQuery = '',
): RawFacet[] {
  const [, typed = ''] = /^[^:]+:(.*)$/.exec(facetQuery) ?? [];

  return facetBy
    .split(',')
    .map((field) => field.trim())
    .filter(Boolean)
    .map((field) => {
      const counts = new Map<string, number>();
      documents
        .flatMap((document) => valuesOf(document[field]))
        .forEach((value) => counts.set(value, (counts.get(value) ?? 0) + 1));

      return {
        field_name: field,
        counts: [...counts]
          .map(([value, count]) => ({ value, count }))
          .filter(({ value }) =>
            value.toLocaleLowerCase('lt').includes(typed.toLocaleLowerCase('lt')),
          )
          .sort((a, b) => b.count - a.count),
      };
    });
}

const markMatch = (text: string, needle: string): string | undefined => {
  const start = text.toLocaleLowerCase('lt').indexOf(needle);

  return start === -1
    ? undefined
    : `${text.slice(0, start)}<mark>${text.slice(start, start + needle.length)}</mark>${text.slice(start + needle.length)}`;
};

/** One Typesense answer over `documents`: text match in `query_by`, filters, facets, highlights and pages. */
export function answerSearch(documents: SearchDocument[], params: SearchParams) {
  const needle = (params.q ?? '*').replaceAll('"', '').trim().toLocaleLowerCase('lt');
  const fields = (params.query_by ?? 'title').split(',').map((field) => field.trim());
  const perPage = Number(params.per_page ?? 10);
  const page = Math.max(1, Number(params.page ?? 1));

  const matches = documents
    .filter((document) => matchesFilter(document, params.filter_by))
    .map((document) => ({
      document,
      highlights:
        needle === '' || needle === '*'
          ? []
          : fields.flatMap((field) => {
              const snippet = valuesOf(document[field])
                .map((text) => markMatch(text, needle))
                .find(Boolean);

              return snippet ? [{ field, snippet }] : [];
            }),
    }))
    .filter(({ highlights }) => needle === '' || needle === '*' || highlights.length > 0);

  return {
    hits: matches.slice((page - 1) * perPage, page * perPage),
    found: matches.length,
    page,
    request_params: { per_page: perPage },
    facet_counts: facetCounts(
      matches.map(({ document }) => document),
      params.facet_by,
      params.facet_query,
    ),
  };
}
