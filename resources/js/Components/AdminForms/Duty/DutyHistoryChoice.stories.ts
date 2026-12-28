import { expect, userEvent, within } from 'storybook/test';
import { h, ref } from 'vue';

import preview from '#storybook/preview';

import DutyHistoryChoice, { type DutyHistoryMove } from './DutyHistoryChoice.vue';

/**
 * Asked in the duty form when a duty with past members changes institution.
 * A correction moves the past along; a reorganisation leaves it where it happened.
 */
const meta = preview.meta({
  title: 'Admin/People/Duty institution change',
  component: DutyHistoryChoice,
  globals: { surface: 'admin' },
  args: { history: '', effectiveOn: '', errors: {} },
  parameters: { controls: { include: ['errors'] } },
  render: (args) => ({
    setup() {
      const history = ref<DutyHistoryMove>(args.history);
      const effectiveOn = ref(args.effectiveOn);

      return () =>
        h(
          'div',
          { class: 'max-w-lg' },
          h(DutyHistoryChoice, {
            ...args,
            history: history.value,
            effectiveOn: effectiveOn.value,
            'onUpdate:history': (value: DutyHistoryMove) => {
              history.value = value;
            },
            'onUpdate:effectiveOn': (value: string) => {
              effectiveOn.value = value;
            },
          }),
        );
    },
  }),
});

export default meta;

export const Default = meta.story();

export const Reorganised = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('button', { name: 'Institucija pertvarkyta' }));
    await expect(canvas.getByText('Nuo')).toBeVisible();
    await userEvent.click(canvas.getByRole('button', { name: 'Taisau klaidą' }));
    await expect(canvas.queryByText('Nuo')).toBeNull();
  },
});

export const Error = meta.story({
  args: { errors: { history: 'Pasirink, kodėl keičiama institucija.' } },
});
