import { useArgs } from 'storybook/preview-api';

import preview from '#storybook/preview';
import { formStage } from '@/mocks/formStory';

import FormFieldWrapper from './FormFieldWrapper.vue';
import HighlightsInput from './HighlightsInput.vue';

/** Up to three short points; select text for bold, italic, underline and a link. */
const meta = preview.type<{ args: { points: string[] } }>().meta({
  title: 'Admin UI/Form fields/Highlights',
  component: HighlightsInput as new () => { $props: { points?: string[] } },
  globals: { surface: 'admin' },
  decorators: [formStage()],
  argTypes: {
    points: { control: 'object' },
  },
  args: { points: [] },
  parameters: { controls: { include: ['points'] } },
  render: (args) => {
    const [, updateArgs] = useArgs();

    return {
      components: { FormFieldWrapper, HighlightsInput },
      setup() {
        function update(points: string[] | null | undefined): void {
          const next = points ?? [];
          args.points = next;
          updateArgs({ points: next });
        }

        return { args, update };
      },
      template: `
        <div class="max-w-2xl p-4 sm:p-6">
          <FormFieldWrapper id="highlights" label="Svarbiausi punktai" :char-count="args.points.length" :max-length="3">
            <HighlightsInput :model-value="args.points" @update:model-value="update" />
          </FormFieldWrapper>
        </div>
      `,
    };
  },
});

export default meta;

export const Empty = meta.story();

export const Formatted = meta.story({
  args: {
    points: [
      'Prašymai iki <strong>rugsėjo 30 d.</strong>',
      'Pildyk <a href="https://www.vu.lt">VU informacinėje sistemoje</a>',
    ],
  },
});

/** No blank row once all three are written; long points grow. */
export const Full = meta.story({
  args: {
    points: [
      'Prašymai iki rugsėjo 30 d.',
      'Stipendija skiriama visam semestrui, todėl pasikeitus aplinkybėms prašymą pateik iš naujo ir pridėk naujausius dokumentus.',
      'Atsakymas per 10 darbo dienų',
    ],
  },
});
