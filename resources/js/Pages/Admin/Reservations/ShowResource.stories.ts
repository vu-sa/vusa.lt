import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { at, reservationRecord } from '@/Components/Reservations/reservationStoryFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';

import ShowResource from './ShowResource.vue';

const { decisionTarget: loan } = reservationRecord(
  {
    name: 'Studentų konferencija',
    period: [at(-1, 9), at(2, 17)],
    items: [{ name: 'Projektorius', state: 'lent', quantity: 2 }],
  },
  'manager',
);
const { id, name, profile_photo_path } = loan.users[0]!;
const requester = { id, name, profile_photo_path };

const projectorPhoto = '/images/placeholders/projector.webp';

/**
 * Borrowers and equipment managers open this admin record to check availability, current loans and upcoming bookings for one resource.
 * Use the equipment catalogue to compare resources.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowResource, {
    states: {
      available: 'Available',
      with_photo: 'With photo',
      all_out: 'All out',
      not_reservable: 'Not reservable',
      overdue: 'Overdue loan',
      managed_loan: 'Manage a current loan',
      archived: 'Archived',
    },
    props: (args, title) => ({
      resource: {
        id: 'resource-1',
        name: title('Projektorius'),
        description: null,
        location: 'Universiteto g. 3, Observatorijos kiemelis, Vilnius',
        identifier: 'PR-12',
        capacity: 4,
        is_reservable: args.state !== 'not_reservable',
        is_archived: args.state === 'archived',
        archived_at: args.state === 'archived' ? '2026-11-20T10:00:00Z' : null,
        tenant: { id: 1, shortname: 'VU SA' },
        category: 'Technika',
        images: args.state === 'with_photo' ? [projectorPhoto] : [],
      },
      availableNow: args.state === 'all_out' ? 0 : 3,
      currentLoans:
        args.state === 'overdue'
          ? [
              {
                id: 1,
                reservation_id: null,
                name: null,
                href: null,
                quantity: 1,
                state: 'lent',
                start_time: Date.now() - 9e8,
                end_time: Date.now() - 2e8,
                overdue: true,
              },
            ]
          : args.state === 'managed_loan'
            ? [
                {
                  id: 2,
                  reservation_id: loan.id,
                  name: loan.name,
                  href: '#',
                  quantity: 2,
                  state: 'lent',
                  start_time: Date.parse(loan.start_time),
                  end_time: Date.parse(loan.end_time),
                  overdue: false,
                  reservation: { ...loan, users: [requester] },
                },
              ]
            : [],
      upcoming: [],
      managers: [],
      history: [],
      reservationCart: null,
      can:
        args.state === 'archived'
          ? { update: false, unarchive: isEditor(args), delete: false, reserve: false }
          : {
              update: isEditor(args),
              unarchive: false,
              delete: isEditor(args),
              reserve: args.state !== 'not_reservable',
            },
    }),
  }),
  title: 'Admin/Resources/Resource',
  component: ShowResource,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const Available = meta.story();

export const WithPhoto = meta.story({ args: { state: 'with_photo' } });

export const AllOut = meta.story({ args: { state: 'all_out' } });

export const NotReservable = meta.story({ args: { state: 'not_reservable' } });

export const OverdueLoan = meta.story({ args: { state: 'overdue' } });

export const ManagedLoan = meta.story({
  args: { state: 'managed_loan' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const loans = await within(canvasElement).findByTestId('resource-current-loans');
    await expect(within(loans).getByRole('link', { name: 'Studentų konferencija' })).toBeVisible();
    await userEvent.click(within(loans).getByRole('button', { name: 'Grąžinta' }));
    await waitFor(() => expect(screen.getByRole('dialog')).toBeVisible());
  },
});

export const Archived = meta.story({
  tags: ['variant'],
  args: { state: 'archived' },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await expect(await canvas.findByRole('button', { name: 'Grąžinti iš archyvo' })).toBeVisible();
    await expect(
      canvas.queryByRole('tab', { name: /Užimtumas|Prieinamumas/ }),
    ).not.toBeInTheDocument();
  },
});
