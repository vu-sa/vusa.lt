export interface ArticleHeading {
  id: string;
  title: string;
  level: 2 | 3;
}

/** The headings a contents list names. Ids are numbered by position, so the list and the rendered text agree. */
function headingElements(root: ParentNode): { element: HTMLElement; id: string }[] {
  return [...root.querySelectorAll<HTMLElement>('h2, h3')]
    .filter((element) => element.textContent?.trim())
    .map((element, index) => ({ element, id: element.id || `skyrius-${index + 1}` }));
}

export function assignHeadingIds(root: ParentNode): void {
  for (const { element, id } of headingElements(root)) {
    element.id = id;
  }
}

export function articleHeadings(html: string): ArticleHeading[] {
  return headingElements(new DOMParser().parseFromString(html, 'text/html')).map(
    ({ element, id }) => ({
      id,
      title: element.textContent!.trim(),
      level: element.tagName === 'H2' ? 2 : 3,
    }),
  );
}
