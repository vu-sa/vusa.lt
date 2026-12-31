import { useForm } from '@inertiajs/vue3';
import { enableAutoUnmount, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import PersonPhotoPlaces from '@/Features/Admin/Photos/PersonPhotoPlaces.vue';
import { photoPlaces } from '@/Features/Admin/Photos/photoPlaces';
import { personPhotos, photoTerms } from '@/mocks/personPhotoFixtures';

const slot = { template: '<div><slot /></div>' };
const [profile, lead, unused] = personPhotos as [
  (typeof personPhotos)[0],
  (typeof personPhotos)[0],
  (typeof personPhotos)[0],
];

vi.stubGlobal('route', (name: string) => name);
enableAutoUnmount(afterEach);

const mountPlaces = (photo = unused, preselect: string[] = []) => {
  const wrapper = mount(PersonPhotoPlaces, {
    props: {
      open: true,
      userId: '01person',
      photo,
      places: photoPlaces(profile, photoTerms),
      preselect,
      uploading: false,
    },
    global: {
      stubs: {
        Dialog: slot,
        DialogContent: slot,
        DialogHeader: slot,
        DialogTitle: slot,
        DialogDescription: slot,
        ConfirmDialog: true,
      },
    },
  });
  const row = (key: string) =>
    wrapper
      .findAllComponents(FormCheckboxRow)
      .find((item) => item.props('id') === `photo-place-${key}`)!;
  const tick = async (key: string, on: boolean) => {
    row(key).vm.$emit('update:modelValue', on);
    await wrapper.vm.$nextTick();
  };
  const state = (key: string) => [row(key).props('modelValue'), row(key).props('disabled')];
  const form = vi.mocked(useForm).mock.results.at(-1)!.value;
  const save = async () => {
    await wrapper.get('[data-testid="person-photo-save"]').trigger('click');

    return vi.mocked(form.transform).mock.calls.at(-1)![0]({ focal_point: null });
  };

  return { wrapper, row, tick, state, save };
};

describe('PersonPhotoPlaces', () => {
  it('ticks duties that follow the profile photo and frees them when it moves', async () => {
    const { tick, state } = mountPlaces(profile);
    expect(state('profile')).toEqual([true, false]);
    expect(state('term-1')).toEqual([true, true]);
    expect(state('term-1-lead')).toEqual([false, false]);

    await tick('profile', false);
    expect(state('term-1')).toEqual([false, false]);
  });

  it('sends only the places that changed', async () => {
    const { tick, save } = mountPlaces();
    await tick('term-2', true);
    await tick('term-1-lead', true);
    await tick('term-1', true);
    await tick('term-1', false);

    expect(await save()).toEqual({
      terms: [
        { id: 'term-1', slot: 'curator_lead_photo', used: true },
        { id: 'term-2', slot: 'photo', used: true },
      ],
    });
  });

  it('gives a place back its own photo when a tick is taken back', async () => {
    const { wrapper, row, tick } = mountPlaces();
    await tick('term-1-lead', true);
    expect(row('term-1-lead').find('img').exists()).toBe(false);
    await tick('term-1-lead', false);

    expect(row('term-1-lead').get('img').attributes('src')).toBe(lead.thumb);
    expect(wrapper.get('[data-testid="person-photo-save"]').attributes('disabled')).toBeDefined();
  });

  it('takes a photo away from a place', async () => {
    const { tick, save } = mountPlaces(lead);
    await tick('term-1-lead', false);

    expect(await save()).toEqual({
      terms: [{ id: 'term-1', slot: 'curator_lead_photo', used: false }],
    });
  });

  it('starts a new photo with the suggested places ticked and ready to save', async () => {
    const { state, save } = mountPlaces(unused, ['profile']);
    expect(state('profile')).toEqual([true, false]);
    expect(await save()).toEqual({ profile: true, terms: [] });
  });
});
