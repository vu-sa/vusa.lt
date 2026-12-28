import type { Editor } from '@tiptap/core';
import { enableAutoUnmount, mount, type VueWrapper } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import HighlightsInput from '../HighlightsInput.vue';

type Points = string[] | null | undefined;

enableAutoUnmount(afterEach);

async function mountInput(points: Points) {
  const wrapper: VueWrapper = mount(HighlightsInput, {
    props: {
      modelValue: points,
      'onUpdate:modelValue': (value: Points): void => {
        void wrapper.setProps({ modelValue: value });
      },
    },
    attachTo: document.body,
  });
  await nextTick();
  const rows = () => wrapper.findAll('[data-testid="highlight-row"]');
  const editorAt = (index: number) =>
    (rows()[index]!.get('.ProseMirror').element as unknown as { editor: Editor }).editor;
  const type = async (index: number, html: string) => {
    editorAt(index).commands.setContent(html, { emitUpdate: true });
    await nextTick();
    await nextTick();
  };
  const press = async (index: number, key: string) => {
    await rows()[index]!.get('.ProseMirror').trigger('keydown', { key });
    await nextTick();
    await nextTick();
  };

  return {
    wrapper,
    rows,
    type,
    press,
    points: () => (wrapper.props() as { modelValue?: Points }).modelValue,
    text: (index: number) => rows()[index]!.get('.ProseMirror').text(),
  };
}

describe('HighlightsInput', () => {
  it('keeps one blank row waiting until there are three points', async () => {
    const { rows, type, points } = await mountInput(null);
    expect(rows()).toHaveLength(1);

    await type(0, '<p>Pirmas</p>');
    expect(rows()).toHaveLength(2);
    await type(1, '<p>Antras</p>');
    await type(2, '<p>Trečias</p>');

    expect(rows()).toHaveLength(3);
    expect(points()).toEqual(['Pirmas', 'Antras', 'Trečias']);
  });

  it('stores formatting inline, on one line, and never a blank point', async () => {
    const { type, points } = await mountInput([]);

    await type(0, '<p>Iki <strong>rugsėjo</strong></p><p>30<br>d.</p>');
    await type(1, '<p>  </p>');

    expect(points()).toEqual(['Iki <strong>rugsėjo</strong> 30 d.']);
  });

  it('moves on with Enter instead of starting a paragraph', async () => {
    const { rows, press, points } = await mountInput(['Pirmas']);

    await press(0, 'Enter');

    expect(points()).toEqual(['Pirmas']);
    await vi.waitFor(() => expect(rows()[1]!.element.contains(document.activeElement)).toBe(true));
  });

  it('takes a point away with its button and a cleared one with Backspace', async () => {
    const { wrapper, rows, type, press, points, text } = await mountInput([
      'Pirmas',
      'Antras',
      'Trečias',
    ]);

    await rows()[1]!.get('button[aria-label="Šalinti 2"]').trigger('click');
    expect(points()).toEqual(['Pirmas', 'Trečias']);

    await type(0, '');
    await press(0, 'Backspace');
    expect(points()).toEqual(['Trečias']);
    expect(text(0)).toBe('Trečias');
    expect(wrapper.findAll('[data-testid="highlight-row"]')).toHaveLength(2);
  });

  it('shows the points of a restored copy', async () => {
    const { wrapper, text } = await mountInput(['Pirmas']);

    await wrapper.setProps({ modelValue: ['Iš kopijos', 'Dar vienas'] });
    await nextTick();

    expect(text(0)).toBe('Iš kopijos');
    expect(text(1)).toBe('Dar vienas');
  });
});
