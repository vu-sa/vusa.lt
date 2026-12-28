import { Clock, FileText, Shapes, Upload } from '@lucide/vue';
import { fn } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { problemStatuses } from '@/Constants/statusIcons';

import RecordAlert from './RecordAlert.vue';
import RecordNextActions from './RecordNextActions.vue';
import RecordStatusMenu from './RecordStatusMenu.vue';

interface RecordHeaderArgs {
  tone: 'neutral' | 'attention' | 'danger';
  title: string;
  additions: number;
  editable: boolean;
  pending: boolean;
}

/**
 * Use these record header parts for a contextual alert, a next action or an editable status.
 * Use StatusBadge when the status is only for reading.
 */
const meta = preview.type<{ args: RecordHeaderArgs }>().meta({
  title: 'Admin UI/Record parts/Record header',
  component: RecordAlert,
  subcomponents: { RecordNextActions, RecordStatusMenu },
  globals: { surface: 'admin' },
  args: {
    tone: 'attention',
    title: 'Yra negrąžintas daiktas',
    additions: 3,
    editable: true,
    pending: false,
  },
  argTypes: {
    tone: { control: 'inline-radio', options: ['neutral', 'attention', 'danger'] },
    additions: { control: { type: 'range', min: 0, max: 3 } },
  },
});

export default meta;

export const Alert = meta.story({
  parameters: { controls: { include: ['tone', 'title'] } },
  render: (args) => ({
    components: { RecordAlert },
    setup: () => ({ args }),
    template:
      '<div class="bg-background p-6"><RecordAlert :tone="args.tone" :title="args.title">Rezervuoti tai netrukdo.</RecordAlert></div>',
  }),
});

/** Needed steps stay named; optional additions share one menu once there are two. */
export const Actions = meta.story({
  parameters: { controls: { include: ['additions'] } },
  render: (args) => ({
    components: { RecordNextActions },
    setup() {
      const actions = [{ key: 'upload', label: 'Įkelti protokolą', icon: Upload, run: fn() }];
      const fill = [
        { key: 'time', label: 'Pridėti laiką', icon: Clock, run: fn() },
        { key: 'description', label: 'Pridėti aprašymą', icon: FileText, run: fn() },
        { key: 'position', label: 'Įrašyti studentų poziciją', run: fn() },
      ];

      return { args, actions, fill };
    },
    template:
      '<div class="flex flex-wrap gap-2 bg-background p-6"><RecordNextActions :actions :fill="fill.slice(0, args.additions)" /></div>',
  }),
});

/** The agenda item's row under the facts: everything named, and the blocking step asks for attention. */
export const ActionStrip = meta.story({
  parameters: { controls: { include: ['additions'] } },
  render: (args) => ({
    components: { RecordNextActions },
    setup() {
      const actions = [
        { key: 'type', label: 'Pasirinkti tipą', icon: Shapes, attention: true, run: fn() },
      ];
      const fill = [
        { key: 'time', label: 'Pridėti laiką', icon: Clock, run: fn() },
        { key: 'description', label: 'Pridėti aprašymą', icon: FileText, run: fn() },
        { key: 'position', label: 'Įrašyti studentų poziciją', run: fn() },
      ];

      return { args, actions, fill };
    },
    template:
      '<div class="bg-background p-6"><RecordNextActions layout="strip" :actions :fill="fill.slice(0, args.additions)" /></div>',
  }),
});

export const StatusMenu = meta.story({
  parameters: { controls: { include: ['editable', 'pending'] } },
  render: (args) => ({
    components: { RecordStatusMenu },
    setup() {
      const value = ref('open');
      const options = (['open', 'in_progress', 'resolved'] as const).map((value) => ({
        value,
        status: problemStatuses[value],
      }));

      return { args, value, options };
    },
    template:
      '<div class="min-h-64 bg-background p-6"><RecordStatusMenu label="Būsena" :value :options :editable="args.editable" :pending="args.pending" @change="value = $event" /></div>',
  }),
});
