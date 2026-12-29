import { usePage } from '@inertiajs/vue3';
import { mount, flushPromises } from '@vue/test-utils';
import { describe, it, expect, beforeEach, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import MeetingReviewScreen from '@/Components/ActionWindow/screens/MeetingReviewScreen.vue';
import {
  createActionWindowProvider,
  type ActionWindowCalendarEventRef,
  type ActionWindowContext,
  type ActionWindowInstitutionRef,
} from '@/Composables/useActionWindow';
import { apiRequest } from '@/Composables/useApi';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({ apiRequest: vi.fn() }));

const apiInstitutions: unknown[] = [];

vi.mock('@/Composables/useActionWindowData', () => ({
  useActionWindowData: () => ({
    institutions: { value: apiInstitutions },
    meetings: { value: [] },
    isLoading: { value: false },
    error: { value: null },
    load: vi.fn(),
  }),
  invalidateActionWindowData: vi.fn(),
}));

/**
 * Only VU SA's own bodies are announced in the public calendar. The server refuses the
 * rest, but a checkbox that always fails is worse than no checkbox — so the review must
 * not offer it, whether the scope came from the caller or from the window's own fetch.
 */
const mountReview = (
  institution: ActionWindowInstitutionRef,
  calendarEvent?: ActionWindowCalendarEventRef,
) => {
  vi.mocked(usePage).mockReturnValue(createMockPage());

  let window!: ActionWindowContext;

  const wrapper = mount(
    defineComponent({
      setup() {
        window = createActionWindowProvider();
        window.open({ flow: 'meeting.create', institution, calendarEvent });
        return () => h(MeetingReviewScreen);
      },
    }),
    { global: { stubs: { ...commonStubs } } },
  );

  return { wrapper, window };
};

const announceCheckbox = (wrapper: ReturnType<typeof mount>) =>
  wrapper.find('[data-slot="checkbox"], button[role="checkbox"]');

describe('MeetingReviewScreen.vue', () => {
  beforeEach(() => {
    apiInstitutions.length = 0;
    vi.mocked(usePage).mockReset();
    vi.mocked(apiRequest).mockResolvedValue({ data: { suggested_cadence: null } } as never);
  });

  it('offers the calendar announcement for a VU SA body', async () => {
    const { wrapper } = mountReview({ id: '1', name: 'VU SA Parlamentas', isInternal: true });
    await flushPromises();

    expect(announceCheckbox(wrapper).exists()).toBe(true);
    expect(wrapper.text()).toContain('meetings.announce.review_checkbox_label');
  });

  it('hides it for a body VU SA only delegates into', async () => {
    const { wrapper } = mountReview({ id: '2', name: 'VU Senatas', isInternal: false });
    await flushPromises();

    expect(announceCheckbox(wrapper).exists()).toBe(false);
  });

  it('falls back to the fetched institution when the caller did not say', async () => {
    apiInstitutions.push({ id: '3', name: 'VU SA MIF', is_internal: true, activity_status: {} });

    const { wrapper } = mountReview({ id: '3', name: 'VU SA MIF' });
    await flushPromises();

    expect(announceCheckbox(wrapper).exists()).toBe(true);
  });

  it('stays hidden when nothing knows the scope', async () => {
    const { wrapper } = mountReview({ id: '4', name: 'Nežinoma' });
    await flushPromises();

    expect(announceCheckbox(wrapper).exists()).toBe(false);
  });

  /**
   * Created from an announcement, the meeting already has one — a second draft event
   * would list it twice in the public calendar.
   */
  it('names the announcement it came from and does not offer another', async () => {
    const { wrapper } = mountReview(
      { id: '1', name: 'VU SA Parlamentas', isInternal: true },
      { id: 42, title: 'VU SA Parlamento posėdis', date: '2026-09-15T18:00:00.000Z' },
    );
    await flushPromises();

    expect(wrapper.text()).toContain('VU SA Parlamento posėdis');
    expect(announceCheckbox(wrapper).exists()).toBe(false);
  });

  it('leaves the date unchangeable when an announcement fixed it', async () => {
    const { wrapper } = mountReview(
      { id: '1', name: 'VU SA Parlamentas', isInternal: true },
      { id: 42, title: 'VU SA Parlamento posėdis', date: '2026-09-15T18:00:00.000Z' },
    );
    await flushPromises();

    // One "change" button per editable row: type and agenda, never the locked date.
    const changeButtons = wrapper
      .findAll('button')
      .filter((button) => button.text().includes('common.change'));
    expect(changeButtons).toHaveLength(2);
  });

  /**
   * "0 questions" would read as a mistake next to a choice the user just made
   * deliberately, so the bulk intent gets its own line on the agenda row.
   */
  it('names the bulk intent on the agenda row instead of counting zero questions', async () => {
    const { wrapper, window } = mountReview({
      id: '1',
      name: 'VU SA Parlamentas',
      isInternal: true,
    });
    window.updateMeeting({ open_bulk_agenda: true });
    await flushPromises();

    expect(wrapper.text()).toContain('action_window.meeting.review.agenda_bulk');
  });

  it('begins the suggested cadence with the meeting unless it is switched off', async () => {
    vi.mocked(apiRequest).mockResolvedValue({
      data: { suggested_cadence: { id: 'c-1', label: '2027–2028' } },
    } as unknown as Awaited<ReturnType<typeof apiRequest>>);
    const { wrapper, window } = mountReview({ id: '1', name: 'VU SA konferencija' });
    window.updateMeeting({ start_time: '2027-04-17T10:00:00' });
    await flushPromises();
    expect(window.draft.meeting.starts_cadence_id).toBe('c-1');

    await wrapper.get('[data-testid="starts-cadence"] button[role="switch"]').trigger('click');
    expect(window.draft.meeting.starts_cadence_id).toBeUndefined();

    // Stepping back and changing the time asks the server again.
    window.updateMeeting({ start_time: '2027-04-18T10:00:00' });
    await flushPromises();
    expect(window.draft.meeting.starts_cadence_id).toBeUndefined();
  });

  it('offers no cadence when the server suggests none', async () => {
    const { wrapper, window } = mountReview({ id: '1', name: 'MIF taryba' });
    window.updateMeeting({ start_time: '2026-12-10T10:00:00' });
    await flushPromises();

    expect(wrapper.find('[data-testid="starts-cadence"]').exists()).toBe(false);
  });
});
