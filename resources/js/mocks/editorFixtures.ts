import { Extension, generateJSON, type JSONContent } from '@tiptap/core';
import * as Y from 'yjs';

import { createFullExtensions } from '@/Components/TipTap/extensions/presets';
import type { LinkTargetProvider } from '@/Components/TipTap/linkTargets';

/*
 * Every mark and block an editor's schema supports, one text per kind of editor, so a story shows
 * how all of them look and not only a paragraph.
 */

/** The `marks` schema with links off. */
export const marksHtml =
  '<p>Tekstas <strong>paryškintas</strong>, <em>pasviras</em>, <u>pabrauktas</u> ir <strong><em>abu kartu</em></strong>.</p>';

/** The `marks` schema with an ordinary link. */
export const marksLinkHtml =
  '<p>Tekstas <strong>paryškintas</strong>, <em>pasviras</em>, <u>pabrauktas</u> ir <a href="https://www.vusa.lt">su nuoroda</a>.</p>';

/** The article summary, whose links lead only to other articles. */
export const marksWikiHtml =
  '<p>Tekstas <strong>paryškintas</strong>, <em>pasviras</em>, <u>pabrauktas</u> ir <a href="/mano/wiki/article-1" data-knowledge-id="article-1">Fakulteto taryba</a>.</p>';

/** The `minimal` schema of the person quote. */
export const quoteHtml = `
  <p>Atstovauti – tai <strong>klausti</strong>, <em>klausytis</em> ir <u>grįžti</u> su atsakymu, o ne <s>tylėti</s>. Daugiau <a href="https://www.vusa.lt">vusa.lt</a>.</p>
  <ul><li>Klausk</li><li>Klausykis</li></ul>
  <ol><li>Surink nuomones</li><li>Pasidalyk sprendimu</li></ol>
`;

/** Each mark and block on its own; the long texts below are put together from these. */
export const elements = {
  marks:
    '<p>Tekstas <strong>paryškintas</strong>, <em>pasviras</em>, <u>pabrauktas</u>, <s>perbrauktas</s>, <code>kodas</code>, H<sub>2</sub>O, 10 m<sup>2</sup> ir <a href="https://www.vusa.lt">nuoroda</a>.</p>',
  headings:
    '<h2>Kaip dalyvauti</h2><p>Tekstas po antrašte.</p><h3>Prieš atvykstant</h3><p>Tekstas po antrašte.</p><h4>Svarbu</h4><p>Tekstas po antrašte.</p>',
  headingStyles: `
    <h2 class="rc-h-sm">Maža</h2><h2 class="rc-h-md">Vidutinė</h2><h2 class="rc-h-lg">Didelė</h2>
    <h3 class="rc-h-accent-red">Raudona</h3><h3 class="rc-h-accent-yellow">Geltona</h3><h3 class="rc-h-accent-zinc">Pilka</h3>
  `,
  lists: `
    <ul><li>Atsinešk studento pažymėjimą<ul><li>arba LSP programėlę</li></ul></li><li>Atvyk 15 minučių anksčiau</li></ul>
    <ol><li>Užsiregistruok<ol><li>el. paštu</li></ol></li><li>Lauk patvirtinimo</li></ol>
  `,
  quote:
    '<blockquote><p>Susitikimas skirtas visiems studentams.</p><p>Net ir tiems, kurie dar tik svarsto.</p></blockquote>',
  tags: `
    <p>${['yellow', 'red', 'green', 'zinc'].map((color) => `<span class="rc-tag rc-tag-filled rc-tag-${color}">Su fonu</span>`).join(' ')}</p>
    <p>${['yellow', 'red', 'green', 'zinc'].map((color) => `<span class="rc-tag rc-tag-plain rc-tag-${color}">Be fono</span>`).join(' ')}</p>
  `,
  alignment:
    '<p>Kairėje sulygiuotas tekstas</p><p class="rc-align-center">Centre sulygiuotas tekstas</p><p class="rc-align-end">Dešinėje sulygiuotas tekstas</p>',
  links:
    '<p>Daugiau rasi <a href="https://www.vusa.lt">vusa.lt</a>.</p><p><a class="rc-button" href="https://www.vusa.lt">Registruotis</a></p>',
  table:
    '<table><tbody><tr><th>Diena</th><th>Laikas</th></tr><tr><td>Pirmadienis</td><td>10–12 val.</td></tr><tr><td>Trečiadienis</td><td>14–16 val.</td></tr></tbody></table>',
  image:
    '<img src="/images/placeholders/foto1.jpg" alt="Studentai renginyje" width="320" data-align="center">',
  rule: '<p>Tekstas virš linijos.</p><hr><p>Tekstas po linija.</p>',
  youtube:
    '<div data-youtube-video><iframe src="https://www.youtube-nocookie.com/embed/M7lc1UVf-VE"></iframe></div>',
};

/** Everything a record description's toolbar offers. */
export const descriptionHtml =
  elements.marks + elements.headings + elements.lists + elements.quote + elements.image;

/** Everything a page block can hold. */
export const pageHtml = [
  elements.headings,
  elements.marks,
  elements.tags,
  elements.lists,
  elements.quote,
  elements.alignment,
  elements.rule,
  elements.headingStyles,
  elements.table,
  elements.image,
  elements.links,
  elements.youtube,
].join('');

/** The same page text as stored in a content block. */
export const pageDoc = generateJSON(pageHtml, createFullExtensions()) as Record<string, unknown>;

/** The comment schema: marks, a link, lists and a mention. */
export const commentHtml = `
  <p><span data-type="mention" data-id="1" data-label="Ieva Petrauskaitė">@Ieva Petrauskaitė</span>, siūlau <strong>atidėti</strong>, <em>aptarti</em>, <u>patikslinti</u>, o ne <s>atmesti</s>. Žr. <a href="https://www.vusa.lt">vusa.lt</a>.</p>
  <ul><li>Surinkti nuomones</li><li>Grįžti kitą savaitę</li></ul>
  <ol><li>Pirma – apklausa</li><li>Tada – sprendimas</li></ol>
`;

const run = (value: string, mark?: string, attrs: Record<string, unknown> = {}): JSONContent => ({
  type: 'text',
  text: value,
  ...(mark && { marks: [{ type: mark, attrs }] }),
});
const paragraph = (...content: JSONContent[]): JSONContent => ({ type: 'paragraph', content });
const item = (
  value: string,
  type = 'listItem',
  attrs: Record<string, unknown> = {},
): JSONContent => ({ type, attrs, content: [paragraph(run(value))] });

/** The meeting notes schema. */
const notes: JSONContent[] = [
  { type: 'heading', attrs: { level: 2 }, content: [run('Stipendijų tvarka')] },
  paragraph(
    { type: 'mention', attrs: { id: '1', label: 'Ieva Petrauskaitė' } },
    run(' siūlo '),
    run('pritarti', 'bold'),
    run(', '),
    run('jei', 'italic'),
    run(' tekstas bus '),
    run('trumpinamas', 'strike'),
    run(' papildytas. '),
    run('Projektas', 'link', { href: 'https://www.vusa.lt' }),
  ),
  {
    type: 'bulletList',
    content: [item('Komisijoje trūksta studentų'), item('Terminas – spalio 1 d.')],
  },
  {
    type: 'orderedList',
    attrs: { start: 1 },
    content: [item('Surinkti pastabas'), item('Pateikti senatui')],
  },
  {
    type: 'taskList',
    content: [
      item('Parašyti dekanatui', 'taskItem', { checked: true }),
      item('Informuoti studentus', 'taskItem', { checked: false }),
    ],
  },
];

function toYjs(node: JSONContent): Y.XmlElement {
  const element = new Y.XmlElement(node.type);
  // Yjs types attributes as strings, but y-prosemirror stores numbers and booleans as they are.
  Object.entries(node.attrs ?? {}).forEach(([key, value]) =>
    element.setAttribute(key, value as string),
  );

  const children: (Y.XmlElement | Y.XmlText)[] = [];
  let runs: { insert?: string; attributes: Record<string, unknown> }[] = [];
  const flush = () => {
    if (!runs.length) return;
    const text = new Y.XmlText();
    text.applyDelta(runs);
    children.push(text);
    runs = [];
  };
  for (const child of node.content ?? []) {
    if (child.type === 'text') {
      runs.push({
        insert: child.text,
        attributes: Object.fromEntries(
          (child.marks ?? []).map((mark) => [mark.type, mark.attrs ?? {}]),
        ),
      });
      continue;
    }
    flush();
    children.push(toYjs(child));
  }
  flush();
  element.insert(0, children);

  return element;
}

/** Blocks only the meeting notes have. */
export const noteElements = {
  taskList: notes.filter((node) => node.type === 'taskList'),
  mention: [
    paragraph(
      { type: 'mention', attrs: { id: '1', label: 'Ieva Petrauskaitė' } },
      run(' parengs pasiūlymą.'),
    ),
  ],
};

export function notesDoc(content: boolean | JSONContent[]): Y.Doc {
  const doc = new Y.Doc();
  const nodes = content === true ? notes : content || [];
  if (nodes.length) doc.getXmlFragment('default').insert(0, nodes.map(toYjs));
  return doc;
}

const articles = [
  { id: 'article-1', title: 'Fakulteto taryba', href: '/mano/wiki/article-1' },
  { id: 'article-2', title: 'Studijų programos komitetas', href: '/mano/wiki/article-2' },
];

/** What the wiki feature adds to an editor for its link dialog, with fixed articles. */
export const wikiTargets = () =>
  Extension.create({
    name: 'wikiLink',
    addStorage() {
      const targets: LinkTargetProvider = {
        load: () => Promise.resolve(articles),
        search: (query) =>
          articles.filter((article) => article.title.toLowerCase().includes(query.toLowerCase())),
      };
      return { targets };
    },
  });
