import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';

import CoordinatorCard from '../CoordinatorCard.vue';

describe('CoordinatorCard', () => {
  it('renders nothing when no coordinator is configured', () => {
    expect(mount(CoordinatorCard, { props: { coordinators: [] } }).html()).toBe('<!--v-if-->');
  });

  it('names the coordinator and offers one tap to write to them', () => {
    const wrapper = mount(CoordinatorCard, {
      props: {
        coordinators: [
          {
            name: 'Jonas Jonaitis',
            email: 'jonas@vusa.lt',
            profile_photo_path: null,
            duty: 'Koordinatorius',
          },
        ],
      },
    });

    expect(wrapper.text()).toContain('Tavo koordinatorius');
    expect(wrapper.text()).toContain('Jonas Jonaitis');
    expect(wrapper.text()).toContain('Koordinatorius');
    expect(wrapper.find('a[href="mailto:jonas@vusa.lt"]').text()).toContain('Parašyti');
  });

  it('shows the person without a contact button when they have no email', () => {
    const wrapper = mount(CoordinatorCard, {
      props: {
        coordinators: [
          { name: 'Jonas Jonaitis', email: null, profile_photo_path: null, duty: null },
        ],
      },
    });

    expect(wrapper.text()).toContain('Jonas Jonaitis');
    expect(wrapper.find('a[href^="mailto:"]').exists()).toBe(false);
  });

  it('names every coordinator, and what each covers, when the rep sits in several padaliniai', () => {
    const wrapper = mount(CoordinatorCard, {
      props: {
        coordinators: [
          {
            id: '1',
            name: 'Jonas Jonaitis',
            email: 'jonas@vusa.lt',
            profile_photo_path: null,
            duty: null,
            institutions: ['MIF SA'],
          },
          {
            id: '2',
            name: 'Ona Onaitė',
            email: 'ona@vusa.lt',
            profile_photo_path: null,
            duty: null,
            institutions: ['FF SA', 'FF taryba'],
          },
        ],
      },
    });

    expect(wrapper.text()).toContain('Tavo koordinatoriai');
    expect(wrapper.findAll('a[href^="mailto:"]')).toHaveLength(2);
    expect(wrapper.text()).toContain('FF SA, FF taryba');
  });

  it('keeps a single coordinator free of the coverage line', () => {
    const wrapper = mount(CoordinatorCard, {
      props: {
        coordinators: [
          {
            id: '1',
            name: 'Jonas Jonaitis',
            email: null,
            profile_photo_path: null,
            duty: null,
            institutions: ['MIF SA'],
          },
        ],
      },
    });

    expect(wrapper.text()).toContain('Tavo koordinatorius');
    expect(wrapper.text()).not.toContain('MIF SA');
  });
});

describe('CoordinatorCard compact', () => {
  const coordinator = {
    name: 'Jonas Jonaitis',
    email: 'jonas@vusa.lt',
    profile_photo_path: null,
    duty: 'Koordinatorius',
  };

  it('still names the person and offers to write to them', () => {
    const wrapper = mount(CoordinatorCard, {
      props: { coordinators: [coordinator], compact: true },
    });

    expect(wrapper.text()).toContain('Jonas Jonaitis');
    expect(wrapper.find('a[href="mailto:jonas@vusa.lt"]').exists()).toBe(true);
  });

  it('uses a smaller avatar in compact mode while keeping the overview heading', () => {
    const compact = mount(CoordinatorCard, {
      props: { coordinators: [coordinator], compact: true },
    });
    const full = mount(CoordinatorCard, { props: { coordinators: [coordinator] } });

    expect(compact.get('h2').classes()).toContain('text-lg');
    expect(full.get('h2').classes()).toContain('text-lg');
    expect(compact.findComponent(UserAvatar).props('size')).toBe(32);
    expect(full.findComponent(UserAvatar).props('size')).toBe(40);
  });
});

describe('CoordinatorCard heading', () => {
  const heading = (...coordinators: { name: string; pronouns?: string }[]) =>
    mount(CoordinatorCard, {
      props: {
        coordinators: coordinators.map((person) => ({
          email: null,
          profile_photo_path: null,
          duty: null,
          ...person,
        })),
      },
    })
      .get('h2')
      .text();

  it.each([
    ['a feminine name', [{ name: 'Ona Onaitė' }], 'Tavo koordinatorė'],
    [
      'feminine pronouns over the name',
      [{ name: 'Sasha Smith', pronouns: 'ji/jos' }],
      'Tavo koordinatorė',
    ],
    [
      'masculine pronouns over a feminine name',
      [{ name: 'Ona Onaitė', pronouns: 'jis/jo' }],
      'Tavo koordinatorius',
    ],
    ['a name that says nothing', [{ name: 'Kim Smith' }], 'Tavo koordinatorius'],
    ['several people', [{ name: 'Ona Onaitė' }, { name: 'Rūta Rutkauskė' }], 'Tavo koordinatoriai'],
  ])('follows %s', (_, coordinators, expected) => {
    expect(heading(...coordinators)).toBe(expected);
  });
});
