import { useForm } from '@inertiajs/vue3';
import type * as Inertia from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, reactive, ref } from 'vue';

import TagSheetForm from '../TagSheetForm.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const usageData = ref<unknown>(null);
const executeUsage = vi.fn();
vi.mock('@/Composables/useApi', () => ({
  useApi: vi.fn(() => ({ data: computed(() => usageData.value), execute: executeUsage })),
}));

const usageGroup = (total: number, titles: string[]) => ({
  total,
  items: titles.map((title, index) => ({
    id: index + 1,
    title,
    tenant: 'VU SA',
    lang: 'lt',
    date: '2026-11-02 10:00:00',
    edit_url: index === 0 ? '/mano/news/1/edit' : null,
  })),
});

const mountForm = (tag: InstanceType<typeof TagSheetForm>['$props']['tag'] = null) =>
  mount(TagSheetForm, {
    props: { open: true, tag },
    global: {
      stubs: {
        SheetForm: {
          props: ['open', 'title', 'dirty', 'locale', 'availableLocales', 'missingLocaleCounts'],
          emits: ['submit', 'cancel', 'update:open', 'update:locale'],
          template: `<section v-if="open" :data-dirty="String(Boolean(dirty))" :data-missing="JSON.stringify(missingLocaleCounts)"><h1>{{ title }}</h1>
          <button v-for="loc in availableLocales" :key="loc" type="button" :data-testid="'form-locale-' + loc" @click="$emit('update:locale', loc)">{{ loc }}</button>
          <slot /><button type="button" data-testid="save" @click="$emit('submit')">save</button></section>`,
        },
        TiptapEditor: {
          props: ['modelValue'],
          emits: ['update:modelValue'],
          template:
            '<textarea data-testid="description" :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
        },
      },
    },
  });

describe('TagSheetForm', () => {
  beforeEach(async () => {
    vi.clearAllMocks();
    usageData.value = null;
    const inertia = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
    vi.mocked(useForm).mockImplementation(inertia.useForm);
  });

  it('opens a new tag with an editable description', async () => {
    const wrapper = mountForm();
    const form = vi.mocked(useForm).mock.results[0].value;
    const post = vi.spyOn(form, 'post').mockImplementation(() => {});

    expect(wrapper.text()).toContain('entity_actions.new:tag');
    expect(wrapper.get('section').attributes('data-dirty')).toBe('false');
    await wrapper.get('[data-testid="description"]').setValue('Naujas aprašymas');
    expect(wrapper.get('section').attributes('data-dirty')).toBe('true');
    await wrapper.get('[data-testid="save"]').trigger('click');

    expect(form.description).toEqual({ lt: 'Naujas aprašymas', en: '' });
    expect(post).toHaveBeenCalledWith(
      route('tags.store'),
      expect.objectContaining({ preserveScroll: true }),
    );
    wrapper.unmount();
  });

  it('saves the topic checkbox with the form', async () => {
    const wrapper = mountForm();
    const form = vi.mocked(useForm).mock.results[0].value;
    const post = vi.spyOn(form, 'post').mockImplementation(() => {});

    expect(wrapper.get('label[for="tag-is-topic"]').exists()).toBe(true);
    await wrapper.get('#tag-is-topic').trigger('click');
    expect(form.is_topic).toBe(true);
    await wrapper.get('[data-testid="save"]').trigger('click');
    expect(post).toHaveBeenCalled();
    wrapper.unmount();
  });

  it.each([null, { lt: '<p>Tema</p>', en: '<p>Topic</p>' }])(
    'opens and edits a reactive tag with description %j',
    async (description) => {
      const tag = reactive({
        id: 71,
        name: { lt: 'Stipendijos', en: 'Scholarships' },
        description,
        alias: 'stipendijos',
        is_topic: true,
      });
      const wrapper = mountForm(tag);
      const form = vi.mocked(useForm).mock.results[0].value;
      const patch = vi.spyOn(form, 'patch').mockImplementation(() => {});

      expect(wrapper.text()).toContain('entity_actions.edit:tag');
      expect(wrapper.get<HTMLInputElement>('#tag-alias').element.value).toBe('stipendijos');
      expect(wrapper.get<HTMLTextAreaElement>('[data-testid="description"]').element.value).toBe(
        description?.lt ?? '',
      );
      await wrapper.get('[data-testid="description"]').setValue('Pakeistas aprašymas');
      await wrapper.get('[data-testid="save"]').trigger('click');

      expect(form.description).toEqual({ lt: 'Pakeistas aprašymas', en: description?.en ?? '' });
      expect(tag.description).toEqual(description);
      expect(patch).toHaveBeenCalledWith(route('tags.update', tag.id), expect.any(Object));

      await wrapper.setProps({ tag: null });
      expect(wrapper.get<HTMLTextAreaElement>('[data-testid="description"]').element.value).toBe(
        '',
      );
      expect(form.name).toEqual({ lt: '', en: '' });
      wrapper.unmount();
    },
  );

  it('edits both languages through the one form-level switch and marks the missing English', async () => {
    const wrapper = mountForm();
    const form = vi.mocked(useForm).mock.results.at(0)?.value;

    await wrapper.get('#tag-name').setValue('Stipendijos');
    expect(JSON.parse(wrapper.get('section').attributes('data-missing')!)).toEqual({
      lt: 0,
      en: 1,
    });

    await wrapper.get('[data-testid="form-locale-en"]').trigger('click');
    await wrapper.get('#tag-name').setValue('Scholarships');
    await wrapper.get('[data-testid="description"]').setValue('<p>About</p>');

    expect(form.name).toEqual({ lt: 'Stipendijos', en: 'Scholarships' });
    expect(form.description).toEqual({ lt: '', en: '<p>About</p>' });
    // Only the description is left untranslated now, and in the other direction.
    expect(JSON.parse(wrapper.get('section').attributes('data-missing')!)).toEqual({
      lt: 1,
      en: 0,
    });
    wrapper.unmount();
  });

  it('shows the language with errors after a rejected save', async () => {
    const wrapper = mountForm();
    const form = vi.mocked(useForm).mock.results.at(0)?.value;
    vi.spyOn(form, 'post').mockImplementation(((
      _url: string,
      options: { onError: (errors: Record<string, string>) => void },
    ) => {
      options.onError({ 'name.en': 'Required' });
    }) as never);

    await wrapper.get('[data-testid="save"]').trigger('click');
    await wrapper.get('#tag-name').setValue('Scholarships');

    expect(form.name).toEqual({ lt: '', en: 'Scholarships' });
    wrapper.unmount();
  });

  it('links a saved topic to its public page, beside the checkbox and outside its label', () => {
    const wrapper = mountForm({
      id: 3,
      name: { lt: 'Tema', en: '' },
      description: null,
      alias: 'tema',
      is_topic: true,
      public_url: 'https://www.vusa.test/lt/tema/tema',
    });
    const link = wrapper.get('[data-testid="tag-topic-link"]');

    expect(link.attributes()).toMatchObject({
      href: 'https://www.vusa.test/lt/tema/tema',
      target: '_blank',
      rel: 'noopener',
    });
    expect(
      wrapper.get('label[for="tag-is-topic"]').find('[data-testid="tag-topic-link"]').exists(),
    ).toBe(false);
    wrapper.unmount();
  });

  it('offers no topic link before the topic is saved', async () => {
    const wrapper = mountForm({
      id: 4,
      name: { lt: 'Žyma', en: '' },
      description: null,
      alias: 'zyma',
      is_topic: false,
      public_url: null,
    });

    await wrapper.get('#tag-is-topic').trigger('click');

    expect(wrapper.find('[data-testid="tag-topic-link"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('lists where a saved tag is used, linking what the viewer may edit and counting the rest', async () => {
    const wrapper = mountForm({
      id: 5,
      name: { lt: 'Žyma', en: '' },
      description: null,
      alias: 'zyma',
      is_topic: false,
    });
    expect(executeUsage).toHaveBeenCalled();
    expect(wrapper.find('[data-slot="preview-section-skeleton"]').exists()).toBe(true);

    usageData.value = {
      news: usageGroup(22, ['Naujiena', 'Kita']),
      pages: usageGroup(0, []),
      calendar: usageGroup(1, ['Renginys']),
    };
    await wrapper.vm.$nextTick();

    const news = wrapper.get('[data-testid="tag-usage-news"]');
    expect(news.get('a').attributes('href')).toBe('/mano/news/1/edit');
    expect(news.text()).toContain('Kita');
    expect(news.text()).toContain('svetaine.tags.usage_more');
    expect(wrapper.find('[data-testid="tag-usage-pages"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('says once when the tag is on nothing, and loads nothing for a new tag', async () => {
    const wrapper = mountForm({
      id: 6,
      name: { lt: 'Žyma', en: '' },
      description: null,
      alias: 'zyma',
      is_topic: false,
    });
    usageData.value = {
      news: usageGroup(0, []),
      pages: usageGroup(0, []),
      calendar: usageGroup(0, []),
    };
    await wrapper.vm.$nextTick();

    expect(wrapper.get('[data-slot="tag-usage"]').text()).toContain('svetaine.tags.usage_empty');
    expect(wrapper.find('[data-testid="tag-usage-news"]').exists()).toBe(false);
    wrapper.unmount();

    executeUsage.mockClear();
    const fresh = mountForm();
    expect(executeUsage).not.toHaveBeenCalled();
    expect(fresh.find('[data-slot="tag-usage"]').exists()).toBe(false);
    fresh.unmount();
  });
});
