import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import type { TreeOrnamentData } from '../live/types';
import OrnamentCard from '../ornament/OrnamentCard.vue';
import OrnamentDialog from '../ornament/OrnamentDialog.vue';
import { BORDERS } from '../ornament/premium';

const base = { name: 'season.tree.yours', tenant: 'VU SA', hungAt: '2026-12-02 18:40', x: 0, y: 0 };

describe('OrnamentCard', () => {
  it('shows who hung it and the greeting, and nothing to click', () => {
    const wrapper = mount(OrnamentCard, { props: { ...base, greeting: 'Labas', hearts: 3 } });

    expect(wrapper.text()).toContain('Labas');
    expect(wrapper.find('[data-slot="ornament-hearts"]').text()).toBe('3');
    expect(wrapper.find('button').exists()).toBe(false);
  });

  it('offers the full dialog once a tap has pinned it', async () => {
    const wrapper = mount(OrnamentCard, { props: { ...base, openable: true } });

    await wrapper.get('[data-slot="ornament-card-open"]').trigger('click');

    expect(wrapper.emitted('open')).toHaveLength(1);
  });

  it.each(BORDERS)('draws the %s band and frames the card in its colour', (border) => {
    const wrapper = mount(OrnamentCard, { props: { ...base, border } });
    const frame = wrapper.find(`[data-border="${border}"]`);

    expect(frame.find('pattern').exists()).toBe(true);
    expect(frame.attributes('style')).toContain('--card-frame');
  });
});

const ornament = (overrides: Partial<TreeOrnamentData> = {}): TreeOrnamentData => ({
  id: 'o1',
  user: { id: 'u1', name: 'Gabija Petrauskaitė', profile_photo_path: null },
  tenant: 'VU SA MIF',
  kind: 'logo-knf',
  emblem: null,
  color: null,
  second_color: null,
  finish: 'gilded',
  cord: 'ribbon',
  border: 'straw',
  string_length: 50,
  x: 0.5,
  y: 0.6,
  greeting: 'Ramių švenčių!',
  greeting_hidden: false,
  hearts: 3,
  hung_at: '2026-12-02T18:40:00+02:00',
  ...overrides,
});

const open = (props: InstanceType<typeof OrnamentDialog>['$props']) =>
  mount(OrnamentDialog, { props, global: { stubs: commonStubs } });

describe('OrnamentDialog', () => {
  it("shows someone else's ornament with its greeting and lets you heart it", async () => {
    const wrapper = open({ ornament: ornament(), canGreet: true });

    expect(wrapper.find('[data-slot="ornament-dialog-greeting"]').text()).toContain(
      'Ramių švenčių!',
    );
    expect(wrapper.text()).toContain('Gabija Petrauskaitė');
    expect(wrapper.find('[data-slot="ornament-greeting-form"]').exists()).toBe(false);

    await wrapper.find('[data-slot="ornament-heart"]').trigger('click');
    expect(wrapper.emitted('heart')).toHaveLength(1);
  });

  it('shows who left hearts and reloads them when the count changes', async () => {
    const givers = [
      { id: 'u2', name: 'Marija Petraitė', profile_photo_path: null },
      { id: 'u3', name: 'Jonas Jonaitis', profile_photo_path: null },
      { id: 'u4', name: 'Ona Onaitė', profile_photo_path: null },
    ];
    const loadHearts = vi.fn().mockResolvedValue(givers);
    const wrapper = open({ ornament: ornament(), loadHearts });
    await flushPromises();

    expect(loadHearts).toHaveBeenCalledWith('o1');
    const trigger = wrapper.get('[data-slot="ornament-heart-givers"]');
    expect(trigger.get('.sr-only').text()).toBe('season.tree.hearts_show_who');
    expect(trigger.findAllComponents({ name: 'UserAvatar' })).toHaveLength(3);

    loadHearts.mockResolvedValue(givers.slice(0, 2));
    await wrapper.setProps({ ornament: ornament({ hearts: 2 }) });
    await flushPromises();
    expect(loadHearts).toHaveBeenCalledTimes(2);
    expect(
      wrapper.get('[data-slot="ornament-heart-givers"]').findAllComponents({ name: 'UserAvatar' }),
    ).toHaveLength(2);
  });

  it('asks for nobody when the ornament has no hearts yet', async () => {
    const loadHearts = vi.fn();
    const wrapper = open({ ornament: ornament({ hearts: 0 }), loadHearts });
    await flushPromises();

    expect(loadHearts).not.toHaveBeenCalled();
    expect(wrapper.find('[data-slot="ornament-heart-givers"]').exists()).toBe(false);
  });

  it('leaves the greeting out when someone hung theirs without one', () => {
    const wrapper = open({ ornament: ornament({ greeting: null, border: 'fir' }) });

    expect(wrapper.find('[data-slot="ornament-dialog-card"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="ornament-dialog-view"]').attributes('data-border')).toBe(
      'fir',
    );
  });

  it('lets you write your own greeting, picking up a hidden one where it was', async () => {
    const saveGreeting = vi.fn().mockResolvedValue(null);
    const wrapper = open({
      ornament: ornament({ greeting: null, greeting_hidden: true, greeting_original: 'Senas' }),
      own: true,
      canGreet: true,
      saveGreeting,
    });

    expect((wrapper.find('textarea').element as HTMLTextAreaElement).value).toBe('Senas');
    expect(wrapper.find('[data-slot="ornament-heart"]').exists()).toBe(false);

    await wrapper.find('textarea').setValue('Gražių švenčių!');
    await wrapper.find('[data-slot="ornament-greeting-form"]').trigger('submit');
    expect(saveGreeting).toHaveBeenCalledWith('Gražių švenčių!', 'straw');
  });

  it('picks an earned border, wears it at once and saves it with the greeting', async () => {
    const saveGreeting = vi.fn().mockResolvedValue(null);
    const wrapper = open({
      ornament: ornament(),
      own: true,
      canGreet: true,
      allowedBorders: ['straw', 'snow', 'fir'],
      saveGreeting,
    });
    const option = (border: string) =>
      wrapper.find(`[data-slot="ornament-greeting-form"] [data-option="${border}"]`);

    // Locked: it stays unpicked and says what is missing.
    await option('juosta').trigger('click');
    expect(wrapper.find('[data-slot="card-border-note"]').text()).toContain(
      'season.tree.tier_padalinys',
    );
    expect(wrapper.find('[data-slot="ornament-dialog-view"]').attributes('data-border')).toBe(
      'straw',
    );

    await option('snow').trigger('click');
    expect(wrapper.find('[data-slot="ornament-dialog-view"]').attributes('data-border')).toBe(
      'snow',
    );

    await wrapper.find('[data-slot="ornament-greeting-form"]').trigger('submit');
    expect(saveGreeting).toHaveBeenCalledWith('Ramių švenčių!', 'snow');
    await flushPromises();
    expect(wrapper.get('[role="status"]').text()).toBe('common.saved');

    await option('fir').trigger('click');
    expect(wrapper.find('[role="status"]').exists()).toBe(false);
  });

  it('closes on save when nothing was changed', async () => {
    const saveGreeting = vi.fn().mockResolvedValue(null);
    const wrapper = open({ ornament: ornament(), own: true, canGreet: true, saveGreeting });

    expect(
      wrapper.get('[data-slot="ornament-greeting-save"]').attributes('disabled'),
    ).toBeUndefined();
    await wrapper.find('[data-slot="ornament-greeting-form"]').trigger('submit');
    expect(saveGreeting).not.toHaveBeenCalled();
    expect(wrapper.emitted('close')).toHaveLength(1);
  });

  it('offers moderators the hide action', async () => {
    const wrapper = open({ ornament: ornament(), canModerate: true });

    await wrapper.find('[data-slot="ornament-moderate"]').trigger('click');
    expect(wrapper.emitted('moderate')).toHaveLength(1);
  });
});
