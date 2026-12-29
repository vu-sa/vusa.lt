import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { Label } from '@/Components/ui/label';
import { NativeSelect } from '@/Components/ui/native-select';
import { RadioGroup, RadioGroupItem } from '@/Components/ui/radio-group';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/Components/ui/select';
import { Switch } from '@/Components/ui/switch';
import { inDocsFrame } from '@/mocks/overlayStory';

import { Checkbox, type CheckboxVariants } from '.';

const units = [
  { value: 'mif', label: 'VU SA MIF' },
  { value: 'evaf', label: 'VU SA EVAF' },
  { value: 'gmc', label: 'VU SA GMC', disabled: true },
];

/**
 * `Checkbox` picks any of several or agrees to one thing, `Switch` turns a setting on, `RadioGroup` picks one of a few.
 * For a list use `NativeSelect`, or `Select` when options need more than text. Longer lists: `.ai/rules/pickers.md`.
 */
const meta = preview.meta({
  title: 'Admin UI/Controls/Choices',
  component: Checkbox,
  subcomponents: { Switch, RadioGroup, RadioGroupItem, NativeSelect, SelectTrigger },
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-3xl p-6"><story /></div>' })],
});

export default meta;

export const Playground = meta
  .type<{
    args: {
      control: 'checkbox' | 'switch';
      size: NonNullable<CheckboxVariants['size']>;
      label: string;
      disabled: boolean;
    };
  }>()
  .story({
    argTypes: {
      control: { control: 'inline-radio', options: ['checkbox', 'switch'] },
      size: {
        control: 'inline-radio',
        options: ['default', 'md', 'lg'],
        if: { arg: 'control', eq: 'checkbox' },
      },
      label: { control: 'text' },
      disabled: { control: 'boolean' },
    },
    args: { control: 'checkbox', size: 'default', label: 'Siųsti priminimus', disabled: false },
    parameters: { controls: { include: ['control', 'size', 'label', 'disabled'] } },
    render: (args) => ({
      components: { Checkbox, Label, Switch },
      setup: () => ({ args, on: ref(true) }),
      template: `
        <div class="flex items-center gap-3">
          <Checkbox v-if="args.control === 'checkbox'" id="choice-playground" v-model="on" :size="args.size" :disabled="args.disabled" />
          <Switch v-else id="choice-playground" v-model="on" :disabled="args.disabled" />
          <Label for="choice-playground">{{ args.label }}</Label>
        </div>
      `,
    }),
  });

/** The three marks side by side in every state, then both lists. */
export const AllChoices = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: {
      Checkbox,
      Label,
      NativeSelect,
      RadioGroup,
      RadioGroupItem,
      Select,
      SelectContent,
      SelectItem,
      SelectTrigger,
      SelectValue,
      Switch,
    },
    setup: () => ({ units }),
    template: `
      <div class="grid gap-8">
        <div class="grid gap-6 sm:grid-cols-3">
          <div class="grid content-start gap-3">
            <div class="flex items-center gap-3"><Checkbox id="c-on" :model-value="true" /><Label for="c-on">Pažymėtas</Label></div>
            <div class="flex items-center gap-3"><Checkbox id="c-off" :model-value="false" /><Label for="c-off">Nepažymėtas</Label></div>
            <div class="flex items-center gap-3"><Checkbox id="c-some" model-value="indeterminate" /><Label for="c-some">Pažymėta dalis</Label></div>
            <div class="flex items-center gap-3"><Checkbox id="c-invalid" :model-value="false" aria-invalid="true" /><Label for="c-invalid">Su klaida</Label></div>
            <div class="flex items-center gap-3"><Checkbox id="c-disabled" :model-value="true" disabled /><Label for="c-disabled">Išjungtas</Label></div>
            <div class="flex items-center gap-3"><Checkbox id="c-md" size="md" :model-value="true" /><Label for="c-md">Vidutinis (md)</Label></div>
            <div class="flex items-center gap-3"><Checkbox id="c-lg" size="lg" :model-value="true" /><Label for="c-lg">Didelis (lg)</Label></div>
          </div>
          <div class="grid content-start gap-3">
            <div class="flex items-center gap-3"><Switch id="s-on" :model-value="true" /><Label for="s-on">Įjungtas</Label></div>
            <div class="flex items-center gap-3"><Switch id="s-off" :model-value="false" /><Label for="s-off">Išjungta nuostata</Label></div>
            <div class="flex items-center gap-3"><Switch id="s-disabled" :model-value="true" disabled /><Label for="s-disabled">Nekeičiamas</Label></div>
          </div>
          <RadioGroup default-value="on" aria-label="Pasirinkimas" class="content-start">
            <div class="flex items-center gap-3"><RadioGroupItem id="r-on" value="on" /><Label for="r-on">Pasirinktas</Label></div>
            <div class="flex items-center gap-3"><RadioGroupItem id="r-off" value="off" /><Label for="r-off">Nepasirinktas</Label></div>
            <div class="flex items-center gap-3"><RadioGroupItem id="r-invalid" value="invalid" aria-invalid="true" /><Label for="r-invalid">Su klaida</Label></div>
            <div class="flex items-center gap-3"><RadioGroupItem id="r-disabled" value="disabled" disabled /><Label for="r-disabled">Išjungtas</Label></div>
          </RadioGroup>
        </div>
        <div class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
          <div class="grid content-start gap-2">
            <Label for="n-default">NativeSelect</Label>
            <NativeSelect id="n-default" model-value="mif" :options="units" />
          </div>
          <div class="grid content-start gap-2">
            <Label for="x-default">Select</Label>
            <Select default-value="mif">
              <SelectTrigger id="x-default" class="w-full"><SelectValue /></SelectTrigger>
              <SelectContent><SelectItem v-for="unit in units" :key="unit.value" :value="unit.value" :disabled="unit.disabled">{{ unit.label }}</SelectItem></SelectContent>
            </Select>
          </div>
          <div class="grid content-start gap-2">
            <Label for="n-sm">NativeSelect, mažas (sm)</Label>
            <NativeSelect id="n-sm" size="sm" :options="units" placeholder="Pasirink padalinį" />
          </div>
          <div class="grid content-start gap-2">
            <Label for="x-sm">Select, mažas (sm)</Label>
            <Select>
              <SelectTrigger id="x-sm" size="sm" class="w-full"><SelectValue placeholder="Pasirink padalinį" /></SelectTrigger>
              <SelectContent><SelectItem v-for="unit in units" :key="unit.value" :value="unit.value">{{ unit.label }}</SelectItem></SelectContent>
            </Select>
          </div>
          <div class="grid content-start gap-2">
            <Label for="n-invalid">NativeSelect, su klaida</Label>
            <NativeSelect id="n-invalid" error :options="units" placeholder="Pasirink padalinį" />
          </div>
          <div class="grid content-start gap-2">
            <Label for="x-disabled">Select, išjungtas</Label>
            <Select default-value="mif" disabled>
              <SelectTrigger id="x-disabled" class="w-full"><SelectValue /></SelectTrigger>
              <SelectContent><SelectItem value="mif">VU SA MIF</SelectItem></SelectContent>
            </Select>
          </div>
        </div>
      </div>
    `,
  }),
});

/** The public site keeps square corners. */
export const OnPublicSite = AllChoices.extend({ globals: { surface: 'public' } });

export const AllChoicesDarkCheck = AllChoices.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});

/** One Tab stop; arrows move the choice. */
export const RadioKeyboard = meta.story({
  tags: ['variant'],
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Label, RadioGroup, RadioGroupItem },
    setup: () => ({ value: ref('in-person') }),
    template: `
      <RadioGroup v-model="value" aria-label="Posėdžio būdas">
        <div class="flex items-center gap-3"><RadioGroupItem id="rk-person" value="in-person" /><Label for="rk-person">Gyvai</Label></div>
        <div class="flex items-center gap-3"><RadioGroupItem id="rk-remote" value="remote" /><Label for="rk-remote">Nuotoliu</Label></div>
      </RadioGroup>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const canvas = within(canvasElement);
    await userEvent.tab();
    await expect(canvas.getByRole('radio', { name: 'Gyvai' })).toHaveFocus();
    await userEvent.keyboard('{ArrowDown}');
    await waitFor(() => expect(canvas.getByRole('radio', { name: 'Nuotoliu' })).toBeChecked());
  },
});

/** The check draws itself in once the switch is on. */
export const SwitchToggles = meta.story({
  tags: ['variant'],
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Label, Switch },
    setup: () => ({ on: ref(false) }),
    template: `
      <div class="flex items-center gap-3"><Switch id="st-remind" v-model="on" /><Label for="st-remind">Siųsti priminimus</Label></div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const control = within(canvasElement).getByRole('switch', { name: 'Siųsti priminimus' });
    await userEvent.click(control);
    await expect(control).toBeChecked();
    await userEvent.keyboard(' ');
    await expect(control).not.toBeChecked();
  },
});

export const SelectKeyboard = meta.story({
  tags: ['variant'],
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Label, Select, SelectContent, SelectItem, SelectTrigger, SelectValue },
    setup: () => ({ units, value: ref('mif') }),
    template: `
      <div class="grid max-w-sm gap-2">
        <Label for="sk-unit">Padalinys</Label>
        <Select v-model="value">
          <SelectTrigger id="sk-unit" class="w-full"><SelectValue /></SelectTrigger>
          <SelectContent><SelectItem v-for="unit in units" :key="unit.value" :value="unit.value" :disabled="unit.disabled">{{ unit.label }}</SelectItem></SelectContent>
        </Select>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const trigger = within(canvasElement).getByRole('combobox', { name: 'Padalinys' });
    trigger.focus();
    await userEvent.keyboard('{Enter}');
    await waitFor(() => expect(screen.getByRole('option', { name: 'VU SA MIF' })).toHaveFocus());
    await userEvent.keyboard('{ArrowDown}{Enter}');
    await waitFor(() => expect(trigger).toHaveTextContent('VU SA EVAF'));
    await waitFor(() => expect(screen.queryByRole('listbox')).not.toBeInTheDocument());
  },
});
