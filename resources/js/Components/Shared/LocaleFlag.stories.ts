import preview from '#storybook/preview';

import LocaleFlag from './LocaleFlag.vue';

/**
 * Purely decorative 5:3 Lithuanian or UK flag glyph rendered beside a visible "LT" or "EN" label.
 * Always pair it with visible language text; never use it alone as an interactive control.
 */
const meta = preview.meta({
  title: 'Shared/Controls/Locale flag',
  component: LocaleFlag,
  argTypes: {
    locale: { control: 'inline-radio', options: ['lt', 'en'] },
  },
  args: {
    locale: 'lt',
  },
  parameters: { controls: { include: ['locale'] } },
  render: (args) => ({
    components: { LocaleFlag },
    setup: () => ({ args }),
    template: `
      <div class="bg-background p-6 text-foreground">
        <span class="inline-flex items-center gap-2 border border-border px-3 py-1.5 text-sm font-medium">
          <LocaleFlag :locale="args.locale" />
          <span>{{ args.locale.toUpperCase() }}</span>
        </span>
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story();

export const BothLocales = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { LocaleFlag },
    template: `
      <div class="flex items-center gap-3 bg-background p-6 text-foreground">
        <span class="inline-flex items-center gap-2 border border-border px-3 py-1.5 text-sm font-medium">
          <LocaleFlag locale="lt" />
          <span>LT</span>
        </span>
        <span class="inline-flex items-center gap-2 border border-border px-3 py-1.5 text-sm font-medium">
          <LocaleFlag locale="en" />
          <span>EN</span>
        </span>
      </div>
    `,
  }),
});
