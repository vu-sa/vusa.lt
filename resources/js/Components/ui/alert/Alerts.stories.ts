import { CalendarClock } from '@lucide/vue';

import preview from '#storybook/preview';

import { Alert, AlertDescription, AlertTitle, type AlertVariants } from '.';

const VARIANTS: NonNullable<AlertVariants['variant']>[] = [
  'default',
  'info',
  'attention',
  'success',
  'destructive',
];

/**
 * A message that stays on the page beside what it is about. Its tone brings its icon.
 * Use `Patterns/RecordAlert` on a record page, a toast for the result of an action and FormCallout inside a form panel.
 */
const meta = preview.meta({
  title: 'Admin UI/Actions and status/Alerts',
  component: Alert,
  subcomponents: { AlertTitle, AlertDescription },
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-2xl p-6"><story /></div>' })],
});

export default meta;

export const Playground = meta
  .type<{
    args: {
      variant: NonNullable<AlertVariants['variant']>;
      title: string;
      description: string;
    };
  }>()
  .story({
    argTypes: {
      variant: { control: 'inline-radio', options: VARIANTS },
      title: { control: 'text' },
      description: { control: 'text' },
    },
    args: {
      variant: 'attention',
      title: 'Toks narys jau yra',
      description: 'Peržiūrėk, ar tai ne tas pats žmogus.',
    },
    parameters: { controls: { include: ['variant', 'title', 'description'] } },
    render: (args) => ({
      components: { Alert, AlertDescription, AlertTitle },
      setup: () => ({ args }),
      template: `
        <Alert :variant="args.variant">
          <AlertTitle v-if="args.title">{{ args.title }}</AlertTitle>
          <AlertDescription v-if="args.description">{{ args.description }}</AlertDescription>
        </Alert>
      `,
    }),
  });

export const AllAlerts = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Alert, AlertDescription, AlertTitle },
    setup: () => ({ CalendarClock }),
    template: `
      <div class="grid gap-3">
        <Alert><AlertTitle>Neutralus (default)</AlertTitle><AlertDescription>Posėdis dar neturi darbotvarkės.</AlertDescription></Alert>
        <Alert variant="info"><AlertTitle>Informacija (info)</AlertTitle><AlertDescription>Puslapis bus matomas nuo rytojaus.</AlertDescription></Alert>
        <Alert variant="attention"><AlertTitle>Dėmesio (attention)</AlertTitle><AlertDescription>Trūksta studentų pozicijos.</AlertDescription></Alert>
        <Alert variant="success"><AlertTitle>Pavyko (success)</AlertTitle><AlertDescription>Visi klausimai užpildyti.</AlertDescription></Alert>
        <Alert variant="destructive"><AlertTitle>Klaida (destructive)</AlertTitle><AlertDescription>Failo įkelti nepavyko.</AlertDescription></Alert>
        <Alert variant="info" :icon="CalendarClock"><AlertTitle>Sava ikona</AlertTitle><AlertDescription>Kai ji pasako daugiau nei tono ikona.</AlertDescription></Alert>
        <Alert variant="info" :icon="false"><AlertTitle>Be ikonos</AlertTitle><AlertDescription>Kai pranešimas išdėstomas savaip.</AlertDescription></Alert>
      </div>
    `,
  }),
});

/** The public site keeps square corners. */
export const OnPublicSite = AllAlerts.extend({ globals: { surface: 'public' } });

export const AllAlertsDarkCheck = AllAlerts.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
