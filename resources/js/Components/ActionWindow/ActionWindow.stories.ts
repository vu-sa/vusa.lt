import { CalendarDays, CalendarSearch, History, Landmark } from '@lucide/vue';
import type { Decorator } from '@storybook/vue3-vite';
import { useArgs } from 'storybook/preview-api';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { createActionWindowProvider } from '@/Composables/useActionWindow';
import type { StatusRole } from '@/Constants/statuses';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { openOverlay } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { withPageProps } from '@/mocks/withPageProps';
import { ModelEnum } from '@/Types/enums';

import ActionChoiceButton from './ActionChoiceButton.vue';
import ActionChoiceList from './ActionChoiceList.vue';
import ActionWindow from './ActionWindow.vue';
import ActionWindowHeader from './ActionWindowHeader.vue';
import ActionWindowPrimaryButton from './ActionWindowPrimaryButton.vue';
import ActionWindowScreen from './ActionWindowScreen.vue';
import ReviewRow from './ReviewRow.vue';

/** The dialog's own frame around a screen, so several fit on one Docs page. `Open` shows the real window. */
const inWindow =
  (step: number): Decorator =>
  () => ({
    components: { ActionWindowHeader },
    setup: () => ({
      step,
      identity: { entity: ModelEnum.MEETING, label: 'action_window.flows.new_meeting' },
    }),
    template: `
    <div class="flex h-[560px] w-[560px] max-w-full flex-col overflow-hidden rounded-md border border-border bg-popover text-popover-foreground">
      <ActionWindowHeader :identity :progress="{ step, total: 6 }" :can-go-back="step > 1" />
      <story />
    </div>`,
  });

/** Guided creation flow (`+ Sukurti` → ActionWindow) screens, choice lists, and review step. */
const meta = preview.meta({
  title: 'Admin UI/Action window/Screens',
  component: ActionWindowScreen,
  subcomponents: {
    ActionWindow,
    ActionWindowHeader,
    ActionChoiceList,
    ActionChoiceButton,
    ActionWindowPrimaryButton,
    ReviewRow,
  },
  globals: { surface: 'admin' },
  parameters: { layout: 'centered' },
});

export default meta;

/** Today and yesterday lead, followed by the institution's usual slot and a custom date picker. */
export const WhenPresets = meta.story({
  decorators: [inWindow(3)],
  render: () => ({
    components: { ActionChoiceButton, ActionChoiceList, ActionWindowScreen },
    setup: () => ({ CalendarDays, CalendarSearch, History }),
    template: `
      <ActionWindowScreen title="Kada vyko ar vyks posėdis?" subtitle="Šiandien, vakar arba pagal tai, kada ši institucija posėdžiaudavo iki šiol.">
        <ActionChoiceList>
          <ActionChoiceButton title="Šiandien" description="šeštadienis, rugsėjo 19" :icon="CalendarDays" />
          <ActionChoiceButton title="Vakar" description="penktadienis, rugsėjo 18" :icon="History" />
          <ActionChoiceButton title="antradienis, rugsėjo 22, 18:30" description="Artimiausias įprastas laikas" :icon="CalendarDays" />
          <ActionChoiceButton title="Pasirinkti kitą datą…" :icon="CalendarSearch" />
        </ActionChoiceList>
      </ActionWindowScreen>`,
  }),
});

/** Status roles colour the icon tile; the ordinary state stays plain. */
export const InstitutionPicker = meta.story({
  decorators: [inWindow(1)],
  render: () => ({
    components: { ActionChoiceButton, ActionChoiceList, ActionWindowScreen },
    setup: () => ({ Landmark }),
    template: `
      <ActionWindowScreen title="Kuriai institucijai?" subtitle="Rodomos institucijos, kuriose eini pareigas.">
        <ActionChoiceList>
          <ActionChoiceButton title="VU MIF studentų atstovybė" description="Paskutinis posėdis 2026 m. gegužės 4 d." :icon="Landmark" tone="danger" />
          <ActionChoiceButton title="VU TSPMI studentų atstovybė" description="Posėdis rugsėjo 24 d." :icon="Landmark" tone="info" />
          <ActionChoiceButton title="VU FLF studentų atstovybė" description="Paskutinis posėdis 2026 m. rugsėjo 2 d." :icon="Landmark" />
        </ActionChoiceList>
      </ActionWindowScreen>`,
  }),
});

export const Review = meta.story({
  decorators: [inWindow(5)],
  render: () => ({
    components: { ActionWindowPrimaryButton, ActionWindowScreen, ReviewRow },
    template: `
      <ActionWindowScreen title="Ar viskas gerai?" subtitle="Paspausk ant eilutės, jei nori ką nors pakeisti.">
        <dl class="divide-y divide-border border-y border-border">
          <ReviewRow label="Institucija" value="VU MIF studentų atstovybė" />
          <ReviewRow label="Tipas" value="Gyvas posėdis" />
          <ReviewRow label="Laikas" value="penktadienis, rugsėjo 18, 18:00" />
          <ReviewRow label="Darbotvarkė" value="3 klausimai" />
        </dl>
        <template #footer>
          <ActionWindowPrimaryButton>Fiksuoti posėdį</ActionWindowPrimaryButton>
        </template>
      </ActionWindowScreen>`,
  }),
});

const createActions = [
  {
    key: 'new_meeting',
    label: 'shell.actions.new_meeting.title',
    description: null,
    entityType: null,
    target: { kind: 'screen', screen: 'meeting.institution' },
  },
  {
    key: 'no_meeting',
    label: 'shell.actions.no_meeting.title',
    description: null,
    entityType: null,
    target: { kind: 'screen', screen: 'checkin.institution' },
  },
  {
    key: 'new_problem',
    label: 'shell.actions.new_problem.title',
    description: null,
    entityType: null,
    target: { kind: 'route', routeName: 'problems.create' },
  },
  {
    key: 'new_reservation',
    label: 'shell.actions.new_reservation.title',
    description: null,
    entityType: null,
    target: { kind: 'route', routeName: 'reservations.create' },
  },
];

/** The real window: a dialog on desktop, a bottom sheet on a phone. */
export const Open = meta.story({
  decorators: [
    withPageProps({
      ...defaultPageProps(),
      adminNavigation: {
        workspaces: [
          {
            key: 'atstovavimas',
            label: '',
            description: '',
            sections: [],
            menu: [],
            createActions,
          },
        ],
      },
    }),
  ],
  render: () => ({
    components: { ActionWindow, Button },
    setup: () => ({ actionWindow: createActionWindowProvider() }),
    template: `
      <Button variant="outline" data-testid="overlay-trigger" @click="actionWindow.open()">Veiksmai</Button>
      <ActionWindow />`,
  }),
  play: openOverlay,
});

export const OpenPhone = Open.extend({ ...phoneStory });

export const ReviewDarkCheck = Review.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});

/** Live screen and choice controls; click the first choice to toggle `selected`. */
export const Playground = meta
  .type<{
    args: {
      title: string;
      subtitle: string;
      centered: boolean;
      tone: StatusRole;
      indicator: 'chevron' | 'check';
      selected: boolean;
      disabled: boolean;
    };
  }>()
  .story({
    decorators: [inWindow(2)],
    argTypes: {
      title: { control: 'text' },
      subtitle: { control: 'text' },
      centered: { control: 'boolean' },
      tone: {
        control: 'select',
        options: ['neutral', 'info', 'progress', 'attention', 'success', 'danger'],
      },
      indicator: { control: 'inline-radio', options: ['chevron', 'check'] },
      selected: { control: 'boolean' },
      disabled: { control: 'boolean' },
    },
    args: {
      title: 'Kuriai institucijai?',
      subtitle: 'Rodomos institucijos, kuriose eini pareigas.',
      centered: false,
      tone: 'info',
      indicator: 'check',
      selected: true,
      disabled: false,
    },
    parameters: {
      controls: {
        include: ['title', 'subtitle', 'centered', 'tone', 'indicator', 'selected', 'disabled'],
      },
    },
    render: (args) => {
      const [, updateArgs] = useArgs();

      return {
        components: { ActionChoiceButton, ActionChoiceList, ActionWindowScreen },
        setup() {
          function toggleSelected(): void {
            const selected = !args.selected;
            args.selected = selected;
            updateArgs({ selected });
          }

          return { args, Landmark, toggleSelected };
        },
        template: `
        <ActionWindowScreen
          :title="args.title"
          :subtitle="args.subtitle || undefined"
          :centered="args.centered"
        >
          <ActionChoiceList>
            <ActionChoiceButton
              title="VU MIF studentų atstovybė"
              description="Artimiausias posėdis rugsėjo 24 d."
              :icon="Landmark"
              :tone="args.tone"
              :indicator="args.indicator"
              :selected="args.selected"
              :disabled="args.disabled"
              @click="toggleSelected"
            />
            <ActionChoiceButton
              title="VU FLF studentų atstovybė"
              description="Paskutinis posėdis 2026 m. rugsėjo 2 d."
              :icon="Landmark"
              :indicator="args.indicator"
            />
          </ActionChoiceList>
        </ActionWindowScreen>
      `,
      };
    },
  });
