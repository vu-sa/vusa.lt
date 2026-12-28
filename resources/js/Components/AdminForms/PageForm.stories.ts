import preview from '#storybook/preview';
import { linkRoutes, unsavedDraft } from '@/mocks/apiFixtures';
import { content, longContent, tags, tenants, timestamps } from '@/mocks/formFixtures';
import { pageForm, submitForm } from '@/mocks/formStory';
import { phoneStory } from '@/mocks/phoneStory';

import PageForm from './PageForm.vue';

const page = {
  id: 1,
  title: 'Socialinės stipendijos',
  permalink: 'socialines-stipendijos',
  content,
  lang: 'lt',
  other_lang_id: null as number | null,
  content_version: 'story',
  tenant_id: 1,
  tenant: tenants[0],
  is_active: true,
  show_table_of_contents: true,
  show_title: true,
  show_breadcrumbs: true,
  highlights: [],
  meta_description: 'Kam skiriamos socialinės stipendijos ir kaip pateikti prašymą.',
  featured_image: '',
  descendant_ids: [],
  ...timestamps,
};

/** Public page: content on the left, structure and publishing in the aside. */
const meta = preview.meta({
  ...pageForm({ apiRoutes: linkRoutes }),
  title: 'Admin/Content/Page form',
  component: PageForm,
  globals: { surface: 'admin' },
  args: {
    page: page as never,
    availableTags: tags as never,
    submitUrl: '/mano/pages/1',
    submitMethod: 'patch',
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    page: {
      title: '',
      permalink: '',
      content: { parts: [] },
      lang: 'lt',
      tenant_id: null,
      is_active: true,
      highlights: [],
    } as never,
    assignableTenants: tenants as never,
    rememberKey: 'CreatePage',
    submitUrl: '/mano/pages',
    submitMethod: 'post',
    enableDelete: false,
  },
});

export const Edit = meta.story();

/** Only the author's colleagues see it. */
export const Draft = meta.story({
  tags: ['variant'],
  args: { page: { ...page, is_active: false } as never },
});

export const WithParent = meta.story({
  tags: ['variant'],
  args: { page: { ...page, parent_id: 1, parent: { id: 1, title: 'Stipendijos' } } as never },
});

export const WithTranslation = meta.story({
  args: { page: { ...page, other_lang_id: 11 } as never },
});

export const LongContent = meta.story({
  args: { page: { ...page, show_table_of_contents: false, content: longContent } as never },
});

/** The contents list squeezes blocks meant to be wide, so the form says so. */
export const ContentsListWarning = meta.story({
  args: { page: { ...page, content: longContent } as never },
});

/** The form opens with what the author left unsaved last time. */
export const UnsavedChangesRestored = meta.story({
  parameters: {
    apiRoutes: unsavedDraft(page, {
      title: 'Socialinės stipendijos studentams',
      show_table_of_contents: false,
    }),
  },
});

/** A colleague saved the page since, so continuing could overwrite their work. */
export const ChooseVersion = meta.story({
  parameters: {
    apiRoutes: unsavedDraft(page, {
      title: 'Socialinės stipendijos studentams',
      content_version: 'older',
    }),
  },
});

export const SaveRejected = meta.story({
  parameters: {
    apiRoutes: {
      'contentEditor.pages.update': {
        httpStatus: 422,
        message: 'Patikrink pažymėtus laukus.',
        errors: { title: ['Pavadinimas privalomas.'], permalink: ['Tokia nuoroda jau yra.'] },
      },
    },
  },
  play: submitForm,
});

export const Phone = meta.story({ ...phoneStory });
