import { trans } from 'laravel-vue-i18n';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { defineComponent, h, ref, type Component } from 'vue';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import {
  collectionStory,
  emptyFileFolder,
  fileAbilities,
  fileFolders,
  fileRoot,
  fileRows,
  fileRoutes,
  filesIn,
  uploadError,
} from '@/mocks/adminCollectionFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import FileManager from './FileManager.vue';
import { useFileSearch } from './useFileSearch';
import { parentPath } from './utils';

const FileManagerListing = defineComponent({
  props: { folder: { type: String, required: true }, reader: Boolean },
  setup(props) {
    const path = ref(props.folder);
    const manager = ref<InstanceType<typeof FileManager> | null>(null);
    const { results, searching, search, clear } = useFileSearch();

    function openFolder(folder: string) {
      clear();
      path.value = folder;
    }

    return () => h('div', [
      h('div', { class: 'mb-4 flex flex-wrap items-center justify-between gap-3' }, [
        h('h1', { class: 'u-display text-2xl' }, 'Failai'),
        props.reader
          ? null
          : h(Button, {
              variant: 'brand',
              onClick: () => manager.value?.openUpload(),
            }, () => trans('files.ui.upload')),
      ]),
      h(FileManager, {
        ref: manager,
        path: path.value,
        files: filesIn(path.value),
        directories: path.value === fileRoot ? fileFolders : [],
        abilities: fileAbilities(!props.reader),
        initialState: { view: 'cards' },
        searchResults: results.value,
        searching: searching.value,
        onChangeDirectory: openFolder,
        onBack: () => openFolder(parentPath(path.value)),
        onSearch: (query: string, recursive: boolean) => recursive ? void search(query, path.value) : clear(),
      }),
    ]);
  },
});

const states = { results: 'Tinklelis', empty: 'Tuščias aplankas', reader: 'Skaitytojas' };
type State = keyof typeof states;

const meta = preview.type<{ args: { state: State } }>().meta({
  ...collectionStory(FileManagerListing, {
    routeName: 'files.index',
    collection: 'files',
    entity: 'file',
    states,
    initial: 'results',
    query: () => ({}),
    props: state => ({ folder: state === 'empty' ? emptyFileFolder : fileRoot, reader: state === 'reader' }),
    routes: () => fileRoutes,
  }),
  title: 'Admin/Features/Files/File manager',
  component: FileManager as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Grid = meta.story();
export const EmptyFolder = meta.story({ args: { state: 'empty' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });

export const Selection = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    for (const file of fileRows.slice(0, 2)) {
      const checkbox = await canvas.findByRole('checkbox', { name: trans('files.ui.check', { name: file.name }) });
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
    await userEvent.click(await canvas.findByRole('button', { name: trans('files.ui.preview_name', { name: file.name }) }));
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
    const file = new File([new Uint8Array([0xff, 0xd8, 0xff, 0xd9])], 'skaityklos-nuotrauka.jpg', { type: 'image/jpeg' });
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
    await userEvent.click(await within(canvasElement).findByRole('button', { name: new RegExp(`^${file.name}`) }));
    await expect(await screen.findByRole('dialog', { name: file.name })).toBeVisible();
  },
});
