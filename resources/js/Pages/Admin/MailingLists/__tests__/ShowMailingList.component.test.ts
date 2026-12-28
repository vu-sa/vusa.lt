import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import RecordFactStrip from '@/Components/Patterns/RecordFactStrip.vue';
import type { MailingListDiffPayload } from '@/Features/Admin/MailingLists/types';
import ShowMailingList from '@/Pages/Admin/MailingLists/ShowMailingList.vue';
import { commonStubs } from '@/tests/stubs';
import { MailingListMode, MailingListSyncStatus } from '@/Types/enums';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const diff: MailingListDiffPayload = {
  add: [],
  remove: [{ email: 'old@vusa.lt', display_name: null }],
  needs_review: true,
  preview_token: 'review-1',
};

function mountPage(
  preview?: MailingListDiffPayload,
  can: { view?: boolean; update: boolean } = { update: true },
) {
  return mount(ShowMailingList, {
    props: {
      mailingList: {
        id: 'list-1',
        address: 'test@konf.vusa.lt',
        display_name: 'Test',
        description: null,
        mode: MailingListMode.Unmanaged,
        tenant: { id: 1, shortname: 'VU SA' },
        archive_policy: 'private',
        member_count: 1,
        posts_last_year: null,
        last_post_at: null,
        last_synced_at: null,
        last_sync_status: null,
        last_sync_error: null,
        archive_fetched_at: null,
        archive_complete: false,
        archive_imported: 0,
        archive_total: 0,
      },
      sources: [],
      exclusions: [],
      can,
      tenants: [],
      mailmanConfigured: true,
      diff: preview,
    },
    global: {
      stubs: {
        ...commonStubs,
        RecordPage: {
          name: 'RecordPage',
          props: [
            'primaryAction',
            'overflowActions',
            'sections',
            'historySubject',
            'facts',
            'factsDensity',
          ],
          emits: ['action'],
          template: `<div><button v-if="primaryAction" data-testid="primary" :data-action="primaryAction.key" @click="$emit('action', primaryAction.key)">{{ primaryAction.label }}</button></div>`,
        },
        MailingListSheetForm: {
          name: 'MailingListSheetForm',
          props: ['open'],
          template: '<div />',
        },
        ConfirmDialog: {
          props: ['open', 'description'],
          emits: ['confirm', 'update:open'],
          template: `<div v-if="open" data-testid="review"><p>{{ description }}</p><button data-testid="confirm" @click="$emit('confirm')">Confirm</button></div>`,
        },
      },
    },
  });
}

beforeEach(() => vi.clearAllMocks());

describe('mailing list review', () => {
  it('keeps recipient counts in the tab and puts sync state and time in one compact fact', async () => {
    const wrapper = mountPage();
    await wrapper.setProps({
      mailingList: {
        ...wrapper.props('mailingList'),
        mode: MailingListMode.Managed,
        last_sync_status: MailingListSyncStatus.Synced,
        last_synced_at: '2026-10-01T10:00:00+03:00',
      },
    });
    const page = wrapper.getComponent({ name: 'RecordPage' });
    const strip = mount(RecordFactStrip, {
      props: { facts: page.props('facts'), density: page.props('factsDensity') },
    });

    expect(strip.find('[data-fact="members"]').exists()).toBe(false);
    expect(page.props('sections')).toContainEqual(
      expect.objectContaining({ value: 'gavejai', count: 1 }),
    );
    const sync = strip.get('[data-fact="synced"]');
    expect(sync.attributes('data-status-role')).toBe('success');
    expect(sync.get('dd').text()).toContain('·');
    expect(sync.find('[data-slot="fact-value"]').exists()).toBe(false);
  });

  it.each([undefined, { error: 'Unavailable' }])(
    'requests a preview before offering activation',
    async (preview) => {
      const wrapper = mountPage(preview);
      expect(wrapper.find('[data-testid="primary"]').attributes('data-action')).toBe('preview');
      await wrapper.find('[data-testid="primary"]').trigger('click');
      expect(wrapper.find('[data-testid="review"]').exists()).toBe(false);
      expect(router.reload).toHaveBeenCalledWith(expect.objectContaining({ only: ['diff'] }));
      expect(router.patch).not.toHaveBeenCalled();
    },
  );

  it('requires confirmation and submits the reviewed token only once while pending', async () => {
    const wrapper = mountPage(diff);
    await wrapper.find('[data-testid="primary"]').trigger('click');
    expect(router.patch).not.toHaveBeenCalled();
    expect(wrapper.find('[data-testid="review"]').exists()).toBe(true);
    await wrapper.find('[data-testid="confirm"]').trigger('click');
    await wrapper.find('[data-testid="confirm"]').trigger('click');
    expect(router.patch).toHaveBeenCalledTimes(1);
    expect(router.patch).toHaveBeenCalledWith(
      expect.any(String),
      { mode: 'managed', preview_token: 'review-1' },
      expect.objectContaining({ preserveScroll: true, except: ['messages'] }),
    );
  });

  it('closes an approval when the preview changes', async () => {
    const wrapper = mountPage(diff);
    await wrapper.find('[data-testid="primary"]').trigger('click');
    await wrapper.setProps({ diff: { ...diff, preview_token: 'review-2' } });
    expect(wrapper.find('[data-testid="review"]').exists()).toBe(false);
    expect(router.patch).not.toHaveBeenCalled();
  });

  it('hides management actions, roster sections and history from an archive-only subscriber', () => {
    const wrapper = mountPage(diff, { view: false, update: false });
    expect(wrapper.find('[data-testid="primary"]').exists()).toBe(false);
    const recordPage = wrapper.findComponent({ name: 'RecordPage' });
    expect(recordPage.props('sections')).toEqual([expect.objectContaining({ value: 'archyvas' })]);
    expect(recordPage.props('historySubject')).toBeUndefined();
  });
});

it.each([true, false])(
  'opens the mailing list edit sheet from its collection link only when allowed (%s)',
  async (allowed) => {
    window.history.replaceState({}, '', '/mano/mailingLists/list-1?action=edit');
    const wrapper = mountPage(undefined, { update: allowed });
    await wrapper.vm.$nextTick();
    expect(wrapper.findComponent({ name: 'MailingListSheetForm' }).props('open')).toBe(allowed);
    if (allowed) expect(new URLSearchParams(window.location.search).has('action')).toBe(false);
    wrapper.unmount();
    window.history.replaceState({}, '', '/');
  },
);

describe('mailing list archive', () => {
  it('says when older messages could not be loaded and lets the same button retry', async () => {
    const fetchNext = vi.fn();
    const wrapper = mount(ShowMailingList, {
      props: mountPage().props() as never,
      global: {
        stubs: {
          ...commonStubs,
          RecordPage: { template: '<div><slot name="archyvas" /></div>' },
          MailingListSheetForm: true,
          MailingListArchive: true,
          ConfirmDialog: true,
          Deferred: { template: '<div><slot /></div>' },
          InfiniteScroll: {
            setup: () => ({ fetchNext }),
            template:
              '<div><slot name="next" :loading="false" :has-more="true" :failed="true" :fetch="fetchNext" /></div>',
          },
        },
      },
    });

    expect(wrapper.get('[role="alert"]').text()).toBeTruthy();
    await wrapper.get('button').trigger('click');
    expect(fetchNext).toHaveBeenCalledOnce();
  });
});
