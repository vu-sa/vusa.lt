import { Extension } from '@tiptap/core';

import type { LinkTargetProvider } from '@/Components/TipTap/linkTargets';

/** Text the editor stories share, so differences between editors come from the editors. */
export const shortHtml = '<p>Trumpa santrauka su <strong>paryškintu</strong> žodžiu.</p>';

export const richHtml = `
  <h2>Kaip dalyvauti</h2>
  <p>Registracija vyksta iki rugsėjo 14 d. Daugiau informacijos – <a href="https://www.vusa.lt">vusa.lt</a>.</p>
  <ul><li>Atsinešk studento pažymėjimą</li><li>Atvyk 15 minučių anksčiau</li></ul>
  <blockquote><p>Susitikimas skirtas visiems studentams.</p></blockquote>
`;

export const richDoc = {
  type: 'doc',
  content: [
    { type: 'heading', attrs: { level: 2 }, content: [{ type: 'text', text: 'Kaip dalyvauti' }] },
    { type: 'paragraph', content: [{ type: 'text', text: 'Registracija vyksta iki rugsėjo 14 d.' }] },
  ],
};

const articles = [
  { id: 'article-1', title: 'Fakulteto taryba', href: '/mano/wiki/article-1' },
  { id: 'article-2', title: 'Studijų programos komitetas', href: '/mano/wiki/article-2' },
];

/** What the wiki feature adds to an editor for its link dialog, with fixed articles. */
export const wikiTargets = () => Extension.create({
  name: 'wikiLink',
  addStorage() {
    const targets: LinkTargetProvider = {
      load: () => Promise.resolve(articles),
      search: query => articles.filter(article => article.title.toLowerCase().includes(query.toLowerCase())),
    };
    return { targets };
  },
});
