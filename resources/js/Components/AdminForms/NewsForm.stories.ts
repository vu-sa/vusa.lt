import preview from '#storybook/preview';
import { content, formImage, tags, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';
import { phoneStory } from '@/mocks/phoneStory';

import NewsForm from './NewsForm.vue';

/** News article: text and content on the left, publishing, image and SEO in the aside. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/Content/News',
  component: NewsForm,
  globals: { surface: 'admin' },
  args: {
    news: {
      id: 1,
      title: 'Prasideda socialinių stipendijų prašymų teikimas',
      permalink: 'socialiniu-stipendiju-prasymai',
      short: 'Prašymus galima teikti iki rugsėjo 30 d.',
      lang: 'lt',
      content: { parts: content.parts.map(part => ({ ...part, key: 'part-' + part.id })) },
      image_media: formImage,
      draft: false,
      publish_time: '2026-09-01T10:00:00Z',
      show_breadcrumbs: true,
      highlights: ['Prašymai iki rugsėjo 30 d.', 'Atsakymas per 10 darbo dienų'],
      tags: [tags[0]!.id],
      tenant_id: 1,
      tenant: { id: 1, alias: 'vusa', shortname: 'VU SA' },
      ...timestamps,
    } as never,
    availableTags: tags.map(tag => ({ ...tag, name: text(tag.name) })) as never,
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

export const Phone = meta.story({ ...phoneStory });
