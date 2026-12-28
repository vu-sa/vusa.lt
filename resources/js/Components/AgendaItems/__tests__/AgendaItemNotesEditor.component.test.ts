import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { Awareness } from 'y-protocols/awareness';
import * as Y from 'yjs';

import AgendaItemNotesEditor from '../AgendaItemNotesEditor.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

function block(name: string, text: string): Y.XmlElement {
  const element = new Y.XmlElement(name);
  element.insert(0, [new Y.XmlText(text)]);
  return element;
}

function mountEditor(doc: Y.Doc) {
  return mount(AgendaItemNotesEditor, {
    props: { doc, awareness: new Awareness(doc), userName: 'Ona', userColor: '#3b82f6' },
    global: { stubs: { BubbleMenu: true, TiptapFormattingButtons: true, TiptapLinkPopover: true } },
  });
}

describe('AgendaItemNotesEditor', () => {
  it('reports notes it can read as html', async () => {
    const doc = new Y.Doc();
    doc.getXmlFragment('default').insert(0, [block('paragraph', 'Įprasta')]);
    const wrapper = mountEditor(doc);
    await flushPromises();
    await vi.waitFor(() =>
      expect(wrapper.emitted('htmlChange')?.at(-1)).toEqual([expect.stringContaining('Įprasta')]),
    );
    expect(wrapper.emitted('contentError')).toBeUndefined();
    wrapper.unmount();
  });

  it.each([
    ['already stored', false],
    ['replacing one from a colleague', true],
  ])('keeps an unknown block %s in the shared doc and stops reporting html', async (_, remote) => {
    const doc = new Y.Doc();
    const fragment = doc.getXmlFragment('default');
    fragment.insert(0, [block('paragraph', 'Įprasta')]);
    if (!remote) fragment.insert(1, [block('futureBlock', 'Nauja')]);

    const wrapper = mountEditor(doc);
    await flushPromises();

    if (remote) {
      await vi.waitFor(() => expect(wrapper.emitted('htmlChange')).toBeTruthy());
    }
    const reported = wrapper.emitted('htmlChange')?.length ?? 0;
    if (remote) {
      const peer = new Y.Doc();
      Y.applyUpdate(peer, Y.encodeStateAsUpdate(doc));
      // Replacing a known block is what makes the binding render a reduced copy first.
      peer.getXmlFragment('default').delete(0, 1);
      peer.getXmlFragment('default').insert(0, [block('futureBlock', 'Nauja')]);
      Y.applyUpdate(doc, Y.encodeStateAsUpdate(peer), 'peer');
    }
    await vi.waitFor(() => expect(wrapper.emitted('contentError')).toHaveLength(1));
    await new Promise((resolve) => setTimeout(resolve, 20));

    expect(fragment.toString()).toContain('Nauja');
    expect(wrapper.emitted('htmlChange')?.length ?? 0).toBe(reported);
    expect(wrapper.find('[contenteditable="true"]').exists()).toBe(false);
    wrapper.unmount();
  });
});
