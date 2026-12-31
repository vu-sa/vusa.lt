import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import UserPopover from '@/Components/Avatars/UserPopover.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';

import MemberTermRow from '../MemberTermRow.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

describe('MemberTermRow', () => {
  const user = { id: 'member-1', name: 'Rūta Petraitė' };

  it('passes the term photo and crop to the member preview when available', async () => {
    const wrapper = mount(MemberTermRow, {
      props: {
        user: {
          ...user,
          pivot: { additional_photo: '/term.jpg', additional_photo_focal_point: '40% 60%' },
        },
        canManage: false,
      },
      global: { stubs: { UserPopover: true } },
    });

    const popover = wrapper.getComponent(UserPopover);
    expect(popover.props('photoOverride')).toEqual({ path: '/term.jpg', focalPoint: '40% 60%' });
    await wrapper.setProps({ user });
    expect(popover.props('photoOverride')).toBeUndefined();
  });

  it('lists every programme and whole level the term covers', async () => {
    const wrapper = mount(MemberTermRow, {
      props: {
        user: {
          ...user,
          pivot: {
            study_degrees: ['MA'],
            study_programs: [{ name: 'Genetika' }, { name: 'Biologija' }],
          },
        },
        canManage: false,
      },
      global: { stubs: { UserPopover: true } },
    });

    expect(wrapper.get('[data-testid="member-term-study-scope"]').text()).toMatch(
      /, Genetika, Biologija$/,
    );
    await wrapper.setProps({
      user: {
        ...user,
        pivot: {
          study_programs: [{ name: 'Genetika' }],
          study_program_note: '1 grupė',
        },
      },
    });
    expect(wrapper.get('[data-testid="member-term-study-scope"]').text()).toBe(
      'Genetika · 1 grupė',
    );
    await wrapper.setProps({ user });
    expect(wrapper.find('[data-testid="member-term-study-scope"]').exists()).toBe(false);
  });

  it('marks the duties chosen from this one and links to them', () => {
    const wrapper = mount(MemberTermRow, {
      props: {
        user,
        canManage: false,
        nestedMarks: [
          {
            duty_id: 'chair',
            name: 'Pirmininkas',
            use_original_duty_name: false,
            duty_pronouns: { lt: 'ji/jos', en: '' },
          },
        ],
      },
      global: { stubs: { UserPopover: true } },
    });

    const mark = wrapper.get('[data-testid="member-term-nested-duty"]');
    expect(mark.text()).toContain('Pirminink');
    expect(mark.attributes('href')).toContain('duties.show');
  });

  it.each([true, false])('renders the member name with user index access %s', (canReadUsers) => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        app: { path: 'mano/duties/1' },
        auth: { can: { index: { user: canReadUsers } } },
      }),
    );

    const wrapper = mount(MemberTermRow, {
      props: { user, canManage: false },
      global: { stubs: { UserPopover: true } },
    });

    if (canReadUsers) {
      expect(wrapper.get('a[href^="/mocked-route/users.show"]').text()).toBe(user.name);
    } else {
      expect(wrapper.find('a').exists()).toBe(false);
      expect(wrapper.get('span.font-semibold').text()).toBe(user.name);
    }
  });
});
