import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { ClipboardList } from '@lucide/vue';

import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { commonStubs } from '@/tests/stubs';

import CoordinatorCard from '../CoordinatorCard.vue';
import FollowedInstitutionsList from '../FollowedInstitutionsList.vue';
import InstitutionsNeedingAttention from '../InstitutionsNeedingAttention.vue';
import RecentlyEditedList from '../RecentlyEditedList.vue';
import UpcomingMeetingsList from '../UpcomingMeetingsList.vue';

describe('OverviewSection', () => {
  it('collapses an empty section to one line instead of an empty box', () => {
    const wrapper = mount(OverviewSection, {
      props: { title: 'Artimiausi posėdžiai', empty: true, emptyText: 'nieko nesuplanuota' },
      slots: { default: '<ul class="body" />' },
    });

    expect(wrapper.text()).toBe('Artimiausi posėdžiai — nieko nesuplanuota');
    expect(wrapper.find('.body').exists()).toBe(false);
    expect(wrapper.find('h2').exists()).toBe(false);
  });

  it('shows the heading, the body and the way to the full list when there is content', () => {
    const wrapper = mount(OverviewSection, {
      props: { title: 'Artimiausi posėdžiai', href: '/mano/meetings', hrefLabel: 'Visi posėdžiai' },
      slots: { default: '<ul class="body" />' },
    });

    expect(wrapper.find('h2').text()).toBe('Artimiausi posėdžiai');
    expect(wrapper.find('.body').exists()).toBe(true);
    expect(wrapper.find('a').attributes('href')).toBe('/mano/meetings');
  });

  it('adds the home heading treatment only when requested', () => {
    const wrapper = mount(OverviewSection, {
      props: { title: 'Mano užduotys', icon: ClipboardList, variant: 'home' },
      slots: { default: '<p>Turinys</p>' },
    });

    expect(wrapper.find('h2').classes()).toContain('uppercase');
    expect(wrapper.find('h2 svg').exists()).toBe(true);
    expect(wrapper.find('header').classes()).toContain('border-b');
  });
});

describe('CoordinatorCard', () => {
  it('renders nothing when no coordinator is configured', () => {
    expect(mount(CoordinatorCard, { props: { coordinators: [] } }).html()).toBe('<!--v-if-->');
  });

  it('names the coordinator and offers one tap to write to them', () => {
    const wrapper = mount(CoordinatorCard, {
      props: { coordinators: [{ name: 'Jonas Jonaitis', email: 'jonas@vusa.lt', profile_photo_path: null, duty: 'Koordinatorius' }] },
    });

    expect(wrapper.text()).toContain('Tavo koordinatorius');
    expect(wrapper.text()).toContain('Jonas Jonaitis');
    expect(wrapper.text()).toContain('Koordinatorius');
    expect(wrapper.find('a[href="mailto:jonas@vusa.lt"]').text()).toContain('Parašyti');
  });

  it('shows the person without a contact button when they have no email', () => {
    const wrapper = mount(CoordinatorCard, {
      props: { coordinators: [{ name: 'Jonas Jonaitis', email: null, profile_photo_path: null, duty: null }] },
    });

    expect(wrapper.text()).toContain('Jonas Jonaitis');
    expect(wrapper.find('a[href^="mailto:"]').exists()).toBe(false);
  });

  it('names every coordinator, and what each covers, when the rep sits in several padaliniai', () => {
    const wrapper = mount(CoordinatorCard, {
      props: {
        coordinators: [
          { id: '1', name: 'Jonas Jonaitis', email: 'jonas@vusa.lt', profile_photo_path: null, duty: null, institutions: ['MIF SA'] },
          { id: '2', name: 'Ona Onaitė', email: 'ona@vusa.lt', profile_photo_path: null, duty: null, institutions: ['FF SA', 'FF taryba'] },
        ],
      },
    });

    expect(wrapper.text()).toContain('Tavo koordinatoriai');
    expect(wrapper.findAll('a[href^="mailto:"]')).toHaveLength(2);
    expect(wrapper.text()).toContain('FF SA, FF taryba');
  });

  it('keeps a single coordinator free of the coverage line', () => {
    const wrapper = mount(CoordinatorCard, {
      props: { coordinators: [{ id: '1', name: 'Jonas Jonaitis', email: null, profile_photo_path: null, duty: null, institutions: ['MIF SA'] }] },
    });

    expect(wrapper.text()).toContain('Tavo koordinatorius');
    expect(wrapper.text()).not.toContain('MIF SA');
  });
});

describe('RecentlyEditedList', () => {
  it('leaves no trace, not even an all-clear line, when the person has changed nothing', () => {
    const wrapper = mount(RecentlyEditedList, { props: { records: [] } });

    expect(wrapper.text()).toBe('');
  });

  it('lists records with their entity mark, linking to where they open', () => {
    const wrapper = mount(RecentlyEditedList, {
      props: { records: [{ type: 'meeting', id: 'm1', title: 'Senato posėdis', href: '/mano/meetings/m1', changed_at: new Date().toISOString() }] },
    });

    const link = wrapper.find('a');
    expect(link.attributes('href')).toBe('/mano/meetings/m1');
    expect(link.text()).toContain('Senato posėdis');
    expect(link.find('[data-slot="entity-type-mark"]').attributes('data-entity-type')).toBe('meeting');
  });
});

describe('RecentlyEditedList on Pradžia', () => {
  it('keeps each record on one line with its type readable to screen readers', () => {
    const wrapper = mount(RecentlyEditedList, {
      props: { records: [{ type: 'meeting', id: 'm1', title: 'Senato posėdis', href: '/mano/meetings/m1', changed_at: new Date().toISOString() }] },
    });

    expect(wrapper.find('h2 svg').exists()).toBe(true);
    expect(wrapper.get('a [data-slot="entity-type-mark"]').text()).toBe('');
    expect(wrapper.get('a .sr-only').text()).not.toBe(':');
    expect(wrapper.get('a .truncate').text()).toBe('Senato posėdis');
  });
});

describe('UpcomingMeetingsList', () => {
  it('collapses to one line with nothing scheduled', () => {
    const wrapper = mount(UpcomingMeetingsList, { props: { meetings: [] } });

    expect(wrapper.text()).toContain('artimiausiu metu nieko nesuplanuota');
  });

  it('links each meeting to its record', () => {
    const wrapper = mount(UpcomingMeetingsList, {
      props: { meetings: [{ id: 'm1', title: 'Senato posėdis', start_time: '2026-09-25T07:00:00Z', institution_name: 'Senato atstovai' }] },
    });

    expect(wrapper.find('ul a').attributes('href')).toContain('meetings.show');
    expect(wrapper.text()).toContain('Senato atstovai');
  });

  const meeting = (index: number, isFollowed = false) => ({
    id: `m${index}`,
    title: `Posėdis ${index}`,
    start_time: '2026-09-25T07:00:00Z',
    institution_name: 'Senato atstovai',
    is_followed: isFollowed,
  });

  it('shows three and offers the rest in a dialog only when there are more', async () => {
    const three = mount(UpcomingMeetingsList, { props: { meetings: [1, 2, 3].map(index => meeting(index)) }, global: { stubs: commonStubs } });
    expect(three.find('[data-slot="upcoming-meetings-more"]').exists()).toBe(false);

    const five = mount(UpcomingMeetingsList, {
      props: { meetings: [1, 2, 3, 4, 5].map(index => meeting(index)), total: 12 },
      global: { stubs: commonStubs },
    });
    expect(five.findAll('[data-slot="upcoming-meetings"] li')).toHaveLength(3);
    await five.find('[data-slot="upcoming-meetings-more"]').trigger('click');
    // The server total, not only the rows it sent.
    expect(five.text()).toContain('· 12');
    expect(five.findAll('[data-slot="upcoming-meetings-dialog-list"] li')).toHaveLength(5);
  });

  it('marks a meeting reached only through a follow', () => {
    const wrapper = mount(UpcomingMeetingsList, { props: { meetings: [meeting(1, true), meeting(2)] } });

    expect(wrapper.findAll('[data-slot="upcoming-meeting-followed"]')).toHaveLength(1);
  });
});

describe('institution icons', () => {
  it('follow the institution type in every home list, and other records keep a plain entity icon', () => {
    const followed = mount(FollowedInstitutionsList, {
      props: {
        followed: {
          items: [
            { id: 'i1', name: 'VU SA Parlamentas', governance_scope: 'vusa', activity_status: null },
            { id: 'i2', name: 'VU Senatas', governance_scope: 'vu', activity_status: null },
          ],
          total: 2,
        },
      },
    });
    const icons = followed.findAll('li [data-slot="institution-icon"]');

    expect(followed.find('h2 svg').exists()).toBe(true);
    expect(icons.map(icon => icon.attributes('data-scope'))).toEqual(['vusa', 'vu']);
    expect(icons[0]!.classes()).toContain('text-brand');
    expect(icons[1]!.classes()).not.toContain('text-brand');

    const changed_at = new Date().toISOString();
    const recent = mount(RecentlyEditedList, {
      props: {
        records: [
          { type: 'institution', id: 'i1', title: 'VU SA Parlamentas', href: '/i1', governance_scope: 'vusa', changed_at },
          { type: 'meeting', id: 'm1', title: 'Posėdis', href: '/m1', governance_scope: null, changed_at },
        ],
      },
    });

    expect(recent.get('[data-slot="institution-icon"]').attributes('data-scope')).toBe('vusa');
    expect(recent.findAll('[data-slot="entity-type-mark"]')).toHaveLength(1);
    expect(recent.get('[data-slot="entity-type-mark"]').html()).not.toContain('category-surface)]');
  });
});

describe('FollowedInstitutionsList', () => {
  it('lists the followed institutions and links to all of them', () => {
    const wrapper = mount(FollowedInstitutionsList, {
      props: {
        followed: {
          items: [{ id: 'i1', name: 'Senatas', activity_status: 'healthy' }],
          total: 12,
        },
      },
    });

    expect(wrapper.text()).toContain('Senatas');
    expect(wrapper.find('header a').attributes('href')).toContain('institutions.index');
  });

  it('omits activity status for active untracked followed institutions while keeping inactive badges', () => {
    const wrapper = mount(FollowedInstitutionsList, {
      props: {
        followed: {
          items: [
            { id: 'i1', name: 'VU SA Valdyba', is_active: true, activity_status: null },
            { id: 'i2', name: 'Sena komisija', is_active: false, activity_status: null },
            { id: 'i3', name: 'Senatas', is_active: true, activity_status: 'overdue' },
          ],
          total: 3,
        },
      },
    });

    const rows = wrapper.findAll('li');
    expect(rows[0]!.find('[data-slot="status-text"]').exists()).toBe(false);
    expect(rows[1]!.get('[data-slot="status-text"]').text()).toContain('Nebeveikianti institucija');
    expect(rows[2]!.get('[data-slot="status-text"]').attributes('data-status-role')).toBe('danger');
  });
});

describe('InstitutionsNeedingAttention', () => {
  const institution = {
    id: 'i1',
    name: 'Senato atstovai',
    status: 'overdue' as const,
    requires_action: true,
    priority: 3,
    periodicity_days: 30,
    effective_days_since_activity: 45,
    progress_percentage: null,
    last_activity_type: 'meeting' as const,
    last_activity_at: null,
    last_meeting_at: null,
    next_meeting_at: null,
    active_check_in_until: null,
  };

  it('states an overdue institution status in its sub-line and offers one action to record its activity', async () => {
    const wrapper = mount(InstitutionsNeedingAttention, { props: { institutions: [institution] } });
    const row = wrapper.get('[data-slot="institution-attention-row"]');

    expect(row.get('[data-slot="status-text"]').attributes('data-status-role')).toBe('danger');
    expect(row.find('[data-slot="status-badge"]').exists()).toBe(false);

    await row.get('[data-collection-row-action="primary"]').trigger('click');
    expect(wrapper.emitted('record')).toEqual([[institution]]);
  });

  it('collapses to one line when every institution is on time', () => {
    const wrapper = mount(InstitutionsNeedingAttention, { props: { institutions: [] } });

    expect(wrapper.find('ul').exists()).toBe(false);
    expect(wrapper.text()).toContain('Tavo institucijos');
  });

  it('keeps the ask button under the list and moves show-all into the section header', () => {
    const institutions = Array.from({ length: 7 }, (_, i) => ({ ...institution, id: `i${i}` }));
    const wrapper = mount(InstitutionsNeedingAttention, {
      props: { institutions, limit: 5, askable: true, href: '/mano/institutions?attention=1' },
      global: { stubs: { ...commonStubs, SpotlightPopover: { template: '<div><slot /></div>' } } },
    });

    expect(wrapper.get('[data-slot="institutions-needing-attention-actions"]').find('[data-slot="institutions-needing-attention-ask"]').exists()).toBe(true);
    expect(wrapper.get('header a').attributes('href')).toBe('/mano/institutions?attention=1');
    wrapper.unmount();
  });

  it('offers no overflow link when none is provided', () => {
    const wrapper = mount(InstitutionsNeedingAttention, { props: { institutions: [institution], limit: 5 } });

    expect(wrapper.find('header a').exists()).toBe(false);
  });

  it('marks an institution the user runs as secretary rather than sits in', () => {
    const administered = mount(InstitutionsNeedingAttention, { props: { institutions: [{ ...institution, is_secretary: true }] } });
    const member = mount(InstitutionsNeedingAttention, { props: { institutions: [institution] } });

    expect(administered.find('[data-slot="institution-secretary-badge"]').text()).toContain('secretaries.dashboard.badge');
    expect(member.find('[data-slot="institution-secretary-badge"]').exists()).toBe(false);
  });

  it('names the padalinys when the row carries one', () => {
    const wrapper = mount(InstitutionsNeedingAttention, { props: { institutions: [{ ...institution, tenant_name: 'VU SA MIF' }] } });

    expect(wrapper.text()).toContain('VU SA MIF');
  });

  it('links to a filtered institutions page instead of opening a dialog when href is provided', () => {
    const institutions = Array.from({ length: 5 }, (_, i) => ({ ...institution, id: `i${i}`, name: `Institucija ${i}` }));
    const wrapper = mount(InstitutionsNeedingAttention, {
      props: { institutions, limit: 3, href: '/mano/institutions?mine=1', hrefLabel: 'Visos institucijos (5)' },
    });

    expect(wrapper.findAll('[data-slot="institution-attention-row"]')).toHaveLength(3);
    expect(wrapper.find('[data-slot="institutions-needing-attention-more"]').exists()).toBe(false);
    expect(wrapper.get('header a').attributes('href')).toBe('/mano/institutions?mine=1');
  });

  it('omits status text and days-since-activity for untracked institutions', () => {
    const wrapper = mount(InstitutionsNeedingAttention, {
      props: {
        institutions: [{ id: 'i2', name: 'VU SA Valdyba', tracks_periodicity: false, status: null }],
      },
    });
    const row = wrapper.get('[data-slot="institution-attention-row"]');

    expect(row.text()).toContain('VU SA Valdyba');
    expect(row.find('[data-slot="status-text"]').exists()).toBe(false);
    expect(row.text()).not.toContain('Paskutinė veikla');
  });

  it('offers recording on untracked institutions, but not where the viewer cannot record', () => {
    const wrapper = mount(InstitutionsNeedingAttention, {
      props: {
        institutions: [
          { id: 'i2', name: 'VU SA Valdyba', tracks_periodicity: false, status: null, can_record: true },
          { id: 'i3', name: 'Senatas', status: 'healthy', can_record: false },
        ],
      },
    });
    const [untracked, noAccess] = wrapper.findAll('[data-slot="institution-attention-row"]');

    expect(untracked!.text()).toContain('Fiksuoti veiklą');
    expect(noAccess!.text()).not.toContain('Fiksuoti veiklą');
  });
});
