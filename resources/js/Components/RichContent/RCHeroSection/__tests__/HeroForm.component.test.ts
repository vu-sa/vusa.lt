import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';
import { reactive } from 'vue';

import type { Hero } from '@/Types/contentParts';

import { createContentItem } from '../../Types';
import HeroForm from '../HeroForm.vue';

const stubs = {
  TiptapEditor: { template: '<div class="tiptap-stub" />' },
  TiptapImageButton: { template: '<button class="image-btn-stub"><slot /></button>' },
};

type HeroItem = Pick<Hero, 'json_content' | 'options'>;

function makeItem(): HeroItem {
  const item = createContentItem('hero');
  return reactive<HeroItem>({ json_content: item.json_content, options: item.options });
}

async function openSection(wrapper: ReturnType<typeof mount>, label: string): Promise<void> {
  const trigger = wrapper.findAll('button').find((button) => button.text().includes(label));

  if (trigger?.attributes('aria-expanded') === 'false') {
    await trigger.trigger('click');
  }
}

describe('HeroForm', () => {
  it('hides eyebrow and description for the banner variant, which renders neither', async () => {
    const item = makeItem();
    const wrapper = mount(HeroForm, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs },
    });

    expect(wrapper.text()).toContain('rich-content.eyebrow');
    expect(wrapper.text()).toContain('rich-content.description');

    const bannerButton = wrapper
      .findAll('button')
      .find((b) => b.text().includes('rich-content.hero_variant_banner'));
    await bannerButton!.trigger('click');

    expect(wrapper.text()).not.toContain('rich-content.eyebrow');
    expect(wrapper.text()).not.toContain('rich-content.description');
    expect(item.options.variant).toBe('banner');
  });

  it('shows the "only first button" hint only for the banner variant', async () => {
    const item = makeItem();
    const wrapper = mount(HeroForm, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs },
    });
    expect(wrapper.text()).not.toContain('rich-content.hero_banner_buttons_hint');

    const bannerButton = wrapper
      .findAll('button')
      .find((b) => b.text().includes('rich-content.hero_variant_banner'));
    await bannerButton!.trigger('click');
    await openSection(wrapper, 'rich-content.buttons');

    expect(wrapper.text()).toContain('rich-content.hero_banner_buttons_hint');
  });

  it('switches variant when a different skeleton option is clicked', async () => {
    const item = makeItem();
    const wrapper = mount(HeroForm, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs },
    });

    const panelButton = wrapper
      .findAll('button')
      .find((b) => b.text().includes('rich-content.hero_variant_panel'));
    await panelButton!.trigger('click');

    expect(item.options.variant).toBe('panel');
  });

  it('uses compact, labelled controls beside an existing image', async () => {
    const item = makeItem();
    item.json_content.imageSrc = '/hero.jpg';
    const wrapper = mount(HeroForm, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs },
    });
    await openSection(wrapper, 'rich-content.hero_image');

    expect(wrapper.find('button[aria-label="rich-content.select_image"]').exists()).toBe(true);
    expect(wrapper.find('button[aria-label="rich-content.set_focal_point"]').exists()).toBe(true);
    expect(wrapper.find('button[aria-label="rich-content.delete_image"]').exists()).toBe(true);
  });

  it('adds an image decoration through the shared RCDecorationListEditor', async () => {
    const item = makeItem();
    const wrapper = mount(HeroForm, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs },
    });
    await openSection(wrapper, 'rich-content.hero_image');

    const before = item.options.imageDecorations?.length ?? 0;
    const addButton = wrapper
      .findAll('button')
      .find(
        (b) => b.text().includes('add_first_decoration') || b.text().includes('add_decoration'),
      );
    expect(addButton).toBeTruthy();
    await addButton!.trigger('click');

    expect(item.options.imageDecorations?.length).toBe(before + 1);
  });

  it('initializes overlayContent when switching a hero seeded without it to the split variant', async () => {
    // Reproduces the RichContentDemoPagesSeeder SummerCamps hero: variant 'panel'
    // with no `overlayContent` key, then switched to 'split' in the editor — which
    // previously crashed the Overlay Content v-models on first render.
    const item = makeItem();
    item.options.variant = 'panel';
    delete item.json_content.overlayContent;
    expect(item.json_content.overlayContent).toBeUndefined();

    const wrapper = mount(HeroForm, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs },
    });

    const splitButton = wrapper
      .findAll('button')
      .find((b) => b.text().includes('rich-content.hero_variant_split'));
    await splitButton!.trigger('click');
    await openSection(wrapper, 'rich-content.hero_image');

    expect(item.options.variant).toBe('split');
    expect(item.json_content.overlayContent).toEqual({ title: '', subtitle: '' });
    // The overlay-title input renders without throwing — guarded by the watcher
    // having initialized the object before the v-model resolves.
    expect(wrapper.html()).toContain('rich-content.overlay_title');
  });

  it('caps buttons at two — the add control disappears once the second is added', async () => {
    const item = makeItem();
    item.json_content.buttons = [{ text: 'A', link: '#a', variant: 'default' }];
    const wrapper = mount(HeroForm, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs },
    });
    await openSection(wrapper, 'rich-content.buttons');

    expect(wrapper.text()).toContain('rich-content.add_button');
    const addButton = wrapper
      .findAll('button')
      .find((b) => b.text().includes('rich-content.add_button'));
    await addButton!.trigger('click');

    expect(item.json_content.buttons).toHaveLength(2);
    expect(wrapper.text()).not.toContain('rich-content.add_button');
  });

  it('leaves existing overlayContent untouched when switching to split', async () => {
    const item = makeItem();
    item.options.variant = 'panel';
    item.json_content.overlayContent = { title: 'Faktai', subtitle: 'Likęs' };

    const wrapper = mount(HeroForm, {
      props: { modelValue: item.json_content, options: item.options },
      global: { stubs },
    });

    const splitButton = wrapper
      .findAll('button')
      .find((b) => b.text().includes('rich-content.hero_variant_split'));
    await splitButton!.trigger('click');

    expect(item.json_content.overlayContent).toEqual({ title: 'Faktai', subtitle: 'Likęs' });
  });
});
