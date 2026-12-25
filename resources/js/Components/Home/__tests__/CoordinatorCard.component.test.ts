import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';

import CoordinatorCard from '../CoordinatorCard.vue';

describe('CoordinatorCard compact', () => {
  const coordinator = { name: 'Jonas Jonaitis', email: 'jonas@vusa.lt', profile_photo_path: null, duty: 'Koordinatorius' };

  it('still names the person and offers to write to them', () => {
    const wrapper = mount(CoordinatorCard, { props: { coordinators: [coordinator], compact: true } });

    expect(wrapper.text()).toContain('Jonas Jonaitis');
    expect(wrapper.find('a[href="mailto:jonas@vusa.lt"]').exists()).toBe(true);
  });

  it('uses a smaller avatar in compact mode while keeping the overview heading', () => {
    const compact = mount(CoordinatorCard, { props: { coordinators: [coordinator], compact: true } });
    const full = mount(CoordinatorCard, { props: { coordinators: [coordinator] } });

    expect(compact.get('h2').classes()).toContain('text-lg');
    expect(full.get('h2').classes()).toContain('text-lg');
    expect(compact.findComponent(UserAvatar).props('size')).toBe(32);
    expect(full.findComponent(UserAvatar).props('size')).toBe(40);
  });
});

describe('CoordinatorCard heading', () => {
  const heading = (...coordinators: { name: string; pronouns?: string }[]) => mount(CoordinatorCard, {
    props: { coordinators: coordinators.map(person => ({ email: null, profile_photo_path: null, duty: null, ...person })) },
  }).get('h2').text();

  it.each([
    ['a feminine name', [{ name: 'Ona Onaitė' }], 'Tavo koordinatorė'],
    ['feminine pronouns over the name', [{ name: 'Sasha Smith', pronouns: 'ji/jos' }], 'Tavo koordinatorė'],
    ['masculine pronouns over a feminine name', [{ name: 'Ona Onaitė', pronouns: 'jis/jo' }], 'Tavo koordinatorius'],
    ['a name that says nothing', [{ name: 'Kim Smith' }], 'Tavo koordinatorius'],
    ['several people', [{ name: 'Ona Onaitė' }, { name: 'Rūta Rutkauskė' }], 'Tavo koordinatoriai'],
  ])('follows %s', (_, coordinators, expected) => {
    expect(heading(...coordinators)).toBe(expected);
  });
});
