import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach } from 'vite-plus/test';

import EventDetailsCard from '@/Components/Public/Calendar/EventDetailsCard.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';

describe('Calendar/EventDetailsCard.vue', () => {
  beforeEach(() => {
    vi.mocked(usePage).mockReturnValue(createMockPage());
  });

  it('keeps passed-event status and event type out of the sidebar and hides calendar export', () => {
    const wrapper = mount(EventDetailsCard, {
      props: {
        event: {
          id: 1,
          title: 'Praėjęs renginys',
          date: '2020-01-01T18:00:00+00:00',
          is_all_day: false,
          is_remote: false,
          event_type: { id: 1, name: 'Konferencija' },
        },
        googleLink: 'https://calendar.google.com/event?eid=abc',
      },
    });

    expect(wrapper.text()).not.toContain('Konferencija');
    expect(wrapper.text()).not.toContain('Renginys įvyko');
    expect(wrapper.text()).not.toContain('Į kalendorių');
  });
});

it('omits unsupported event destinations while keeping the event information', () => {
  const wrapper = mount(EventDetailsCard, {
    props: {
      event: {
        id: 1,
        title: 'Renginys',
        date: '2099-01-01T18:00:00+00:00',
        is_remote: true,
        cto_url: 'javascript:void(0)',
        facebook_url: 'data:text/plain,hello',
      },
    },
  });

  expect(wrapper.find('[href="javascript:void(0)"]').exists()).toBe(false);
  expect(wrapper.find('[href="data:text/plain,hello"]').exists()).toBe(false);
});
