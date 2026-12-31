import { expect, screen, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';

import ShowType from './ShowType.vue';

/**
 * Staff open this admin record to review an institution or duty type, its linked records and its relationships.
 * Use the type form to change its own details.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowType, {
    states: {
      institutionType: 'Institution type',
      dutyType: 'Duty type',
      empty: 'No linked records',
      archived: 'Archived',
    },
    tabs: ['overview', 'models', 'roles', 'relationships'],
    props: (args, title) => ({
      typeKind: args.state === 'dutyType' ? 'dutyType' : 'institutionType',
      contentType: {
        id: 1,
        title: { lt: title('Taryba'), en: '' },
        description: { lt: '', en: '' },
        slug: 'taryba',
        parent_id: null,
        is_archived: args.state === 'archived',
        archived_at: args.state === 'archived' ? '2026-11-20T10:00:00Z' : null,
      },
      attachedModels:
        args.state === 'dutyType'
          ? [{ id: 'duty-1', name: 'Studentų atstovas', institution: 'VU Senatas' }]
          : args.state === 'empty'
            ? []
            : [{ id: 'institution-1', name: 'VU Senatas' }],
      modelOptions:
        args.state === 'dutyType'
          ? [
              { id: 'duty-1', name: 'Studentų atstovas', institution: 'VU Senatas' },
              { id: 'duty-2', name: 'Studentų atstovas', institution: 'MIF taryba' },
              {
                id: 'duty-3',
                name: 'Studentų atstovas',
                institution: 'TSPMI taryba',
                can_change: false,
              },
            ]
          : [],
      responsibilityGrants:
        args.state === 'dutyType'
          ? [
              {
                id: 'grant-1',
                title: 'Atstovauti studentams savo darinyje',
                description: 'Fiksuoja posėdžius ir darbotvarkės klausimus.',
                href: '/mano/responsibilities/1',
                scope_type: 'own_tenant',
                scope_name: null,
                needs_scope: false,
              },
            ]
          : [],
      responsibleDuties: [],
      typeLinks: [],
      relationKinds: [],
      typeOptions: [],
      can:
        args.state === 'archived'
          ? { update: false, unarchive: isEditor(args), delete: false }
          : {
              update: isEditor(args),
              delete: isEditor(args),
              manageLinks: isEditor(args),
              manageAssignments: ['empty', 'dutyType'].includes(args.state) && isEditor(args),
              manageResponsibilities: false,
            },
    }),
  }),
  title: 'Admin/Types and categories/Type',
  component: ShowType,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const InstitutionType = meta.story();

export const DutyType = meta.story({ args: { state: 'dutyType' } });

export const ChooseDuties = meta.story({
  args: { state: 'dutyType', tab: 'models' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await expect(await canvas.findByText('VU Senatas')).toBeVisible();
    await userEvent.click(canvas.getByRole('button', { name: 'Tvarkyti susietus įrašus' }));
    const sheet = within(await screen.findByRole('dialog', { name: 'Susieti įrašai' }));
    await expect(sheet.getByRole('checkbox', { name: /VU Senatas/ })).toBeChecked();
    await userEvent.type(sheet.getByRole('searchbox'), 'mif');
    await expect(sheet.getByRole('checkbox', { name: /MIF taryba/ })).not.toBeChecked();
    await expect(sheet.queryByText('VU Senatas')).not.toBeInTheDocument();
  },
});

export const Reader = meta.story({ args: { access: 'reader' } });

export const EmptyLinkedRecords = meta.story({
  args: { state: 'empty', tab: 'models' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Tvarkyti susietus įrašus' }));
    await expect(await screen.findByRole('dialog', { name: 'Susieti įrašai' })).toBeVisible();
  },
});

export const Archived = meta.story({
  args: { state: 'archived' },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await expect(await canvas.findByRole('button', { name: 'Grąžinti iš archyvo' })).toBeVisible();
    await expect(canvas.queryByRole('button', { name: 'Redaguoti' })).not.toBeInTheDocument();
  },
});
