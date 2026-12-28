import preview from '#storybook/preview';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';
import { MailingListMode, MailingListSyncStatus } from '@/Types/enums';

import ShowMailingList from './ShowMailingList.vue';

/**
 * Staff open this admin record to review a mailing list's recipients, sources and message archive.
 * Use the mailing list form to edit its settings.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowMailingList, {
    states: { unmanaged: 'Managed by hand', managed: 'Synced', review: 'Needs review' },
    props: (args, title) => {
      const managed = args.state !== 'unmanaged';

      return {
        mailingList: {
          id: 'list-1',
          address: 'akad.etika@konf.vusa.lt',
          display_name: title('Akademinė etika'),
          description: null,
          mode: managed ? MailingListMode.Managed : MailingListMode.Unmanaged,
          tenant: { id: 1, shortname: 'VU SA' },
          archive_policy: 'private',
          member_count: 50,
          posts_last_year: 12,
          last_post_at: '2026-11-13T10:00:00Z',
          last_synced_at: managed ? '2026-11-30T08:00:00Z' : null,
          last_sync_status: !managed
            ? null
            : args.state === 'review'
              ? MailingListSyncStatus.NeedsReview
              : Object.values(MailingListSyncStatus)[0],
          last_sync_error: null,
          archive_fetched_at: null,
          archive_complete: false,
          archive_imported: 0,
          archive_total: 0,
        },
        sources: [],
        exclusions: [],
        roster: [],
        diff: null,
        messages: { data: [] },
        sourceOptions: null,
        mailmanConfigured: true,
        tenants: [],
        can: { view: true, update: isEditor(args) },
      };
    },
  }),
  title: 'Admin/Institutions/Mailing list',
  component: ShowMailingList,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const ManagedByHand = meta.story();

/** The sync state and when it happened are both readable. */
export const Synced = meta.story({ args: { state: 'managed' } });

export const NeedsReview = meta.story({ args: { state: 'review' } });

export const Reader = meta.story({ args: { access: 'reader' } });
