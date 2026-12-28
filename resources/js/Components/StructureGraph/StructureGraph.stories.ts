import { expect, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';

import FlowGraph from './FlowGraph.vue';
import { graphRegistry } from './registry';

/** A structure graph from the registry. Clicking a box fades everything it is not tied to; an empty click restores it. */
const meta = preview.meta({
  title: 'Admin UI/Charts/Structure graph',
  component: FlowGraph,
  globals: { surface: 'admin' },
  parameters: { controls: { include: ['graphKey', 'highlight', 'preview'] } },
  argTypes: { graphKey: { control: 'select', options: graphRegistry.map((graph) => graph.key) } },
  args: { graphKey: 'vusa-structure' },
});

export default meta;

async function drawn(canvasElement: HTMLElement): Promise<void> {
  await waitFor(() => expect(canvasElement.querySelector('.vue-flow__edge-path')).not.toBeNull(), {
    timeout: 10_000,
  });
}

/** Every line in the data is drawn: a line whose handle is not found disappears silently. */
export const Default = meta.story({
  play: async ({ canvasElement, args }) => {
    await drawn(canvasElement);
    const graph = await graphRegistry.find((entry) => entry.key === args.graphKey)!.load();
    await waitFor(() =>
      expect(canvasElement.querySelectorAll('.vue-flow__edge-path')).toHaveLength(
        graph.edges.length,
      ),
    );
  },
});

/** The article being read is outlined; a box with an article shows its short description and leads to it. */
export const InArticle = meta.story({
  args: {
    highlight: 'node-parlamentas',
    articles: {
      'node-taryba': {
        title: 'Taryba',
        url: '#',
        summary: 'Taryba prižiūri VU SA veiklą tarp konferencijų.',
      },
    },
  },
  play: async ({ canvasElement }) => {
    await drawn(canvasElement);
    await userEvent.hover(canvasElement.querySelector('[data-id=node-taryba] button')!);
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-slot=structure-node-details]')).toHaveTextContent(
        'Taryba prižiūri',
      ),
    );
  },
});

export const Focused = meta.story({
  // The boxes it is not tied to are faded on purpose; an empty click brings them back.
  parameters: { a11y: { config: { rules: [{ id: 'color-contrast', enabled: false }] } } },
  play: async ({ canvasElement }) => {
    await drawn(canvasElement);
    await userEvent.click(canvasElement.querySelector('[data-id=node-revizija] button')!);
    await waitFor(() =>
      expect(canvasElement.querySelectorAll('.vue-flow__node.is-faded').length).toBeGreaterThan(0),
    );
    await expect(canvasElement.querySelector('[data-id=node-revizija]')).not.toHaveClass(
      'is-faded',
    );
  },
});

/** The still picture inside an editor. */
export const EditorPreview = meta.story({
  args: { preview: true, highlight: 'node-parlamentas' },
});
