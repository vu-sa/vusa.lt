import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { defineComponent, nextTick } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import StructureGraph from '../StructureGraph.vue';

const node = (id: string) => ({ id, position: { x: 0, y: 0 }, data: { label: id } });

afterEach(() => useAccessibilityPreferences().reset());

describe('StructureGraph motion', () => {
  it('stops edge and double-click zoom animation on a live preference change', async () => {
    const preferences = useAccessibilityPreferences();
    preferences.reset();
    const FlowStub = defineComponent({
      props: ['edges', 'zoomOnDoubleClick'],
      template: '<div />',
    });
    const wrapper = mount(StructureGraph, {
      props: { nodes: [], edges: [{ id: 'a-b', source: 'a', target: 'b' }], animated: true },
      global: { stubs: { VueFlow: FlowStub } },
    });
    const flow = () => wrapper.getComponent(FlowStub);
    try {
      expect(flow().props('edges')[0].animated).toBe(true);
      expect(flow().props('zoomOnDoubleClick')).toBe(true);
      preferences.reduceMotion.value = true;
      await nextTick();
      expect(flow().props('edges')[0].animated).toBe(false);
      expect(flow().props('zoomOnDoubleClick')).toBe(false);
      preferences.reduceMotion.value = false;
      await nextTick();
      expect(flow().props('zoomOnDoubleClick')).toBe(true);
    } finally {
      wrapper.unmount();
    }
  });
});

describe('StructureGraph focus', () => {
  it('rings a clicked node and fades what it is not tied to, and restores it on an empty click', async () => {
    const FlowStub = defineComponent({
      props: ['nodes', 'edges'],
      emits: ['nodeClick', 'paneClick'],
      template: '<div />',
    });
    const wrapper = mount(StructureGraph, {
      props: {
        nodes: [node('a'), node('b'), node('c')],
        edges: [
          { id: 'a-b', source: 'a', target: 'b' },
          { id: 'b-c', source: 'b', target: 'c' },
        ],
      },
      global: { stubs: { VueFlow: FlowStub } },
    });
    const flow = () => wrapper.getComponent(FlowStub);
    const marked = (items: { id: string; class?: string }[], name: string) =>
      items.filter((item) => item.class?.includes(name)).map((item) => item.id);
    const faded = (items: { id: string; class?: string }[]) => marked(items, 'is-faded');

    flow().vm.$emit('nodeClick', { node: { id: 'a' } });
    await nextTick();
    expect(marked(flow().props('nodes'), 'is-focused')).toEqual(['a']);
    expect(faded(flow().props('nodes'))).toEqual(['c']);
    expect(faded(flow().props('edges'))).toEqual(['b-c']);

    flow().vm.$emit('paneClick');
    await nextTick();
    expect(faded(flow().props('nodes'))).toEqual([]);
    expect(marked(flow().props('nodes'), 'is-focused')).toEqual([]);
  });

  it('always hides Vue Flow attribution', () => {
    const FlowStub = defineComponent({
      props: ['proOptions'],
      template: '<div />',
    });
    const wrapper = mount(StructureGraph, {
      props: { nodes: [node('a')], edges: [] },
      global: { stubs: { VueFlow: FlowStub } },
    });
    try {
      expect(wrapper.getComponent(FlowStub).props('proOptions')).toEqual({ hideAttribution: true });
    } finally {
      wrapper.unmount();
    }
  });
});
