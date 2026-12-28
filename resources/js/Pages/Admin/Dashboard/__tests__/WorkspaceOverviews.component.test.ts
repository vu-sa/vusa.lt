import { mount } from '@vue/test-utils';
import { describe, expect, it, vi, afterEach, beforeEach } from 'vite-plus/test';
import { nextTick } from 'vue';

import ShowOrganizacija from '@/Pages/Admin/Dashboard/ShowOrganizacija.vue';
import ShowSistema from '@/Pages/Admin/Dashboard/ShowSistema.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => {
  stubGlobal('route', (name: string, params: Record<string, unknown> = {}) => {
    const query = Object.entries(params)
      .map(([key, value]) => `${key}=${value}`)
      .join('&');
    return `/mocked/${name}${query ? `?${query}` : ''}`;
  });
});

const mountPage = (component: object, props: Record<string, unknown>) =>
  mount(component, { props, global: { stubs: { ...commonStubs } } });

const alerts = (wrapper: ReturnType<typeof mount>) =>
  Object.fromEntries(
    wrapper
      .findAll('[data-alert]')
      .map((link) => [link.attributes('data-alert'), link.attributes('href')]),
  );

describe('ShowOrganizacija overview', () => {
  const counts = { emptyDuties: 1 };
  const ending = {
    id: 'a',
    duty_id: 'd1',
    duty: 'Pirmininkas',
    user: 'Jonas',
    ends_on: '2026-10-01',
  };

  it('links empty duties when above zero and hides the row at zero', () => {
    expect(
      alerts(
        mountPage(ShowOrganizacija, {
          canSeeDuties: true,
          counts,
          endingTerms: [ending],
          coordinatorGaps: [],
          recentlyEdited: [],
        }),
      ),
    ).toEqual({
      empty_duties: '/mocked/duties.index',
    });
    expect(
      alerts(
        mountPage(ShowOrganizacija, {
          canSeeDuties: true,
          counts: { emptyDuties: 0 },
          endingTerms: [],
          coordinatorGaps: [],
          recentlyEdited: [],
        }),
      ),
    ).toEqual({});
  });

  it('lists the terms that end soon, each opening its duty', () => {
    const wrapper = mountPage(ShowOrganizacija, {
      canSeeDuties: true,
      counts,
      endingTerms: [ending],
      coordinatorGaps: [],
      recentlyEdited: [],
    });

    expect(wrapper.find('[data-slot="ending-terms"] a').attributes('href')).toContain(
      'duties.show',
    );
    expect(wrapper.text()).toContain('Pirmininkas');
    expect(wrapper.text()).toContain('Jonas');
  });

  it('moves the attention band to the status list when no term ends', async () => {
    const wrapper = mountPage(ShowOrganizacija, {
      canSeeDuties: true,
      counts,
      endingTerms: [],
      coordinatorGaps: [],
      recentlyEdited: [],
    });
    await nextTick();

    expect(wrapper.find('[data-slot="ending-terms"]').exists()).toBe(false);
    expect(wrapper.get('[data-slot="overview-status-list"]').text()).toContain(
      'organizacija.overview.ending_empty',
    );
  });

  it('hides the attention band and alerts when the user may not open duties', () => {
    const wrapper = mountPage(ShowOrganizacija, {
      canSeeDuties: false,
      counts: { emptyDuties: null },
      endingTerms: [],
      coordinatorGaps: [],
      recentlyEdited: [],
    });

    expect(alerts(wrapper)).toEqual({});
    expect(wrapper.text()).not.toContain('organizacija.overview.ending');
  });

  it('names padaliniai that have no current coordinator', () => {
    const wrapper = mountPage(ShowOrganizacija, {
      canSeeDuties: true,
      counts,
      endingTerms: [],
      coordinatorGaps: [{ id: 1, shortname: 'VU SA MIF' }],
      recentlyEdited: [],
    });

    expect(wrapper.get('[data-slot="coordinator-gaps"]').text()).toContain('VU SA MIF');
  });
});

describe('ShowSistema overview', () => {
  const counts = { queuedMail: 7, futureDutyHolders: 8 };

  it('links queued mail and future duty holders when above zero and hides them at zero', () => {
    expect(
      alerts(
        mountPage(ShowSistema, {
          canSeeRequests: true,
          canSeeRoles: true,
          counts,
          newRequests: [],
          problems: [],
        }),
      ),
    ).toEqual({
      queued_mail: '/mocked/mailQueue',
      future_duty_holders: '/mocked/users.index?future_duty=scheduled',
    });
    expect(
      alerts(
        mountPage(ShowSistema, {
          canSeeRequests: true,
          canSeeRoles: true,
          counts: { queuedMail: 0, futureDutyHolders: 0 },
          newRequests: [],
          problems: [],
        }),
      ),
    ).toEqual({});
  });

  it('says everything runs when no check is failing', () => {
    const wrapper = mountPage(ShowSistema, {
      canSeeRequests: true,
      canSeeRoles: true,
      counts,
      newRequests: [],
      problems: [],
    });

    expect(wrapper.find('[data-slot="system-ok"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="system-problems"]').exists()).toBe(false);
  });

  it('names each failing check, in the error colour only when it is an error', () => {
    const wrapper = mountPage(ShowSistema, {
      canSeeRequests: true,
      canSeeRoles: true,
      counts,
      newRequests: [],
      problems: [
        { check: 'mail', status: 'error' },
        { check: 'digest', status: 'warning' },
      ],
    });

    const [mail, digest] = wrapper.findAll('[data-slot="system-problems"] li');
    expect(mail.classes()).toContain('text-status-danger');
    expect(digest.classes()).toContain('text-status-attention');
  });

  it('lists new support requests, each opening its record', () => {
    const wrapper = mountPage(ShowSistema, {
      canSeeRequests: true,
      canSeeRoles: true,
      counts,
      newRequests: [
        { id: 'r1', title: 'Neveikia prisijungimas', reporter: 'Ona', created_at: null },
      ],
      problems: [],
    });

    expect(wrapper.find('[data-slot="new-requests"]').text()).toContain('Neveikia prisijungimas');
  });

  it('hides what a user may not open', () => {
    const wrapper = mountPage(ShowSistema, {
      canSeeRequests: false,
      canSeeRoles: false,
      counts: { queuedMail: null, futureDutyHolders: null },
      newRequests: [],
    });

    expect(alerts(wrapper)).toEqual({});
    expect(wrapper.find('[data-slot="new-requests"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="system-ok"]').exists()).toBe(false);
  });
});
