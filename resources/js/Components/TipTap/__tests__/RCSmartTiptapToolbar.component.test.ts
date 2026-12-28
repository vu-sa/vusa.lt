import type { Editor } from '@tiptap/vue-3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import RCSmartTiptapToolbar from '../RCSmartTiptapToolbar.vue';
import { SMART_TIPTAP_TOOLBAR_PORTAL_KEY } from '../smartToolbarPortal';

function makeMockEditor(overrides = {}): Editor {
  return {
    schema: { nodes: { bulletList: {}, orderedList: {} } },
    isFocused: true,
    isDestroyed: false,
    isActive: vi.fn(() => false),
    can: () => ({
      chain: () => ({
        focus: () => ({
          undo: () => ({ run: vi.fn() }),
          redo: () => ({ run: vi.fn() }),
        }),
      }),
    }),
    chain: () => ({
      focus: () => ({
        setParagraph: () => ({ run: vi.fn() }),
        setHeading: () => ({ run: vi.fn() }),
        toggleBulletList: () => ({ run: vi.fn() }),
        toggleOrderedList: () => ({ run: vi.fn() }),
        toggleBlockquote: () => ({ run: vi.fn() }),
        insertTable: () => ({ run: vi.fn() }),
        undo: () => ({ run: vi.fn() }),
        redo: () => ({ run: vi.fn() }),
      }),
    }),
    state: {
      selection: {
        $from: { depth: 1, before: () => 0, pos: 0 },
      },
    },
    view: { nodeDOM: () => null },
    on: vi.fn(),
    off: vi.fn(),
    ...overrides,
  } as unknown as Editor;
}

describe('RCSmartTiptapToolbar', () => {
  it('renders smart toolbar controls when focused', () => {
    const editor = makeMockEditor();
    const wrapper = mount(RCSmartTiptapToolbar, {
      props: { editor },
      global: {
        stubs: {
          TiptapFormattingButtons: true,
          TiptapLinkButton: true,
          TiptapImageButton: true,
        },
      },
    });

    expect(wrapper.find('[data-rc-smart-toolbar]').exists()).toBe(true);
    expect(wrapper.findAll('button').length).toBeGreaterThan(0);
  });

  it('minimizes into pill trigger when close button is clicked', async () => {
    const editor = makeMockEditor();
    const wrapper = mount(RCSmartTiptapToolbar, {
      props: { editor },
      // isVisible() reads computed style, which jsdom only resolves for attached elements.
      attachTo: document.body,
      global: {
        stubs: {
          TiptapFormattingButtons: true,
          TiptapLinkButton: true,
          TiptapImageButton: true,
        },
      },
    });

    const closeBtn = wrapper
      .findAll('button')
      .find((b) => b.attributes('title')?.includes('rich-content.close_toolbar'));
    expect(closeBtn).toBeDefined();
    await closeBtn!.trigger('click');

    expect(wrapper.find('[data-rc-smart-toolbar]').isVisible()).toBe(false);
    expect(wrapper.find('[data-rc-smart-toolbar-trigger]').isVisible()).toBe(true);
    wrapper.unmount();
  });

  it('steps aside while an image is selected so the image menu is not covered', async () => {
    let imageSelected = false;
    const on = vi.fn();
    const editor = makeMockEditor({
      on,
      isActive: vi.fn((name: string) => name === 'image' && imageSelected),
    });
    const wrapper = mount(RCSmartTiptapToolbar, {
      props: { editor },
      attachTo: document.body,
      global: {
        stubs: {
          TiptapFormattingButtons: true,
          TiptapLinkButton: true,
          TiptapImageButton: true,
        },
      },
    });
    const changeSelection = async (image: boolean) => {
      imageSelected = image;
      on.mock.calls.find(([event]) => event === 'selectionUpdate')![1]();
      await wrapper.vm.$nextTick();
    };

    await changeSelection(true);
    expect(wrapper.find('[data-rc-smart-toolbar]').isVisible()).toBe(false);

    await changeSelection(false);
    expect(wrapper.find('[data-rc-smart-toolbar]').isVisible()).toBe(true);
    wrapper.unmount();
  });

  it('carries the table tools itself while the cursor is in a table', () => {
    const mountToolbar = (inTable: boolean) =>
      mount(RCSmartTiptapToolbar, {
        props: {
          editor: makeMockEditor({
            isActive: vi.fn((name: string) => inTable && name === 'table'),
          }),
        },
        global: {
          stubs: {
            TiptapFormattingButtons: true,
            TiptapLinkButton: true,
            TiptapImageButton: true,
            TiptapTableTools: true,
          },
        },
      });

    expect(mountToolbar(false).findComponent({ name: 'TiptapTableTools' }).exists()).toBe(false);
    expect(mountToolbar(true).findComponent({ name: 'TiptapTableTools' }).exists()).toBe(true);
  });

  it('applies the submitted link via setLink when the link dialog submits url and text', async () => {
    const setLink = vi.fn(() => ({ run: vi.fn() }));
    const extendMarkRange = vi.fn(() => ({ setLink }));
    const focus = vi.fn(() => ({ extendMarkRange, unsetLink: () => ({ run: vi.fn() }) }));
    const chain = vi.fn(() => ({ focus }));
    const editor = makeMockEditor({
      chain,
      state: { selection: { from: 1, to: 8, $from: { depth: 1, before: () => 0, pos: 1 } } },
    });

    const wrapper = mount(RCSmartTiptapToolbar, {
      props: { editor },
      global: {
        stubs: {
          TiptapFormattingButtons: true,
          TiptapLinkButton: true,
          TiptapImageButton: true,
        },
      },
    });

    const linkButton = wrapper.findComponent({ name: 'TiptapLinkButton' });
    expect(linkButton.exists()).toBe(true);

    // TiptapLinkButton emits two positional args (url, text) — a handler that
    // destructured a single { url, target } object here previously read `linkData.url`
    // as undefined and silently called unsetLink() on every "add link" submission.
    await linkButton.vm.$emit('submit', 'https://example.com', 'Example link');

    expect(setLink).toHaveBeenCalledWith(expect.objectContaining({ href: 'https://example.com' }));
  });

  it('renders into a provided dialog-owned portal', async () => {
    const portal = document.createElement('div');
    document.body.append(portal);

    const wrapper = mount(RCSmartTiptapToolbar, {
      props: { editor: makeMockEditor() },
      global: {
        provide: {
          [SMART_TIPTAP_TOOLBAR_PORTAL_KEY as symbol]: ref(portal),
        },
        stubs: {
          TiptapFormattingButtons: true,
          TiptapLinkButton: true,
          TiptapImageButton: true,
        },
      },
    });

    expect(portal.querySelector('[data-rc-smart-toolbar]')).not.toBeNull();

    (portal.querySelector('[title*="rich-content.close_toolbar"]') as HTMLButtonElement).click();
    await wrapper.vm.$nextTick();

    expect((portal.querySelector('[data-rc-smart-toolbar]') as HTMLElement).style.display).toBe(
      'none',
    );
    expect(portal.textContent).toContain('rich-content.show_toolbar');

    wrapper.unmount();
    portal.remove();
  });
});
