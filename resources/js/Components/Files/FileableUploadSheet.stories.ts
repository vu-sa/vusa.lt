import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import { overlayStory } from '@/mocks/overlayStory';

import FileableUploadSheet from './FileableUploadSheet.vue';

/** Uploads files to a record and guesses their type from the name. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(FileableUploadSheet, 'Įkelti failus'),
  title: 'Admin/Meetings/File upload',
  component: FileableUploadSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    fileable: { id: 'meeting-1', type: 'Meeting' },
    primaryTypes: ['Protokolai'],
    defaultDate: '2026-10-14',
  },
});

export default meta;

export const Empty = meta.story();

export const WithFiles = meta.story({
  args: {
    initialFiles: [
      new File(['x'], 'MIF tarybos protokolas.pdf', { type: 'application/pdf' }),
      new File(['x'], 'Darbotvarkė.docx'),
    ],
  },
});
