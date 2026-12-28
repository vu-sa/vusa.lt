import { trans } from 'laravel-vue-i18n';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { defineComponent, h, onBeforeUnmount, ref, type Component } from 'vue';

import preview from '#storybook/preview';
import {
  collectionStory,
  emptyFileFolder,
  fileAbilities,
  fileFolders,
  fileRoot,
  fileRows,
  fileRoutes,
  filesIn,
  manyFileFolders,
  manyFileRows,
  uploadError,
} from '@/mocks/adminCollectionFixtures';
import { router } from '@/mocks/inertia.storybook';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import FilesIndex from '@/Pages/Admin/Files/Index.vue';

const FilesPage = defineComponent({
  props: {
    folder: { type: String, required: true },
    reader: Boolean,
    pending: Boolean,
    table: Boolean,
    manyFolders: Boolean,
    manyFiles: Boolean,
  },
  setup(props) {
    const path = ref(props.folder);
    const originalGet = router.get;
    if (props.table) localStorage.setItem('fileManager-view', 'table');

    router.get = async (url, data, options) => {
      if (!url.includes('/mock/files.index')) return originalGet(url, data, options);
      if (props.pending) return;

      const next = data as { path: string };
      const visit = options as { onFinish: () => void };
      path.value = next.path;
      visit.onFinish();
    };

    onBeforeUnmount(() => {
      router.get = originalGet;
    });

    return () =>
      h(FilesIndex, {
        path: path.value,
        files: props.manyFiles && path.value === fileRoot ? manyFileRows : filesIn(path.value),
        directories:
          path.value === fileRoot ? (props.manyFolders ? manyFileFolders : fileFolders) : [],
        abilities: fileAbilities(!props.reader),
      });
  },
});

const states = {
  results: 'Tinklelis',
  table: 'Lentelė',
  loading: 'Įkeliamas aplankas',
  empty: 'Tuščias aplankas',
  reader: 'Skaitytojas',
  manyFolders: 'Daug aplankų',
  manyFiles: 'Daug failų',
};
type State = keyof typeof states;

/**
 * Staff use this admin page to browse and manage shared files in grid or table view.
 * Use FileSelector when a form only needs someone to choose a file.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(FilesPage, {
    routeName: 'files.index',
    collection: 'files',
    entity: 'file',
    states,
    initial: 'results',
    query: () => ({}),
    props: (state) => ({
      folder: state === 'empty' ? emptyFileFolder : fileRoot,
      reader: state === 'reader',
      pending: state === 'loading',
      table: state === 'table',
      manyFolders: state === 'manyFolders',
      manyFiles: state === 'manyFiles',
    }),
    routes: () => fileRoutes,
  }),
  title: 'Admin/Files/File manager',
  component: FilesIndex as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Grid = meta.story();
export const Table = meta.story({ args: { state: 'table' } });
export const Loading = meta.story({
  args: { state: 'loading' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: /^Susitikimai\b/ }));
    await expect(await canvas.findByTestId('file-grid-skeleton')).toBeVisible();
  },
});
export const EmptyFolder = meta.story({ args: { state: 'empty' } });
export const Reader = meta.story({ args: { state: 'reader' } });
/** The shared root holds a folder per unit: a scrolling tree on wide screens, the first six on a phone. */
export const ManyFolders = meta.story({ args: { state: 'manyFolders' } });
/** Mixed types, past the first page of 50. */
export const ManyFiles = meta.story({ args: { state: 'manyFiles' } });
export const Phone = meta.story({ ...phoneStory });

export const Selection = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    for (const file of fileRows.slice(0, 2)) {
      const checkbox = await canvas.findByRole('checkbox', {
        name: trans('files.ui.check', { name: file.name }),
      });
      await userEvent.click(checkbox);
    }
    const bar = await canvas.findByRole('region', { name: trans('files.ui.checked') });
    await expect(bar).toHaveTextContent('2');
  },
});

export const Preview = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const file = fileRows[0]!;
    await userEvent.hover(await canvas.findByRole('button', { name: new RegExp(`^${file.name}`) }));
    await userEvent.click(
      await canvas.findByRole('button', {
        name: trans('files.ui.preview_name', { name: file.name }),
      }),
    );
    const dialog = within(await screen.findByRole('dialog'));
    const picture = await dialog.findByRole('img', { name: file.name });
    await waitFor(() => expect(picture).toBeVisible());
  },
});

export const UploadFailure = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: trans('files.ui.upload') }));
    const input = await waitFor(() => {
      const field = canvasElement.querySelector<HTMLInputElement>('input[type="file"]');
      if (!field?.accept.includes('.jpg')) throw new Error('Failų įkėlimo laukas dar neparuoštas.');
      return field;
    });
    const file = new File([new Uint8Array([0xff, 0xd8, 0xff, 0xd9])], 'skaityklos-nuotrauka.jpg', {
      type: 'image/jpeg',
    });
    await userEvent.upload(input, file);
    await userEvent.click(await canvas.findByRole('button', { name: 'Įkelti' }));
    const message = await screen.findByText(uploadError);
    await waitFor(() => expect(message).toBeVisible());
  },
});

export const Properties = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const file = fileRows[2]!;
    await userEvent.click(
      await within(canvasElement).findByRole('button', { name: new RegExp(`^${file.name}`) }),
    );
    await expect(await screen.findByRole('dialog', { name: file.name })).toBeVisible();
  },
});
