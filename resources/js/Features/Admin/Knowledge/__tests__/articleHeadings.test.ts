import { describe, expect, it } from 'vite-plus/test';

import { articleHeadings, assignHeadingIds } from '../articleHeadings';

const html = '<h2>Sudėtis</h2><p>x</p><h3>Nariai</h3><h2> </h2><h2 id="own">Darbas</h2><h4>Ne</h4>';

describe('articleHeadings', () => {
  it('lists h2 and h3 with text, keeping their own ids', () => {
    expect(articleHeadings(html)).toEqual([
      { id: 'skyrius-1', title: 'Sudėtis', level: 2 },
      { id: 'skyrius-2', title: 'Nariai', level: 3 },
      { id: 'own', title: 'Darbas', level: 2 },
    ]);
  });

  it('gives the rendered headings the same ids', () => {
    const root = document.createElement('div');
    root.innerHTML = html;
    assignHeadingIds(root);
    expect([...root.querySelectorAll('h2[id], h3[id]')].map((element) => element.id)).toEqual(
      articleHeadings(html).map((heading) => heading.id),
    );
  });
});
