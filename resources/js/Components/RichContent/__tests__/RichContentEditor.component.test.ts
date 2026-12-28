import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import RichContentEditor from '../RichContentEditor.vue';

const stubs = {
  ...commonStubs,
  RCFullscreenEditor: {
    props: ['contents', 'tenantId', 'history', 'initialBlockKey'],
    emits: ['update:contents', 'close'],
    template: '<div class="fullscreen-editor-stub" />',
  },
};

function makeParts(count: number) {
  return Array.from({ length: count }, (_, i) => ({
    id: i + 1,
    type: 'tiptap',
    json_content: {
      type: 'doc',
      content: [{ type: 'paragraph', content: [{ type: 'text', text: `Block ${i + 1}` }] }],
    },
    options: {},
  }));
}

function mountEditor(contents: ReturnType<typeof makeParts>) {
  const wrapper = mount(RichContentEditor, {
    props: { contents, 'onUpdate:contents': (val: unknown) => wrapper.setProps({ contents: val }) },
    global: { stubs },
  });
  return wrapper;
}

describe('RichContentEditor', () => {
  it('lists every block with what it says', () => {
    const wrapper = mountEditor(makeParts(2));
    const rows = wrapper.findAll('[data-testid="content-overview-block"]');

    expect(wrapper.find('.fullscreen-editor-stub').exists()).toBe(false);
    expect(rows.map((row) => row.text())).toEqual([
      expect.stringContaining('Block 1'),
      expect.stringContaining('Block 2'),
    ]);
  });

  it('lists the headings of a text block once', () => {
    const heading = (level: number, text: string) => ({
      type: 'heading',
      attrs: { level, id: text },
      content: [{ type: 'text', text }],
    });
    const wrapper = mountEditor([
      {
        id: 1,
        type: 'tiptap',
        json_content: {
          type: 'doc',
          content: [heading(2, 'Kas gali gauti'), heading(3, 'Terminai')],
        },
        options: {},
      },
    ] as never);

    expect(
      wrapper.findAll('[data-testid="content-overview-block"] li').map((item) => item.text()),
    ).toEqual(['Kas gali gauti', 'Terminai']);
    expect(wrapper.find('[data-testid="content-overview-block"] .truncate').text()).toBe(
      'Kas gali gauti',
    );
  });

  it('offers to add content when there is none', async () => {
    const wrapper = mountEditor([]);

    expect(wrapper.find('[data-testid="content-overview"]').exists()).toBe(false);
    await wrapper.get('[data-slot="fill-action-button"]').trigger('click');
    expect(wrapper.find('.fullscreen-editor-stub').exists()).toBe(true);
  });

  it('opens the full-screen editor at the block being edited', async () => {
    const wrapper = mountEditor(makeParts(3));

    await wrapper.findAll('[data-testid="content-overview-block"] button')[1]!.trigger('click');

    expect(wrapper.getComponent(stubs['RCFullscreenEditor']).props('initialBlockKey')).toBe('2');
  });

  it('clicking the edit button opens RCFullscreenEditor', async () => {
    const wrapper = mountEditor(makeParts(2));
    expect(wrapper.find('.fullscreen-editor-stub').exists()).toBe(false);

    const button = wrapper.find('button');
    await button.trigger('click');

    expect(wrapper.find('.fullscreen-editor-stub').exists()).toBe(true);
  });

  it('closing the full-screen editor brings the launcher card back', async () => {
    const wrapper = mountEditor(makeParts(2));
    await wrapper.find('button').trigger('click');
    expect(wrapper.find('.fullscreen-editor-stub').exists()).toBe(true);

    await wrapper.getComponent(stubs['RCFullscreenEditor']).vm.$emit('close');
    await wrapper.vm.$nextTick();

    expect(wrapper.find('.fullscreen-editor-stub').exists()).toBe(false);
  });
});
