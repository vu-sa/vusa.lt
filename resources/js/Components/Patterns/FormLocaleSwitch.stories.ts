import { useArgs } from 'storybook/preview-api';
import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';

import FormLocaleSwitch from './FormLocaleSwitch.vue';

interface FormLocaleSwitchArgs {
  locale: 'lt' | 'en';
  compact: boolean;
  missingLocaleCounts: Record<string, number>;
}

/**
 * Language segmented switch for bilingual admin forms, marking locales that still have untranslated fields.
 * Use the compact variant inside a single field's label row instead of the form header.
 */
const meta = preview.type<{ args: FormLocaleSwitchArgs }>().meta({
  title: 'Admin UI/Form fields/Language switch',
  component: FormLocaleSwitch,
  globals: { surface: 'admin' },
  argTypes: {
    locale: { control: 'inline-radio', options: ['lt', 'en'] },
    compact: { control: 'boolean' },
  },
  args: {
    locale: 'lt',
    compact: false,
    missingLocaleCounts: {},
  },
  parameters: { controls: { include: ['locale', 'compact'] } },
  render: (args) => {
    const [, updateArgs] = useArgs();

    return {
      components: { FormLocaleSwitch },
      setup() {
        const setLocale = (value: 'lt' | 'en') => {
          args.locale = value;
          updateArgs({ locale: value });
        };

        return { args, setLocale };
      },
      template: `
        <div class="bg-background p-6">
          <FormLocaleSwitch
            :locale="args.locale"
            :compact="args.compact"
            :missing-locale-counts="args.missingLocaleCounts"
            @update:locale="setLocale"
          />
        </div>
      `,
    };
  },
});

export default meta;

export const Default = meta.story();

export const WithMissingTranslations = meta.story({
  args: {
    locale: 'lt',
    missingLocaleCounts: { lt: 0, en: 2 },
  },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const enButton = canvas.getByTestId('form-locale-en');
    await userEvent.click(enButton);
    await expect(enButton).toHaveAttribute('aria-checked', 'true');
    await expect(canvas.getByTestId('form-locale-missing')).toBeVisible();
  },
});

export const Compact = meta.story({
  args: {
    locale: 'lt',
    compact: true,
    missingLocaleCounts: { lt: 0, en: 1 },
  },
});
