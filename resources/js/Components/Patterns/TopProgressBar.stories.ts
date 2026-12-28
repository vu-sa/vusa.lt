import preview from '#storybook/preview';

import TopProgressBar from './TopProgressBar.vue';

/** Hairline top loading bar mounted on panels, collections, and tables. */
const meta = preview.meta({
  title: 'Admin UI/Shell/Top progress bar',
  component: TopProgressBar,
  globals: { surface: 'admin' },
  argTypes: {
    indeterminate: { control: 'boolean' },
    active: { control: 'boolean' },
    modelValue: {
      control: { type: 'range', min: 0, max: 100, step: 5 },
      if: { arg: 'indeterminate', eq: false },
    },
    label: { control: 'text' },
  },
  args: {
    indeterminate: true,
    active: true,
    modelValue: 65,
  },
  render: (args) => ({
    components: { TopProgressBar },
    setup: () => ({ args }),
    template: `
      <div class="mx-auto max-w-xl bg-background p-6 text-foreground">
        <div class="relative overflow-hidden u-panel p-4">
          <TopProgressBar v-bind="args" class="absolute inset-x-0 top-0" />
          <p class="text-sm text-muted-foreground">
            {{ args.indeterminate ? 'Lentelės turinys atnaujinamas fone...' : \`Failų įkėlimas: \${args.modelValue ?? 0}%\` }}
          </p>
        </div>
      </div>
    `,
  }),
});

export default meta;

export const IndeterminateLoading = meta.story();

export const DeterminateLoading = meta.story({
  args: {
    indeterminate: false,
    modelValue: 65,
  },
});
