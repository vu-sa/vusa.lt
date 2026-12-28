import { trans } from 'laravel-vue-i18n';
import { expect, screen, userEvent, within } from 'storybook/test';
import { defineComponent, h, ref, type Component } from 'vue';

import preview from '#storybook/preview';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import {
  fileFolders,
  fileRoutes,
  fileRows,
  localFileThumbnails,
  resetCollectionState,
} from '@/mocks/adminCollectionFixtures';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import FileSelector from './FileSelector.vue';

const SelectorOverlay = defineComponent({
  inheritAttrs: false,
  props: { open: Boolean },
  emits: ['update:open'],
  setup(props, { emit, attrs }) {
    resetCollectionState('files')({});
    localFileThumbnails();
    const selected = ref('');
    const setOpen = (open: boolean) => emit('update:open', open);
    return () =>
      h('div', [
        h(
          Dialog,
          { open: props.open, 'onUpdate:open': setOpen },
          {
            default: () =>
              h(
                DialogContent,
                { class: 'max-h-[85dvh] overflow-auto sm:max-w-3xl' },
                {
                  default: () => [
                    h(
                      DialogHeader,
                      {},
                      {
                        default: () => [
                          h(DialogTitle, {}, () => 'Pasirink failą'),
                          h(
                            DialogDescription,
                            {},
                            () => 'Atverk aplanką ir pasirink failą, kurį nori pridėti.',
                          ),
                        ],
                      },
                    ),
                    h(FileSelector, {
                      ...attrs,
                      onSubmit: (path: string) => {
                        selected.value = path.split('/').at(-1) ?? '';
                        setOpen(false);
                      },
                    }),
                  ],
                },
              ),
          },
        ),
        selected.value
          ? h('p', { role: 'status', class: 'mt-3 text-sm' }, `Pasirinkai ${selected.value}`)
          : null,
      ]);
  },
});

/**
 * Use this browser to choose a file for a form.
 * Open the file manager page for maintenance tasks such as organizing files into folders.
 */
const meta = preview.meta({
  ...overlayStory(SelectorOverlay, 'Rinktis failą'),
  title: 'Admin/Files/File selector',
  component: FileSelector as Component,
  globals: { surface: 'admin' },
  decorators: [formStage({ apiRoutes: fileRoutes })],
  parameters: { controls: { include: [] }, docs: { story: { inline: false, height: '240px' } } },
});

export default meta;

export const Browse = meta.story({
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const dialog = within(await screen.findByRole('dialog'));
    await userEvent.click(
      await dialog.findByRole('button', { name: new RegExp(`^${fileRows[0]!.name}`) }),
    );
    const status = await within(context.canvasElement).findByRole('status');
    await expect(status).toHaveTextContent(`Pasirinkai ${fileRows[0]!.name}`);
  },
});

export const ImagesOnly = meta.story({
  args: { uploadAccept: '.jpg', uploadExtensions: ['jpg'] },
  play: openOverlay,
});

export const Loading = meta.story({
  parameters: { apiRoutes: { '/mock/api.v1.admin.files.index': 'pending' } },
  play: openOverlay,
});

export const EmptyFolder = meta.story({
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    const dialog = within(await screen.findByRole('dialog'));
    await userEvent.click(
      await dialog.findByRole('button', { name: new RegExp(`^${fileFolders[1]!.name}`) }),
    );
    await expect(await dialog.findByText(trans('files.ui.empty_folder'))).toBeVisible();
  },
});

export const Phone = meta.story({ ...phoneStory, play: openOverlay });
