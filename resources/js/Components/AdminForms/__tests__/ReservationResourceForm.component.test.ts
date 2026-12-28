import { router, useForm } from '@inertiajs/vue3';
import { resetLocalTimeZone, setLocalTimeZone } from '@internationalized/date';
import { mount } from '@vue/test-utils';
import { afterEach, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import ReservationResourceForm from '@/Components/AdminForms/ReservationResourceForm.vue';
import DateTimePicker from '@/Components/ui/date-picker/DateTimePicker.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

afterEach(() => {
  resetLocalTimeZone();
  vi.clearAllMocks();
});

it('reloads capacity for the edited same-day period in Vilnius and submits both timestamps', async () => {
  setLocalTimeZone('America/New_York');
  const start = Date.parse('2026-07-14T09:00:00+03:00');
  const end = Date.parse('2026-07-14T17:00:00+03:00');
  const newEnd = Date.parse('2026-07-14T18:30:00+03:00');
  const form = useForm({
    id: '42' as string | undefined,
    reservation_id: 'reservation-1',
    resource_id: 'resource-1' as string | null,
    quantity: 2,
    start_time: start,
    end_time: end,
  });

  const finishReload = async () => {
    vi.mocked(router.reload).mock.calls.at(-1)?.[0]?.onSuccess?.(createMockPage());
    await nextTick();
  };

  const wrapper = mount(ReservationResourceForm, {
    props: {
      reservationResourceForm: form,
      reservationResourceFormRouteName: 'reservationResources.update',
    },
    global: {
      stubs: {
        ResourceSelectDialog: true,
        NumberField: true,
        Popover: { template: '<div><slot /></div>' },
        PopoverAnchor: { template: '<div><slot /></div>' },
        PopoverTrigger: { template: '<div><slot /></div>' },
        PopoverContent: { template: '<div><slot /></div>' },
        Calendar: true,
        TimePicker: {
          props: ['modelValue'],
          template:
            '<button type="button" class="test-time" @click="$emit(\'update:modelValue\', { hour: 18, minute: 30 })">{{ modelValue.hour }}:{{ modelValue.minute }}</button>',
        },
      },
    },
  });
  const draft = vi.mocked(useForm).mock.results.at(-1)!.value;
  await finishReload();

  const pickers = wrapper.findAllComponents(DateTimePicker);
  expect(pickers.map((picker) => picker.props('timeZone'))).toEqual([
    'Europe/Vilnius',
    'Europe/Vilnius',
  ]);
  expect(wrapper.findAll('.test-time').map((input) => input.text())).toEqual(['9:0', '17:0']);
  await wrapper.findAll('.test-time')[1]!.trigger('click');

  expect(router.reload).toHaveBeenLastCalledWith(
    expect.objectContaining({
      data: {
        dateTimeRange: { start, end: newEnd },
        'except-reservations': ['reservation-1'],
        'except-resources': ['resource-1'],
      },
      only: ['allResources'],
    }),
  );
  expect(draft).toMatchObject({
    start_time: start,
    end_time: newEnd,
    resource_id: 'resource-1',
    quantity: 2,
  });

  const projector = {
    id: 'resource-1',
    name: ['Projector'],
    capacity: 3,
    is_reservable: 1,
    is_archived: false,
    tenant_id: 1,
    created_at: '2026-07-14T06:00:00Z',
    updated_at: '2026-07-14T06:00:00Z',
    force_delete_blocked_reason: '',
    translatable_columns_from: ['name'],
    translations: { name: { en: 'Projector' } },
    reservations_count: 0,
    active_reservations_count: 0,
    media_count: 0,
    activities_as_subject_count: 0,
    reservations_exists: false,
    active_reservations_exists: false,
    tenant_exists: true,
    category_exists: false,
    media_exists: false,
    activities_as_subject_exists: false,
    lowestCapacityAtDateTimeRange: 3,
  } satisfies App.Entities.Resource & { lowestCapacityAtDateTimeRange: number };

  await wrapper.setProps({ allResources: [projector] });
  await finishReload();
  await wrapper.findAll('button').at(-1)?.trigger('click');
  expect(draft.put).toHaveBeenCalledOnce();
  expect(draft.post).not.toHaveBeenCalled();
  wrapper.unmount();
});
