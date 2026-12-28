import { Extension } from '@tiptap/core';
import { enableAutoUnmount, mount } from '@vue/test-utils';
import { afterEach, describe, it, expect, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import TiptapEditor from '../TiptapEditor.vue';
import TiptapInsertMenu from '../TiptapInsertMenu.vue';
import TiptapLinkButton from '../TiptapLinkButton.vue';
import TiptapMoreMenu from '../TiptapMoreMenu.vue';

enableAutoUnmount(afterEach);

async function mountEditor(props: Record<string, unknown>) {
  const wrapper = mount(TiptapEditor, { props: { modelValue: null, ...props } });
  await nextTick();
  return wrapper;
}

describe('TiptapEditor field toolbar', () => {
  it('frames an inline-toolbar field by default: one box, tinted toolbar row, flat buttons', async () => {
    const wrapper = await mountEditor({ preset: 'marks', disableLinks: true });

    expect(wrapper.classes()).toContain('tiptap-editor--framed');
    expect(wrapper.find('.tiptap-toolbar').classes()).toContain('border-b');
    expect(wrapper.find('.tiptap-content').classes()).not.toContain('border');
    expect(wrapper.find('[data-testid="tiptap-format-underline"]').classes()).toContain('size-8');
  });

  it('lets a form field be dragged taller than its usual maximum', async () => {
    const wrapper = await mountEditor({ tools: 'description', html: true });
    const strip = wrapper.get('[data-testid="tiptap-resize"]');
    (strip.element as HTMLElement).setPointerCapture = vi.fn();
    const drag = (type: string, clientY: number) =>
      strip.element.dispatchEvent(new MouseEvent(type, { clientY, bubbles: true }));

    drag('pointerdown', 100);
    drag('pointermove', 700);
    drag('pointerup', 700);
    drag('pointermove', 900);
    await nextTick();

    expect(wrapper.get('.tiptap-content').attributes('style')).toContain('height: 600px');
    expect(wrapper.get('.tiptap-content').attributes('style')).toContain('max-height: none');
  });

  it('shows a disabled field with its text and nothing to edit it with', async () => {
    const wrapper = await mountEditor({
      tools: 'description',
      html: true,
      disabled: true,
      modelValue: '<p>Trys dienos</p>',
    });
    const text = wrapper.get('.ProseMirror');

    expect(wrapper.classes()).toContain('tiptap-editor--framed');
    expect(text.text()).toBe('Trys dienos');
    expect(text.attributes('contenteditable')).toBe('false');
    expect(wrapper.find('.tiptap-toolbar').exists()).toBe(false);
    expect(wrapper.find('[data-testid="tiptap-resize"]').exists()).toBe(false);
  });

  it('does not offer resizing for text edited on the page itself', async () => {
    const wrapper = await mountEditor({ preset: 'marks', toolbar: 'bubble' });

    expect(wrapper.find('[data-testid="tiptap-resize"]').exists()).toBe(false);
  });

  it('keeps short marks-only fields to bold, italic and underline', async () => {
    const wrapper = await mountEditor({ preset: 'marks', disableLinks: true });

    expect(wrapper.findAll('[data-slot="tiptap-tool"]')).toHaveLength(3);
    expect(wrapper.findComponent(TiptapInsertMenu).exists()).toBe(false);
    expect(wrapper.findComponent(TiptapMoreMenu).exists()).toBe(false);
    expect(wrapper.find('[data-testid="tiptap-heading-select"]').exists()).toBe(false);
  });

  it('shows one compact row for a full field, with the rest behind Insert and More', async () => {
    const wrapper = await mountEditor({ preset: 'full' });

    expect(wrapper.find('[data-testid="tiptap-heading-select"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="tiptap-link"]').exists()).toBe(true);
    expect(wrapper.findComponent(TiptapInsertMenu).props('tools')).toMatchObject({
      table: true,
      video: true,
    });
    expect(wrapper.findComponent(TiptapMoreMenu).props('tools')).toMatchObject({
      tag: true,
      headingStyle: true,
    });
  });

  it('names the text style itself, since Reka would keep a label read before the translations loaded', async () => {
    const wrapper = await mountEditor({ preset: 'full' });

    expect(wrapper.findComponent({ name: 'SelectValue' }).vm.$slots.default).toBeDefined();
  });

  it('trims a record description to text tools while keeping the full schema', async () => {
    const wrapper = await mountEditor({
      tools: 'description',
      html: true,
      modelValue: '<table><tr><td>Lentelė</td></tr></table>',
    });

    expect(wrapper.findComponent(TiptapInsertMenu).props('tools')).toMatchObject({
      image: true,
      youtube: true,
      table: false,
      video: false,
    });
    expect(wrapper.findComponent(TiptapMoreMenu).props('tools')).toMatchObject({
      tag: false,
      headingStyle: false,
      alignment: false,
    });
    // The preset still defaults to `full`, so stored tables survive a load-and-save.
    expect(wrapper.find('.tiptap-content table').exists()).toBe(true);
    expect(wrapper.find('[role="alert"]').exists()).toBe(false);
    expect(wrapper.get('.ProseMirror').attributes('contenteditable')).toBe('true');
  });

  // "Hidden, never disabled": remove-link lives in the link bubble, table tools in the table bubble.
  it('keeps contextual link and table actions out of the toolbar row', async () => {
    const wrapper = await mountEditor({ preset: 'full' });
    const toolbar = wrapper.find('.tiptap-toolbar');

    expect(toolbar.find('[data-testid="tiptap-link-remove"]').exists()).toBe(false);
    expect(toolbar.text()).not.toContain('rich-content.table_delete_row');
    const bubbleKeys = wrapper
      .findAllComponents({ name: 'BubbleMenu' })
      .map((menu) => menu.props('pluginKey'));
    // The row above already has the marks, so a second set beside the selection would only cover text.
    expect(bubbleKeys).not.toContain('textBubbleMenu');
    expect(bubbleKeys).toEqual(
      expect.arrayContaining(['linkBubbleMenu', 'tableBubbleMenu', 'imageBubbleMenu']),
    );
  });

  it('labels every toolbar button for screen readers', async () => {
    const wrapper = await mountEditor({ preset: 'full' });

    for (const button of wrapper.find('.tiptap-toolbar').findAll('button')) {
      expect(
        button.attributes('aria-label') ?? button.attributes('title') ?? button.text(),
        button.html(),
      ).toBeTruthy();
    }
  });

  it('never submits the surrounding form from a toolbar button', async () => {
    const wrapper = await mountEditor({ preset: 'full' });

    for (const button of wrapper.find('.tiptap-toolbar').findAll('[data-slot="tiptap-tool"]')) {
      expect(button.attributes('type')).toBe('button');
    }
  });

  it('can hide bold while retaining italic and underline controls', async () => {
    const wrapper = await mountEditor({ preset: 'full', showBold: false });

    expect(wrapper.find('[data-testid="tiptap-format-bold"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="tiptap-format-italic"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="tiptap-format-underline"]').exists()).toBe(true);
  });
});

describe('TiptapEditor bubble toolbar', () => {
  it('keeps the toolbar in the selection bubble and stays unframed', async () => {
    const wrapper = await mountEditor({ preset: 'full', toolbar: 'bubble' });

    expect(wrapper.find('.tiptap-toolbar').exists()).toBe(false);
    expect(wrapper.classes()).not.toContain('tiptap-editor--framed');
  });

  it('renders the link dialog for every preset', async () => {
    for (const preset of ['marks', 'minimal', 'full'] as const) {
      const wrapper = await mountEditor({ preset, toolbar: 'bubble' });

      expect(
        wrapper.findComponent(TiptapLinkButton).exists(),
        `link dialog for preset ${preset}`,
      ).toBe(true);
    }
  });

  it('gives the person quote short-text tools in a form and the bubble on the page', async () => {
    const inForm = await mountEditor({ preset: 'minimal' });
    const onPage = await mountEditor({ preset: 'minimal', toolbar: 'bubble' });
    const bubbles = (wrapper: typeof onPage) =>
      wrapper.findAllComponents({ name: 'BubbleMenu' }).map((menu) => menu.props('pluginKey'));

    expect(inForm.findAll('.tiptap-toolbar [data-slot="tiptap-tool"]')).toHaveLength(4);
    expect(bubbles(inForm)).not.toContain('textBubbleMenu');
    expect(bubbles(onPage)).toContain('textBubbleMenu');
  });

  it('offers wiki-only link controls when wikiLinksOnly is set and the editor has wiki targets', async () => {
    const wikiLink = Extension.create({
      name: 'wikiLink',
      addStorage: () => ({ targets: { load: async () => [], search: () => [] } }),
    });
    const wrapper = await mountEditor({
      preset: 'marks',
      wikiLinksOnly: true,
      html: true,
      extensions: [wikiLink],
      modelValue: '<p><a href="/x" data-knowledge-id="01jz000000000000000000000a">SKVC</a></p>',
    });
    await nextTick();

    expect(
      wrapper.find('.tiptap-content a[data-knowledge-id="01jz000000000000000000000a"]').exists(),
    ).toBe(true);
    expect(wrapper.find('[data-testid="tiptap-link"]').exists()).toBe(true);
    expect(wrapper.findComponent(TiptapLinkButton).props('wikiOnly')).toBe(true);
  });

  it('offers no link controls for wikiLinksOnly without wiki targets', async () => {
    const wrapper = await mountEditor({ preset: 'marks', wikiLinksOnly: true });

    expect(wrapper.find('[data-testid="tiptap-link"]').exists()).toBe(false);
    expect(wrapper.findComponent(TiptapLinkButton).exists()).toBe(false);
  });

  it('does not render the link dialog when disableLinks is true', async () => {
    const wrapper = await mountEditor({ preset: 'marks', disableLinks: true, toolbar: 'bubble' });

    expect(wrapper.findComponent(TiptapLinkButton).exists()).toBe(false);
  });
});
