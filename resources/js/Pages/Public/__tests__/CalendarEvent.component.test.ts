import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach, afterEach } from 'vite-plus/test';

import CalendarEvent from '@/Pages/Public/CalendarEvent.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';

const stubs = {
  EventActions: {
    props: {
      registrationUrl: { type: String, default: null },
      facebookUrl: { type: String, default: null },
      shareTitle: { type: String, default: '' },
      isPast: { type: Boolean },
      isLive: { type: Boolean },
    },
    template:
      '<a class="event-actions-stub" :data-registration-url="registrationUrl" :data-is-past="String(isPast)" :data-is-live="String(isLive)"><slot /></a>',
  },
  EventDetailsCard: {
    props: { documents: Array },
    template:
      '<div class="event-details-card-stub">{{ documents?.map(document => document.title).join() }}</div>',
  },
  PhotoGalleryGridDisplay: {
    props: { element: Object },
    template: '<div class="photo-gallery-grid-stub" :data-columns="element.options.columns" />',
  },
};

function makeEvent(overrides: Record<string, unknown> = {}) {
  return {
    id: 1,
    title: 'Test Event',
    description: '<p>Event description</p>',
    date: '2030-01-01T18:00:00+00:00',
    end_date: null,
    is_all_day: false,
    cto_url: 'https://forms.example.com/register',
    facebook_url: null,
    images: [],
    ...overrides,
  };
}

describe('Public/CalendarEvent.vue', () => {
  afterEach(() => vi.useRealTimers());

  beforeEach(() => {
    vi.useFakeTimers({ now: new Date('2026-11-27T12:00:00Z'), toFake: ['Date'] });
    vi.mocked(usePage).mockReturnValue(createMockPage());
  });

  function mountPage(props: Record<string, unknown> = {}) {
    return mount(CalendarEvent, {
      props: {
        event: makeEvent(),
        calendar: [],
        googleLink: 'https://calendar.google.com/event?eid=abc',
        ...props,
      },
      global: { stubs },
    });
  }

  function makeMeeting(overrides: Record<string, unknown> = {}) {
    return {
      id: '01hxyz',
      start_time: '2030-01-01T18:00:00+00:00',
      requires_student_perspective: false,
      institution: { id: '01inst', name: 'VU SA Parlamentas', alias: 'parlamentas' },
      agenda_items: [
        {
          id: 'a1',
          title: 'Dėl veiklos plano',
          order: 1,
          type: 'informational',
          start_time: '18:30:00',
        },
      ],
      documents: [],
      is_publicly_visible: true,
      ...overrides,
    };
  }

  describe('meeting behind the event', () => {
    it('renders no agenda for an ordinary event', () => {
      const wrapper = mountPage();

      expect(wrapper.text()).not.toContain('Darbotvarkė');
      expect(wrapper.text()).not.toContain('Posėdžio puslapis');
    });

    it('lists the questions by title and sends the reader to the meeting page for decisions', () => {
      const wrapper = mountPage({
        event: { id: 1, title: 'Test Event', date: '2020-01-01T18:00:00+00:00' },
        meeting: makeMeeting(),
      });

      expect(wrapper.get('[data-slot="agenda-outline"]').text()).toContain('Dėl veiklos plano');
      expect(wrapper.text()).toContain('18:30');
      expect(wrapper.text()).toContain('Sprendimai ir balsavimai');
      expect(wrapper.findComponent({ name: 'PublicAgendaList' }).exists()).toBe(false);
    });

    it('promises no decisions before the meeting has happened', () => {
      const wrapper = mountPage({ meeting: makeMeeting() });

      expect(wrapper.text()).toContain('Posėdžio puslapis');
      expect(wrapper.text()).not.toContain('Sprendimai ir balsavimai');
    });

    it('keeps the full agenda here when the meeting has no public page', () => {
      const wrapper = mountPage({ meeting: makeMeeting({ is_publicly_visible: false }) });

      expect(wrapper.findComponent({ name: 'PublicAgendaList' }).exists()).toBe(true);
      expect(wrapper.text()).not.toContain('Posėdžio puslapis');
      expect(wrapper.text()).not.toContain('Sprendimai ir balsavimai');
    });

    it.each([
      ['the full agenda, which draws its own line', { is_publicly_visible: false }, false],
      ['the outline', {}, true],
      ['an empty agenda', { is_publicly_visible: false, agenda_items: [] }, true],
    ])('rules the agenda heading only when nothing below does: %s', (_case, overrides, ruled) => {
      const wrapper = mountPage({ meeting: makeMeeting(overrides) });

      expect(wrapper.findComponent({ name: 'SectionHeading' }).props('rule')).toBe(ruled);
    });

    it('hands the meeting documents to the details card', () => {
      const withDocs = mountPage({
        meeting: makeMeeting({
          documents: [
            {
              id: 7,
              title: 'VU SA Parlamento protokolas',
              content_type: 'VU SA Parlamento protokolai',
              document_date: '2030-01-01',
              anonymous_url: 'https://sharepoint.example/doc.pdf',
              language: 'lt',
            },
          ],
        }),
      });

      expect(withDocs.get('.event-details-card-stub').text()).toBe('VU SA Parlamento protokolas');
    });
  });

  /**
   * When and where the event is is what a visitor came for; below a long description on
   * a phone it was never seen. The desktop layout keeps it in the sidebar.
   */
  it('puts the event details before the description on mobile', () => {
    const wrapper = mountPage();

    const main = wrapper.find('.order-last');
    const aside = wrapper.find('aside');

    expect(main.exists()).toBe(true);
    expect(aside.exists()).toBe(true);
    expect(aside.classes()).toContain('order-first');
    expect(aside.classes()).toContain('lg:order-none');
    expect(main.classes()).toContain('order-last');
    expect(main.classes()).toContain('lg:order-none');
  });

  it('holds the main content area to the max-w-7xl measure shared with the hero and related events', () => {
    const wrapper = mountPage();

    expect(wrapper.find('.calendar-event-page > div.mx-auto.max-w-7xl').exists()).toBe(true);
  });

  it('renders other events as an editorial 3-column card grid, excluding the current one', () => {
    const wrapper = mountPage({
      calendar: [
        { id: 1, title: 'Test Event', date: '2030-01-01T18:00:00+00:00' }, // current event, excluded
        { id: 2, title: 'Future 1', date: '2030-01-02T18:00:00+00:00' },
        { id: 3, title: 'Future 2', date: '2030-01-03T18:00:00+00:00' },
        { id: 4, title: 'Future 3', date: '2030-01-04T18:00:00+00:00' },
        { id: 5, title: 'Future 4', date: '2030-01-05T18:00:00+00:00' },
        { id: 6, title: 'Future 5', date: '2030-01-06T18:00:00+00:00' },
      ],
    });

    expect(wrapper.text()).toContain('Kiti renginiai');
    expect(wrapper.text()).toContain('Future 1');
    expect(wrapper.text()).toContain('Future 2');
    expect(wrapper.text()).toContain('Future 3');
    expect(wrapper.text()).not.toContain('Future 4');

    const related = wrapper.find('section.border-t');
    expect(related.exists()).toBe(true);
    expect(related.find('.mx-auto.max-w-7xl').exists()).toBe(true);
  });

  it('uses each related event’s main image and a three-column photo gallery', () => {
    const wrapper = mountPage({
      event: makeEvent({
        images: [
          { id: 1, original_url: 'https://example.com/one.jpg' },
          { id: 2, original_url: 'https://example.com/two.jpg' },
        ],
      }),
      calendar: [
        {
          id: 2,
          title: 'Related event',
          date: '2030-01-02T18:00:00+00:00',
          main_image_url: 'https://example.com/related.jpg',
        },
      ],
    });

    expect(wrapper.find('.photo-gallery-grid-stub').attributes('data-columns')).toBe('3');
    expect(
      wrapper.get('ul > li img[src="https://example.com/related.jpg"]').attributes('alt'),
    ).toBe('');
    expect(wrapper.get('ul > li time').attributes('datetime')).toBe('2030-01-02');
  });

  /**
   * A published announcement is the meeting's public page, and "Renginys įvyko" reads
   * as the wrong kind of thing there.
   */
  it('calls a past meeting announcement a meeting, not an event', () => {
    const past = makeEvent({
      date: '2020-01-01T18:00:00+00:00',
      end_date: '2020-01-01T20:00:00+00:00',
    });

    expect(mountPage({ event: past, meeting: makeMeeting() }).text()).toContain('Posėdis įvyko');
    expect(mountPage({ event: past }).text()).toContain('Renginys įvyko');
  });

  it('does not render a sticky mobile action bar', () => {
    const wrapper = mountPage();

    expect(wrapper.find('.fixed.bottom-0').exists()).toBe(false);
  });

  it.each([
    ['upcoming', '2026-11-27T13:00:00Z', '2026-11-27T14:00:00Z', 'false', 'false'],
    ['live', '2026-11-27T11:00:00Z', '2026-11-27T13:00:00Z', 'false', 'true'],
    ['past', '2026-11-27T10:00:00Z', '2026-11-27T11:00:00Z', 'true', 'false'],
  ])('passes %s event state to the hero actions', (_status, date, end_date, isPast, isLive) => {
    const wrapper = mountPage({ event: makeEvent({ date, end_date }) });

    const actions = wrapper.get('[data-slot="event-hero"]').get('.event-actions-stub');
    expect(actions.attributes('data-registration-url')).toBe('https://forms.example.com/register');
    expect(actions.attributes('data-is-past')).toBe(isPast);
    expect(actions.attributes('data-is-live')).toBe(isLive);
  });

  it('renders hero actions even when there is no registration URL', () => {
    const wrapper = mountPage({
      event: makeEvent({ cto_url: null }),
    });

    const heroActions = wrapper.find('[data-slot="event-hero"]').find('.event-actions-stub');
    expect(heroActions.exists()).toBe(true);
    expect(heroActions.attributes('data-registration-url')).toBeUndefined();
  });

  it('renders the minimal hero style with band-masthead and no photo', () => {
    const wrapper = mountPage({
      event: makeEvent({ hero_style: 'minimal' }),
    });

    const hero = wrapper.find('[data-slot="event-hero"]');
    expect(hero.exists()).toBe(true);
    expect(hero.classes()).toContain('band-masthead');
    expect(hero.find('img').exists()).toBe(false);
  });
});
