import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

// `debouncedFetchPreview` echoes back one fake resolved payload per requested part,
// keyed by whatever `key` RCFullscreenEditor sent — lets the assertions below check
// exactly what the editor asked for (which parts, under which key) without a real
// network round trip.
const fetchPreviewMock = vi.fn(async (parts: { key: string; type: string }[]) =>
  Object.fromEntries(parts.map((part) => [part.key, { type: part.type, items: ['fake-item'] }])),
);

vi.mock('../../../composables/useContentPartPreview', () => ({
  useContentPartPreview: () => ({ debouncedFetchPreview: fetchPreviewMock }),
}));

import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';

import RCFullscreenEditor from '../RCFullscreenEditor.vue';

const { stubGlobal, restoreGlobals } = scopedGlobals();

const stubs = {
  ...commonStubs,
  BlockPickerDialog: { template: '<div />' },
  DarkModeButton: { template: '<button class="dark-mode-toggle" />' },
  RCFullscreenBlock: {
    name: 'RCFullscreenBlock',
    props: ['content', 'resolved', 'blockKey'],
    emits: ['move-up'],
    template:
      '<button class="rc-block-stub" :data-block-key="blockKey" :data-resolved="JSON.stringify(resolved)" @click="$emit(\'move-up\')" />',
  },
  RCInsertAffordance: {
    name: 'RCInsertAffordance',
    props: { alwaysVisible: { type: Boolean, default: false } },
    template: '<div class="insert-affordance" />',
  },
  RCSideBySideDialog: { template: '<div />' },
};

describe('RCFullscreenEditor', () => {
  beforeEach(() => {
    fetchPreviewMock.mockClear();
  });

  afterEach(() => {
    restoreGlobals();
  });

  it('emits save from the toolbar so the parent form can persist the document', async () => {
    const wrapper = mount(RCFullscreenEditor, {
      props: {
        contents: [],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });

    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('common.save'))!
      .trigger('click');

    expect(wrapper.emitted('save')).toHaveLength(1);
  });

  it('keeps its bar on the admin surface and switches between editing and preview', async () => {
    const wrapper = mount(RCFullscreenEditor, {
      props: {
        contents: [],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });

    expect(
      wrapper.get('[data-testid="fullscreen-toolbar"]').element.closest('[data-surface="public"]'),
    ).toBeNull();
    expect(wrapper.text()).toContain('rich-content.fullscreen_empty');

    await wrapper
      .findAll('[role="radio"]')
      .find((option) => option.text().includes('rich-content.preview_mode'))!
      .trigger('click');

    expect(wrapper.text()).not.toContain('rich-content.fullscreen_empty');
  });

  it('keeps the toolbar portal inside the dialog but outside its scroll viewport', () => {
    const wrapper = mount(RCFullscreenEditor, {
      props: {
        contents: [],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });

    const dialog = wrapper.get('.dialog-content');
    const portal = wrapper.get('[data-rc-smart-toolbar-portal]');
    const scrollViewport = wrapper.get('[data-rc-fullscreen-scroll]');

    expect(dialog.classes()).toContain('overflow-hidden');
    expect(scrollViewport.classes()).toContain('overflow-y-auto');
    expect(scrollViewport.element.contains(portal.element)).toBe(false);
    expect(dialog.element.contains(portal.element)).toBe(true);
    expect(scrollViewport.element.closest('[data-surface="public"]')).toBe(
      portal.element.closest('[data-surface="public"]'),
    );
  });

  it('renders an insert affordance above the first block', () => {
    const wrapper = mount(RCFullscreenEditor, {
      props: {
        contents: [{ type: 'tiptap', json_content: {}, key: 'first-block' }],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });

    expect(wrapper.findAll('.insert-affordance')).toHaveLength(2);
  });

  it('makes the trailing affordance visible without hover when the document is empty, where it doubles as "add first block"', () => {
    const wrapper = mount(RCFullscreenEditor, {
      props: {
        contents: [],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });

    const affordances = wrapper.findAllComponents({ name: 'RCInsertAffordance' });
    expect(affordances).toHaveLength(1);
    expect(affordances[0]!.props('alwaysVisible')).toBe(true);
  });

  it('keeps the trailing affordance visible without hover once the document has blocks too', () => {
    const wrapper = mount(RCFullscreenEditor, {
      props: {
        contents: [{ type: 'tiptap', json_content: {}, key: 'first-block' }],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });

    const affordances = wrapper.findAllComponents({ name: 'RCInsertAffordance' });
    const trailing = affordances[affordances.length - 1]!;
    expect(trailing.props('alwaysVisible')).toBe(true);
  });

  it('scrolls the moved block into view at its new position', async () => {
    stubGlobal('requestAnimationFrame', (callback: FrameRequestCallback) => {
      callback(0);
      return 0;
    });
    const wrapper = mount(RCFullscreenEditor, {
      props: {
        contents: [
          { type: 'tiptap', json_content: {}, key: 'first-block' },
          { type: 'tiptap', json_content: {}, key: 'moved-block' },
        ],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });
    const scrollIntoView = vi.fn();
    const originalScrollIntoView = Object.getOwnPropertyDescriptor(
      HTMLElement.prototype,
      'scrollIntoView',
    );
    Object.defineProperty(HTMLElement.prototype, 'scrollIntoView', {
      configurable: true,
      value: scrollIntoView,
    });

    try {
      wrapper.findAllComponents({ name: 'RCFullscreenBlock' })[1]!.vm.$emit('move-up');

      expect(scrollIntoView).toHaveBeenCalledWith({ behavior: 'smooth', block: 'center' });
    } finally {
      if (originalScrollIntoView) {
        Object.defineProperty(HTMLElement.prototype, 'scrollIntoView', originalScrollIntoView);
      } else {
        delete HTMLElement.prototype.scrollIntoView;
      }
    }
  });

  it('fetches and shows preview data for a not-yet-saved server-resolved block (no id)', async () => {
    const wrapper = mount(RCFullscreenEditor, {
      props: {
        contents: [{ type: 'event-list', json_content: {}, options: {}, key: 'unsaved-1' }],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });

    await flushPromises();

    // A block that hasn't been saved (no `id`) must still be requested and rendered
    // with its real fetched data, keyed by its client-side `key` — not skipped, which
    // was the "preview doesn't show the fetched events" bug this covers.
    expect(fetchPreviewMock).toHaveBeenCalledWith([
      { key: 'unsaved-1', type: 'event-list', json_content: {}, options: {} },
    ]);
    const block = wrapper.get('.rc-block-stub');
    expect(block.attributes('data-block-key')).toBe('unsaved-1');
    expect(JSON.parse(block.attributes('data-resolved')!)).toEqual({
      type: 'event-list',
      items: ['fake-item'],
    });
  });

  it('ignores a superseded preview fetch (resolves undefined) instead of crashing or clearing the shown data', async () => {
    // Reproduces the actual reported bug: rapidly changing a toolbar option (e.g. the
    // limit NumberField) re-fires the watcher before the previous debounced call
    // settles, and vueuse's `useDebounceFn` resolves that superseded call's promise to
    // `undefined` rather than the newer result.
    const wrapper = mount(RCFullscreenEditor, {
      props: {
        contents: [{ type: 'event-list', json_content: {}, options: { limit: 3 }, key: 'block-1' }],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });
    await flushPromises();
    const block = wrapper.get('.rc-block-stub');
    expect(JSON.parse(block.attributes('data-resolved')!)).toEqual({
      type: 'event-list',
      items: ['fake-item'],
    });

    fetchPreviewMock.mockResolvedValueOnce(undefined);
    await wrapper.setProps({
      contents: [{ type: 'event-list', json_content: {}, options: { limit: 5 }, key: 'block-1' }],
    });
    await flushPromises();

    // Still shows the previously fetched data — neither crashed nor cleared.
    expect(JSON.parse(block.attributes('data-resolved')!)).toEqual({
      type: 'event-list',
      items: ['fake-item'],
    });
  });

  it('never requests preview data for a non-server-resolved type (e.g. tiptap)', async () => {
    mount(RCFullscreenEditor, {
      props: {
        contents: [{ type: 'tiptap', json_content: {}, options: {}, key: 'text-1' }],
        history: {
          commit: () => {},
          undo: () => {},
          redo: () => {},
          canUndo: false,
          canRedo: false,
        },
      },
      global: { stubs },
    });

    await flushPromises();

    expect(fetchPreviewMock).not.toHaveBeenCalled();
  });
});
