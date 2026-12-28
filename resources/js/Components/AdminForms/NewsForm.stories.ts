import preview from '#storybook/preview';
import { linkRoutes, unsavedDraft } from '@/mocks/apiFixtures';
import {
  content,
  formImage,
  longContent,
  tags,
  tenants,
  text,
  timestamps,
} from '@/mocks/formFixtures';
import { pageForm, submitForm } from '@/mocks/formStory';
import { phoneStory } from '@/mocks/phoneStory';

import NewsForm from './NewsForm.vue';

const news = {
  id: 1,
  title: 'Prasideda socialinių stipendijų prašymų teikimas',
  permalink: 'socialiniu-stipendiju-prasymai',
  short: 'Prašymus galima teikti iki rugsėjo 30 d.',
  lang: 'lt',
  content: { parts: content.parts.map((part) => ({ ...part, key: `part-${part.id}` })) },
  image_media: formImage,
  draft: false,
  publish_time: '2026-09-01T10:00:00Z',
  show_breadcrumbs: true,
  highlights: ['Prašymai iki rugsėjo 30 d.', 'Atsakymas per 10 darbo dienų'],
  tags: [tags[0]!.id],
  other_lang_id: null as number | null,
  content_version: 'story',
  tenant_id: 1,
  tenant: { id: 1, alias: 'vusa', shortname: 'VU SA' },
  ...timestamps,
};

/** News article: text and content on the left, publishing, image and SEO in the aside. */
const meta = preview.meta({
  ...pageForm({ apiRoutes: linkRoutes }),
  title: 'Admin/Content/News form',
  component: NewsForm,
  globals: { surface: 'admin' },
  args: {
    news: news as never,
    availableTags: tags.map((tag) => ({ ...tag, name: text(tag.name) })) as never,
    submitUrl: '/mano/news/1',
    submitMethod: 'patch',
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    news: undefined,
    assignableTenants: tenants.map(({ id, shortname, type }) => ({ id, shortname, type })) as never,
    rememberKey: 'CreateNews',
    submitUrl: '/mano/news',
    submitMethod: 'post',
    enableDelete: false,
  },
});

export const Edit = meta.story();

/** Only the author's colleagues see it. */
export const Draft = meta.story({
  tags: ['variant'],
  args: { news: { ...news, draft: true } as never },
});

export const Scheduled = meta.story({
  tags: ['variant'],
  args: { news: { ...news, publish_time: '2030-09-01T07:00:00Z' } as never },
});

export const WithTranslation = meta.story({
  args: { news: { ...news, other_lang_id: 11 } as never },
});

export const LongContent = meta.story({
  args: { news: { ...news, content: longContent } as never },
});

/** The form opens with what the author left unsaved last time. */
export const UnsavedChangesRestored = meta.story({
  parameters: {
    apiRoutes: unsavedDraft(news, {
      title: 'Socialinių stipendijų prašymai – iki rugsėjo 30 d.',
      highlights: ['Prašymai iki rugsėjo 30 d.'],
    }),
  },
});

/** A colleague saved the article since, so continuing could overwrite their work. */
export const ChooseVersion = meta.story({
  parameters: {
    apiRoutes: unsavedDraft(news, {
      title: 'Socialinių stipendijų prašymai – iki rugsėjo 30 d.',
      content_version: 'older',
    }),
  },
});

export const SaveRejected = meta.story({
  parameters: {
    apiRoutes: {
      'contentEditor.news.update': {
        httpStatus: 422,
        message: 'Patikrink pažymėtus laukus.',
        errors: { title: ['Pavadinimas privalomas.'], publish_time: ['Nurodyk paskelbimo laiką.'] },
      },
    },
  },
  play: submitForm,
});

export const Phone = meta.story({ ...phoneStory });
