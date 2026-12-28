import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';

import EditDocumentSettings from './EditDocumentSettings.vue';

/** Highlighted document types and recommended documents. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Settings/Documents',
  component: EditDocumentSettings,
  globals: { surface: 'admin' },
  argTypes: {
    selected_content_types: { control: false },
    recommendations: { control: false },
    selected_documents: { control: false },
  },
  args: {
    canEdit: true,
    selected_content_types: ['Įstatai'],
    available_content_types: ['Įstatai', 'Nutarimai', 'Protokolai'],
    recommendations: [
      {
        document_id: '1',
        phrases: ['stipendija', 'parama'],
        enabled: true,
        show_without_query: true,
      },
    ],
    selected_documents: [{ id: '1', title: 'Stipendijų skyrimo tvarka', is_active: true }],
  },
});

export default meta;

export const Default = meta.story();

export const ReadOnly = meta.story({ args: { canEdit: false } });
