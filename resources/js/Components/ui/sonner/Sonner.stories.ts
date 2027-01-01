import { UserCog } from '@lucide/vue';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { onUnmounted } from 'vue';
import { toast } from 'vue-sonner';

import 'vue-sonner/style.css';

import preview from '#storybook/preview';
import { showNotificationToast } from '@/Components/Notifications/notificationToast';
import { Button } from '@/Components/ui/button';
import { usePersistentToast } from '@/Composables/usePersistentToast';
import { inDocsFrame } from '@/mocks/overlayStory';

import Toaster from './Sonner.vue';

type ToastPosition =
  | 'top-left'
  | 'top-center'
  | 'top-right'
  | 'bottom-left'
  | 'bottom-center'
  | 'bottom-right';

interface SonnerStoryArgs {
  position: ToastPosition;
  richColors: boolean;
  closeButton: boolean;
  duration: number;
}

/**
 * Ephemeral action feedback via `vue-sonner`. Toasts report the user's own actions;
 * persistent guidance belongs in an inline band.
 */
const meta = preview.type<{ args: SonnerStoryArgs }>().meta({
  title: 'Admin UI/Shell/Toasts',
  component: Toaster,
  globals: { surface: 'admin' },
  argTypes: {
    position: {
      control: 'select',
      options: [
        'bottom-right',
        'bottom-center',
        'bottom-left',
        'top-right',
        'top-center',
        'top-left',
      ],
    },
    richColors: { control: 'boolean' },
    closeButton: { control: 'boolean' },
    duration: { control: 'number' },
  },
  args: {
    position: 'bottom-right',
    richColors: true,
    closeButton: false,
    duration: 4000,
  },
  parameters: {
    controls: { include: ['position', 'richColors', 'closeButton', 'duration'] },
  },
  render: (args) => ({
    components: { Button, Toaster },
    setup() {
      onUnmounted(() => toast.dismiss());

      const showDefault = () =>
        toast('Pakeitimai paruošti', {
          description: 'Gali tęsti redagavimą arba išsaugoti dabar.',
          duration: args.duration,
        });

      const showSuccess = () =>
        toast.success('Posėdis išsaugotas', {
          duration: args.duration,
        });

      const showInfo = () =>
        toast.info('Darbotvarkė atnaujinta', {
          description: 'Pridėti 2 nauji klausimai.',
          duration: args.duration,
        });

      const showWarning = () =>
        toast.warning('Neišsaugoti pakeitimai', {
          description: 'Prieš išeidamas išsaugok formą.',
          duration: args.duration,
        });

      const showError = () =>
        toast.error('Nepavyko išsaugoti įrašo', {
          description: 'Patikrink ryšį ir bandyk dar kartą.',
          duration: args.duration,
        });

      const showWithAction = () =>
        toast('Įrašas perkeltas į šiukšliadėžę', {
          description: 'Jį gali atkurti per 30 dienų.',
          duration: args.duration,
          action: {
            label: 'Atšaukti',
            onClick: () => toast.success('Įrašas atkurtas'),
          },
        });

      const showLongText = () =>
        toast.info('Pranešimų nustatymai atnaujinti visiems tavo atstovaujamiems padaliniams', {
          description:
            'Priminimai apie artėjančius fakulteto tarybos ir studijų programų komitetų posėdžius nuo šiol bus siunčiami dieną prieš susitikimą ryte į tavo VU el. paštą.',
          duration: args.duration,
        });

      const showRealtimeNotification = () =>
        showNotificationToast(
          {
            id: 'story-realtime',
            type: 'App\\Notifications\\MeetingCreatedNotification',
            data: {
              category: 'meeting',
              modelClass: 'MEETING',
              title: 'Naujas posėdis: Fizikos studijų programos komitetas',
              body: 'Institucijos posėdis vyks 2026-11-05 15:00.',
              url: '/mano/meetings/1',
            },
            created_at: '2026-11-01T10:00:00Z',
            read_at: null,
          },
          { duration: args.duration, navigate: () => undefined },
        );

      const dismissAll = () => toast.dismiss();

      return {
        args,
        showDefault,
        showSuccess,
        showInfo,
        showWarning,
        showError,
        showWithAction,
        showLongText,
        showRealtimeNotification,
        dismissAll,
      };
    },
    template: `
      <div class="flex max-w-2xl flex-col gap-4 p-6">
        <div class="flex flex-wrap gap-2">
          <Button type="button" variant="outline" @click="showDefault">Įprastas</Button>
          <Button type="button" variant="success" @click="showSuccess">Sėkmė</Button>
          <Button type="button" variant="outline" @click="showInfo">Informacija</Button>
          <Button type="button" variant="warning" @click="showWarning">Įspėjimas</Button>
          <Button type="button" variant="destructive-outline" @click="showError">Klaida</Button>
          <Button type="button" variant="outline" @click="showWithAction">Su veiksmu</Button>
          <Button type="button" variant="outline" @click="showLongText">Ilgas tekstas</Button>
          <Button type="button" variant="outline" @click="showRealtimeNotification">Pranešimas</Button>
          <Button type="button" variant="ghost" @click="dismissAll">Išvalyti visus</Button>
        </div>
        <Toaster
          :position="args.position"
          :rich-colors="args.richColors"
          :close-button="args.closeButton"
          :duration="args.duration"
        />
      </div>
    `,
  }),
});

export default meta;

export const Playground = meta.story();

/** Raises a toast with an undo action and confirms it is reachable. */
export const ActionToast = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(within(canvasElement).getByRole('button', { name: 'Su veiksmu' }));
    await waitFor(() => expect(screen.getByText('Įrašas perkeltas į šiukšliadėžę')).toBeVisible());
    await expect(screen.getByRole('button', { name: 'Atšaukti' })).toBeVisible();
  },
});

/** Raises an incoming realtime notification through the shared toast chrome. */
export const RealtimeNotification = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(within(canvasElement).getByRole('button', { name: 'Pranešimas' }));
    await waitFor(() =>
      expect(screen.getByText('Naujas posėdis: Fizikos studijų programos komitetas')).toBeVisible(),
    );
    await expect(screen.getByText('Institucijos posėdis vyks 2026-11-05 15:00.')).toBeVisible();
    await expect(screen.getByRole('button', { name: 'Atidaryti' })).toBeVisible();
  },
});

/** Waits to be closed by hand (`usePersistentToast`). */
export const Persistent = meta.story({
  render: () => ({
    components: { Toaster },
    setup() {
      onUnmounted(() => toast.dismiss());
      usePersistentToast({
        id: 'story-persistent',
        content: () => ({
          title: 'Apsimesti nariu',
          icon: UserCog,
          action: { label: 'Pasirinkti', onClick: () => undefined },
        }),
      });
    },
    template: '<Toaster rich-colors />',
  }),
});
