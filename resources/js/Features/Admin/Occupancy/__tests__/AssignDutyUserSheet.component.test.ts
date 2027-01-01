import { useForm, usePage, type InertiaPrecognitiveForm } from '@inertiajs/vue3';
import { flushPromises, mount, type VueWrapper } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import StudyScopeSelect from '@/Components/AdminForms/StudyScopeSelect.vue';
import { MultiSelect } from '@/Components/ui/multi-select';
import AssignDutyUserSheet from '@/Features/Admin/Occupancy/AssignDutyUserSheet.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

type FormMock = InertiaPrecognitiveForm<Record<string, unknown>>;

const ConfirmStub = {
  props: ['open', 'title', 'confirmLabel'],
  emits: ['confirm', 'update:open'],
  template:
    '<div v-if="open" data-testid="confirm"><button type="button" data-testid="confirm-yes" @click="$emit(\'confirm\')">{{ confirmLabel }}</button></div>',
};

const stubs = {
  ...commonStubs,
  Sheet: { template: '<div><slot /></div>' },
  SheetContent: { template: '<div><slot /></div>' },
  SheetHeader: { template: '<div><slot /></div>' },
  SheetTitle: { template: '<h2><slot /></h2>' },
  SheetDescription: { template: '<p><slot /></p>' },
  SheetForm: {
    props: ['title', 'saveLabel', 'processing', 'dirty', 'size'],
    emits: ['submit'],
    template:
      '<form :data-size="size" @submit.prevent="$emit(\'submit\')"><h2>{{ title }}</h2><slot /><slot name="danger-zone" /><button type="submit">{{ saveLabel }}</button></form>',
  },
  ConfirmDialog: ConfirmStub,
  DatePicker: {
    props: ['modelValue', 'disabled'],
    template: '<input class="date" :value="modelValue" :disabled="disabled" />',
  },
  TiptapEditor: { template: '<div class="tiptap" />' },
  ImageUpload: { template: '<div class="image-upload" />' },
  UserSearchField: {
    props: ['modelValue', 'takenIds', 'allowCreate'],
    emits: ['update:modelValue'],
    template:
      '<button type="button" data-testid="member-search" :data-taken="(takenIds ?? []).join(\',\')" @click="$emit(\'update:modelValue\', { id: \'\', name: \'Petras Petraitis\', isNew: true })" />',
  },
  NativeSelect: {
    props: ['modelValue', 'options'],
    emits: ['update:modelValue'],
    template:
      '<select data-testid="cadence-select" :value="modelValue" @change="$emit(\'update:modelValue\', $event.target.value)"><option v-for="o in options" :key="o.value" :value="o.value">{{ o.label }}</option></select>',
  },
  DutySearchField: {
    name: 'DutySearchField',
    props: ['modelValue'],
    emits: ['update:modelValue'],
    template:
      '<button type="button" data-testid="duty-search" @click="$emit(\'update:modelValue\', { id: \'duty-7\', name: \'Narys\', homeTenantId: 5 })" />',
  },
  AccessChangeWarningDialog: true,
  UserAvatar: { template: '<span class="avatar" />' },
  InflectedDutyName: {
    props: ['name'],
    template: '<span>{{ typeof name === "string" ? name : name?.lt }}</span>',
  },
};

const duty = {
  id: 'duty-1',
  name: { lt: 'Pirmininkas', en: 'Chair' },
  places_to_occupy: 1,
  institution: { name: 'VU SA MIF' },
};

const mountSheet = (props: Record<string, unknown> = {}, realDatePickers = false) => {
  const wrapper = mount(AssignDutyUserSheet, {
    props: { open: true, duty, ...props },
    global: { stubs: { ...stubs, DatePicker: realDatePickers ? false : stubs.DatePicker } },
  });
  const form = lastForm();
  const finish = (config?: { onFinish?: () => void }) => config?.onFinish?.();
  vi.mocked(form.validate).mockImplementation((config) => {
    finish(config as { onFinish?: () => void });
    return form;
  });
  const [initial] = vi.mocked(form.validate).mock.calls.at(-1) ?? [];
  finish(initial as { onFinish?: () => void } | undefined);

  return wrapper;
};

const lastForm = () => vi.mocked(useForm).mock.results.at(-1)!.value as FormMock;

const cadences = [
  {
    id: 'c-2026',
    label: '2026–2027',
    start_date: '2026-07-01',
    end_date: '2027-06-30',
    is_current: true,
  },
  {
    id: 'c-2025',
    label: '2025–2026',
    start_date: '2025-07-01',
    end_date: '2026-06-30',
    is_current: false,
  },
];

const originalFetch = globalThis.fetch;

const respondWithCadences = (data: unknown[] = cadences) => {
  globalThis.fetch = vi.fn(
    async () =>
      new Response(JSON.stringify({ success: true, data }), {
        headers: { 'Content-Type': 'application/json' },
      }),
  );
};

describe('AssignDutyUserSheet.vue', () => {
  beforeEach(() => {
    vi.useFakeTimers({ toFake: ['Date'] });
    // 01:30 in Vilnius is still the previous day in UTC.
    vi.setSystemTime(new Date('2026-09-19T22:30:00Z'));
    vi.mocked(useForm).mockClear();
  });

  afterEach(() => {
    vi.useRealTimers();
    // tests/setup.ts stubs route() globally, so only fetch is put back.
    globalThis.fetch = originalFetch;
  });

  describe('cadence presets', () => {
    it('defaults a new term to the current cadence, from today to its end', async () => {
      respondWithCadences();
      mountSheet();
      await flushPromises();

      expect(lastForm().start_date).toBe('2026-09-20');
      expect(lastForm().end_date).toBe('2027-06-30');
    });

    it('starts on the conference day when the cadence begins with a meeting, unless that day is a guess', async () => {
      const conference = {
        ...cadences[0]!,
        start_date: '2026-04-18',
        end_date: '2027-04-17',
        begins_together: true,
        start_meeting: { id: 'm-1', title: 'VU SA konferencija', institution: null },
      };
      respondWithCadences([conference]);
      const wrapper = mountSheet();
      await flushPromises();
      expect(lastForm().start_date).toBe('2026-04-18');
      expect(wrapper.get('[data-testid="assign-cadence"]').text()).toContain(
        'cadences.begins_with',
      );

      respondWithCadences([
        { ...conference, projected: true, begins_together: false, start_meeting: null },
      ]);
      mountSheet();
      await flushPromises();
      expect(lastForm().start_date).toBe('2026-09-20');
    });

    it('spans a previous cadence in full', async () => {
      respondWithCadences();
      const wrapper = mountSheet();
      await flushPromises();

      await wrapper.find('[data-testid="cadence-select"]').setValue('c-2025');

      expect(lastForm().start_date).toBe('2025-07-01');
      expect(lastForm().end_date).toBe('2026-06-30');
    });

    it('only blocks people who hold the duty during the chosen dates', async () => {
      respondWithCadences();
      const wrapper = mountSheet({
        existingTerms: [
          { user_id: 'now', start_date: '2026-07-01', end_date: null },
          { user_id: 'before', start_date: '2025-07-01', end_date: '2026-06-30' },
        ],
      });
      await flushPromises();

      // Someone whose term ended last cadence may be recorded again for this one.
      expect(wrapper.find('[data-testid="member-search"]').attributes('data-taken')).toBe('now');
    });

    it('only blocks an overlapping manual term for the quota selected in the sheet', async () => {
      respondWithCadences();
      const wrapper = mountSheet({
        canAssignQuota: true,
        quotaTenants: [{ id: 3, shortname: 'VU SA MIF', quota: 3, occupied: 2 }],
        existingTerms: [
          { user_id: 'home', start_date: '2026-09-20', tenant_id: null, via_dutiable_id: null },
          { user_id: 'delegated', start_date: '2026-09-20', tenant_id: 3, via_dutiable_id: null },
          {
            user_id: 'ex-officio',
            start_date: '2026-09-20',
            tenant_id: 3,
            via_dutiable_id: 'source',
          },
        ],
      });
      await flushPromises();

      const taken = () => wrapper.find('[data-testid="member-search"]').attributes('data-taken');
      expect(taken()).toBe('home');

      await wrapper.find('[data-testid="assign-quota-tenant"] select').setValue('3');
      expect(taken()).toBe('delegated');
    });

    it('matches each holder against the tenant that delegation would use for them', async () => {
      respondWithCadences();
      const wrapper = mountSheet({
        delegatedSeatTenants: { matching: 3, other: 4 },
        existingTerms: [
          { user_id: 'matching', start_date: '2026-09-20', tenant_id: 3, via_dutiable_id: null },
          { user_id: 'other', start_date: '2026-09-20', tenant_id: 3, via_dutiable_id: null },
        ],
      });
      await flushPromises();

      expect(wrapper.find('[data-testid="member-search"]').attributes('data-taken')).toBe(
        'matching',
      );
    });

    it('keeps the stored dates when editing a term', async () => {
      respondWithCadences();
      mountSheet({
        dutiable: { id: 'd-1', duty_id: 'duty-1', start_date: '2024-02-01', end_date: null, duty },
        duty: null,
      });
      await flushPromises();

      expect(lastForm().start_date).toBe('2024-02-01');
      expect(lastForm().end_date).toBeNull();
    });

    it('recognizes a stored full current cadence without replacing its start with today', async () => {
      respondWithCadences();
      const wrapper = mountSheet({
        dutiable: {
          id: 'd-1',
          duty_id: 'duty-1',
          start_date: '2026-07-01',
          end_date: '2027-06-30',
          duty,
        },
        duty: null,
      });
      await flushPromises();

      expect(wrapper.find<HTMLSelectElement>('[data-testid="cadence-select"]').element.value).toBe(
        'c-2026',
      );
      expect(lastForm().start_date).toBe('2026-07-01');
      expect(lastForm().end_date).toBe('2027-06-30');

      await wrapper.setProps({ open: false });
      await wrapper.setProps({ open: true });
      await flushPromises();

      expect(lastForm().start_date).toBe('2026-07-01');
      expect(lastForm().end_date).toBe('2027-06-30');
    });

    it('keeps both dates while typing and switches to custom only after a valid edit', async () => {
      respondWithCadences();
      const wrapper = mountSheet(
        {
          dutiable: {
            id: 'd-1',
            duty_id: 'duty-1',
            start_date: '2025-07-01',
            end_date: '2026-06-30',
            duty,
          },
          duty: null,
        },
        true,
      );
      await flushPromises();
      const start = wrapper.find('input[inputmode="numeric"]');
      const select = wrapper.find<HTMLSelectElement>('[data-testid="cadence-select"]');

      for (const value of ['2025-07-0', '2025-07-', '2025-07-1']) {
        await start.setValue(value);

        expect((start.element as HTMLInputElement).value).toBe(value);
        expect(lastForm().start_date).toBe('2025-07-01');
        expect(lastForm().end_date).toBe('2026-06-30');
        expect(select.element.value).toBe('c-2025');
      }

      await start.setValue('2025-07-15');

      expect(lastForm().start_date).toBe('2025-07-15');
      expect(lastForm().end_date).toBe('2026-06-30');
      expect(select.element.value).toBe('custom');

      await start.setValue('2025-07-1');
      await start.trigger('blur');
      await wrapper.find('form').trigger('submit');

      expect((start.element as HTMLInputElement).value).toBe('2025-07-15');
      expect(lastForm().start_date).toBe('2025-07-15');
      expect(lastForm().end_date).toBe('2026-06-30');
      expect(lastForm().patch).toHaveBeenCalled();
    });

    it('keeps the start date when the end date is deliberately cleared', async () => {
      respondWithCadences();
      const wrapper = mountSheet(
        {
          dutiable: {
            id: 'd-1',
            duty_id: 'duty-1',
            start_date: '2025-07-01',
            end_date: '2026-06-30',
            duty,
          },
          duty: null,
        },
        true,
      );
      await flushPromises();
      const end = wrapper.findAll('input[inputmode="numeric"]')[1];

      await end.setValue('');
      expect(lastForm().end_date).toBe('2026-06-30');
      await end.trigger('blur');

      expect(lastForm().start_date).toBe('2025-07-01');
      expect(lastForm().end_date).toBeNull();
      expect(wrapper.find<HTMLSelectElement>('[data-testid="cadence-select"]').element.value).toBe(
        'custom',
      );
    });

    it('keeps both dates when custom dates are selected explicitly', async () => {
      respondWithCadences();
      const wrapper = mountSheet();
      await flushPromises();

      await wrapper.find('[data-testid="cadence-select"]').setValue('custom');

      expect(lastForm().start_date).toBe('2026-09-20');
      expect(lastForm().end_date).toBe('2027-06-30');
    });

    it('aborts the old request and applies only the latest duty cadences on a quick switch', async () => {
      const pending: Array<{ signal?: AbortSignal; resolve: (response: Response) => void }> = [];
      globalThis.fetch = vi.fn(
        (_url: string, init?: RequestInit) =>
          new Promise<Response>((resolve) => {
            pending.push({ signal: init?.signal ?? undefined, resolve });
          }),
      ) as typeof fetch;

      const wrapper = mountSheet({ duty: null, user: { id: 'user-9', name: 'Ona' } });
      const dutySearch = wrapper.findComponent({ name: 'DutySearchField' });

      dutySearch.vm.$emit('update:modelValue', { id: 'duty-a', name: 'Pirmininkas' });
      await nextTick();
      dutySearch.vm.$emit('update:modelValue', { id: 'duty-b', name: 'Sekretorius' });
      await nextTick();

      expect(pending).toHaveLength(2);
      expect(pending[0]!.signal?.aborted).toBe(true);
      expect(pending[1]!.signal?.aborted).toBe(false);

      const cadencesA = [
        {
          id: 'c-a',
          label: '2024–2025',
          start_date: '2024-07-01',
          end_date: '2025-06-30',
          is_current: true,
        },
      ];
      const cadencesB = [
        {
          id: 'c-b',
          label: '2026–2028',
          start_date: '2026-07-01',
          end_date: '2028-06-30',
          is_current: true,
        },
      ];

      pending[1]!.resolve(
        new Response(JSON.stringify({ success: true, data: cadencesB }), {
          headers: { 'Content-Type': 'application/json' },
        }),
      );
      await flushPromises();

      pending[0]!.resolve(
        new Response(JSON.stringify({ success: true, data: cadencesA }), {
          headers: { 'Content-Type': 'application/json' },
        }),
      );
      await flushPromises();

      expect(wrapper.find<HTMLSelectElement>('[data-testid="cadence-select"]').element.value).toBe(
        'c-b',
      );
      expect(lastForm().start_date).toBe('2026-09-20');
      expect(lastForm().end_date).toBe('2028-06-30');
    });
  });

  describe('new member', () => {
    it('sends the person to create instead of a user id', async () => {
      const wrapper = mountSheet();
      const form = lastForm();

      await wrapper.find('[data-testid="member-search"]').trigger('click');
      await wrapper.find('form').trigger('submit');

      const transform = vi.mocked(form.transform).mock.calls[0][0] as (
        data: Record<string, unknown>,
      ) => Record<string, unknown>;
      const payload = transform({ ...form.data(), new_user: form.new_user });

      expect(form.user_id).toBe('');
      expect(payload.new_user).toEqual({ name: 'Petras Petraitis', email: null });
    });
  });

  describe('public fields and live preview', () => {
    const programmes = [{ id: '1', name: 'Ekonomika', tenant_id: 5, languages: ['lt', 'en'] }];

    it('renders the wide sheet with a visible public section and no disclosure', () => {
      const wrapper = mountSheet({
        dutiable: {
          id: 'd-1',
          duty_id: 'duty-1',
          start_date: '2026-01-01',
          use_original_duty_name: true,
          duty,
        },
        duty: null,
      });

      expect(wrapper.get('form').attributes('data-size')).toBe('wide');
      expect(wrapper.find('[data-testid="assign-extras"]').exists()).toBe(false);
      expect(wrapper.find('details').exists()).toBe(false);

      const publicSection = wrapper.get('[data-testid="assign-public-section"]');
      expect(publicSection.text()).toContain('dutiables.assign.public_section');
      const checkbox = publicSection.get('#use_original_duty_name');
      expect(checkbox.attributes('aria-checked')).toBe('true');
    });

    it('orders non-curator public fields as photo, email, description and hides curator-only fields', () => {
      const wrapper = mountSheet({
        duty: { ...duty, types: [{ id: 6 }] },
        studyPrograms: programmes,
      });
      const section = wrapper.get('[data-testid="assign-public-section"]');
      const fields = section.findAll('label[for]').map((el) => el.attributes('for'));

      expect(fields).toEqual([
        'photo_media',
        'additional_email',
        'term-description',
        'use_original_duty_name',
      ]);
      expect(section.find('[data-testid="assign-study-program"]').exists()).toBe(false);
      expect(section.find('[data-testid="assign-languages"]').exists()).toBe(false);
      expect(section.find('#study_program_note').exists()).toBe(false);
    });

    it('orders curator public fields as programmes, language, photo, note, description, then email', () => {
      const wrapper = mountSheet({
        duty: { ...duty, types: [{ id: 8 }] },
        dutiable: {
          id: 'term-1',
          dutiable_id: 'user-1',
          study_programs: [{ id: '1', name: 'Ekonomika' }],
          languages: ['lt', 'en'],
        },
        studyPrograms: programmes,
      });
      const section = wrapper.get('[data-testid="assign-public-section"]');
      const fields = section.findAll('label[for]').map((el) => el.attributes('for'));

      expect(fields).toEqual([
        'study_programs',
        'assign-languages',
        'photo_media',
        'study_program_note',
        'term-description',
        'additional_email',
        'use_original_duty_name',
      ]);
    });

    it('renders the real public contact card inert inside data-surface="public" and updates live', async () => {
      const wrapper = mountSheet({
        duty: {
          ...duty,
          name: { lt: 'Studentų atstovas', en: 'Student representative' },
          email: 'duty@vusa.lt',
          description: '<p>Pareigybės aprašymas</p>',
          types: [{ id: 8 }],
        },
        dutiable: {
          id: 'term-1',
          duty_id: 'duty-1',
          dutiable_id: 'user-1',
          start_date: '2026-07-01',
          user: { id: 'user-1', name: 'Ieva Petrauskaitė', email: 'ieva.stud@vu.lt' },
          study_programs: [{ id: '1', name: 'Ekonomika' }],
          study_program_note: { lt: '1 grupė', en: 'Group 1' },
          languages: ['lt', 'en'],
          description: { lt: '', en: '' },
        },
        studyPrograms: programmes,
      });

      const preview = wrapper.get('[data-testid="assign-public-preview"]');
      expect(preview.text()).toContain('dutiables.assign.preview_title');

      const publicWrapper = preview.get('[data-surface="public"]');
      expect(publicWrapper.attributes('inert')).toBeDefined();
      expect(publicWrapper.find('[data-slot="public-contact-card"]').exists()).toBe(true);
      expect(publicWrapper.text()).toContain('Ieva Petrauskaitė');
      expect(publicWrapper.text()).toContain('contacts.curator · contacts.mentor');
      expect(publicWrapper.text()).toContain('Ekonomika, 1 grupė');
      expect(publicWrapper.text()).toContain('duty@vusa.lt');
      expect(preview.get('[data-testid="assign-preview-description"]').text()).toContain(
        'Pareigybės aprašymas',
      );

      await wrapper.get('#additional_email').setValue('ieva@vusa.lt');
      expect(publicWrapper.text()).toContain('ieva@vusa.lt');
    });

    it('previews the inflected or the original duty name outside mentoring', async () => {
      const wrapper = mountSheet({
        duty: { ...duty, name: 'Studentų atstovas', types: [{ id: 6 }] },
        dutiable: {
          id: 'term-1',
          duty_id: 'duty-1',
          dutiable_id: 'user-1',
          start_date: '2026-07-01',
          user: { id: 'user-1', name: 'Ieva Petrauskaitė', email: 'ieva.stud@vu.lt' },
        },
      });
      const preview = wrapper.get('[data-testid="assign-public-preview"]');
      expect(preview.text()).toContain('Studentų atstovė');

      await wrapper.get('#use_original_duty_name').trigger('click');
      expect(preview.text()).toContain('Studentų atstovas');
    });

    it('fills missing duty email and description in the preview from the cadences response meta', async () => {
      globalThis.fetch = vi.fn(
        async () =>
          new Response(
            JSON.stringify({
              success: true,
              data: cadences,
              meta: {
                duty: { email: 'meta@vusa.lt', description: { lt: '<p>Iš serverio</p>', en: '' } },
              },
            }),
            { headers: { 'Content-Type': 'application/json' } },
          ),
      );

      const wrapper = mountSheet({ duty: null, user: { id: 'user-9', name: 'Ona' } });
      await wrapper.find('[data-testid="duty-search"]').trigger('click');
      await flushPromises();

      const preview = wrapper.get('[data-testid="assign-public-preview"]');
      expect(preview.text()).toContain('meta@vusa.lt');
      expect(preview.get('[data-testid="assign-preview-description"]').text()).toContain(
        'Iš serverio',
      );
    });

    it('offers and sends a second photo only on an integration coordinator duty', () => {
      vi.mocked(usePage).mockReturnValue(createMockPage({ integrationCoordinatorTypeIds: [31] }));
      const sent = (props: Record<string, unknown>, photo: { id: number } | null = null) => {
        const wrapper = mountSheet(props);
        const transform = vi.mocked(lastForm().transform).mock.calls[0]![0] as (
          data: Record<string, unknown>,
        ) => Record<string, unknown>;
        const empty = { lt: '', en: '' };

        return {
          field: wrapper.find('[for="curator_lead_photo_media"]').exists(),
          payload: transform({
            curator_lead_photo_media: photo,
            description: empty,
            study_program_note: empty,
          }),
        };
      };
      const lead = { ...duty, types: [{ id: 6 }, { id: 31 }] };
      const term = { id: 'term-1', duty_id: 'duty-1', dutiable_id: 'user-1' };

      const coordinator = sent({ duty: { ...duty, types: [{ id: 6 }] } });
      expect(coordinator.field).toBe(false);
      expect(coordinator.payload).not.toHaveProperty('curator_lead_photo_media');

      const withPhoto = { ...term, curator_lead_photo_media: { id: 7 } };
      const cleared = sent({ duty: lead, dutiable: withPhoto });
      expect(cleared.field).toBe(true);
      expect(cleared.payload).toHaveProperty('curator_lead_photo_media', null);

      // Untouched, whether the term was loaded with the photo or without it.
      for (const untouched of [
        sent({ duty: lead, dutiable: term }),
        sent({ duty: lead, dutiable: withPhoto }, { id: 7 }),
      ]) {
        expect(untouched.payload).not.toHaveProperty('curator_lead_photo_media');
      }
    });

    it.each([
      { id: 'user-1', name: 'Ona' },
      { id: 'new', name: 'Ona Nauja', isNew: true },
    ])('drops a photo chosen for $name when another person is picked', async (first) => {
      const wrapper = mountSheet();
      const form = lastForm();
      const search = wrapper.findComponent('[data-testid="member-search"]') as VueWrapper;

      search.vm.$emit('update:modelValue', first);
      await nextTick();
      form.photo_media = { id: 7 };
      form.curator_lead_photo_media = { id: 8 };
      search.vm.$emit('update:modelValue', { id: 'user-2', name: 'Rūta' });
      await nextTick();

      expect(form.user_id).toBe('user-2');
      expect(form.photo_media).toBeNull();
      expect(form.curator_lead_photo_media).toBeNull();
    });

    it('offers a study programme only on a curator duty', () => {
      const plain = mountSheet({
        duty: { ...duty, types: [{ id: 6 }] },
        studyPrograms: programmes,
      });
      const curator = mountSheet({
        duty: { ...duty, types: [{ id: 8 }] },
        studyPrograms: programmes,
      });

      expect(plain.find('[data-testid="assign-study-program"]').exists()).toBe(false);
      expect(curator.find('[data-testid="assign-study-program"]').exists()).toBe(true);
    });

    it('asks for the mentoring language only when the programmes leave it open', async () => {
      const plain = mountSheet({ duty: { ...duty, types: [{ id: 6 }] } });
      const single = mountSheet({
        duty: { ...duty, types: [{ id: 8 }] },
        dutiable: {
          id: 'term-2',
          dutiable_id: 'user-1',
          study_programs: [{ id: 'program-en', name: 'Medicina' }],
        },
        studyPrograms: [{ id: 'program-en', name: 'Medicina', languages: ['en'] }],
      });
      const wrapper = mountSheet({
        duty: { ...duty, types: [{ id: 8 }] },
        dutiable: {
          id: 'term-1',
          dutiable_id: 'user-1',
          study_programs: [
            { id: 'program-en', name: 'Medicina' },
            { id: 'program-pl', name: 'Polonistika' },
          ],
        },
        studyPrograms: [
          { id: 'program-en', name: 'Medicina', languages: ['lt', 'en'] },
          { id: 'program-pl', name: 'Polonistika', languages: ['other'] },
        ],
      });

      expect(single.find('[data-testid="assign-languages"]').exists()).toBe(false);

      expect(plain.find('[data-testid="assign-languages"]').exists()).toBe(false);
      const field = wrapper.get('[data-testid="assign-languages"]');
      expect(field.findAll('button').map((button) => button.text())).toEqual(['Lietuvių', 'Anglų']);
      expect(field.text()).toContain('Nepasirinkus nustatoma pagal studijų programas');

      await field.get('[data-language="en"]').trigger('click');
      await field.get('[data-language="lt"]').trigger('click');
      expect(lastForm().languages).toEqual(['lt', 'en']);
      expect(field.text()).not.toContain('Nepasirinkus');
    });
  });

  it('assigns several programmes and a whole level', () => {
    const wrapper = mountSheet({
      duty: { ...duty, types: [{ id: 8 }] },
      studyPrograms: [
        { id: 'a', name: 'Chemija', degree: 'BA' },
        { id: 'b', name: 'Chemija', degree: 'MA' },
      ],
    });
    const select = wrapper.getComponent(MultiSelect);
    const { options } = select.props() as unknown as { options: { key: string }[] };
    expect(options.map((option) => option.key)).toEqual([
      'level:BA',
      'level:MA',
      'program:a',
      'program:b',
    ]);

    select.vm.$emit('update:modelValue', [options[3], options[1], options[2]]);

    expect(lastForm().study_program_ids).toEqual(['b', 'a']);
    expect(lastForm().study_degrees).toEqual(['MA']);
  });

  describe('create from a member (duty not fixed)', () => {
    const person = { id: 'user-9', name: 'Ona', email: 'ona@vusa.lt' };

    it('asks for the duty and treats the member as fixed', () => {
      const wrapper = mountSheet({ duty: null, user: person });

      expect(wrapper.text()).toContain('entity_actions.add:duty');
      expect(wrapper.find('[data-testid="duty-search"]').exists()).toBe(true);
      expect(wrapper.find('[data-testid="member-search"]').exists()).toBe(false);
      expect(wrapper.text()).toContain('Ona');
    });

    it('posts the chosen duty with the fixed member', async () => {
      const wrapper = mountSheet({ duty: null, user: person });
      const form = lastForm();

      await wrapper.find('[data-testid="duty-search"]').trigger('click');
      await wrapper.find('form').trigger('submit');

      expect(form.duty_id).toBe('duty-7');
      expect(form.user_id).toBe('user-9');
      expect(form.post).toHaveBeenCalledWith('/mocked-route/dutiables.store', expect.any(Object));
    });

    it("only offers study programmes of the chosen duty's tenant", async () => {
      const wrapper = mountSheet({
        duty: null,
        user: person,
        studyPrograms: [
          { id: 1, name: 'Ekonomika', tenant_id: 5 },
          { id: 2, name: 'Fizika', tenant_id: 6 },
        ],
      });

      await wrapper.find('[data-testid="duty-search"]').trigger('click');

      const studyProgram = wrapper.get('[data-testid="assign-study-program"]');
      expect(
        studyProgram
          .getComponent(StudyScopeSelect)
          .props('programs')
          .map((program) => program.name),
      ).toEqual(['Ekonomika']);
    });
  });

  describe('create', () => {
    it('shows the duty context and a member search, not a member banner', () => {
      const wrapper = mountSheet();

      expect(wrapper.find('h2').text()).toBe('Priskirti');
      expect(wrapper.text()).toContain('Pirmininkas');
      expect(wrapper.text()).toContain('VU SA MIF');
      expect(wrapper.find('[data-testid="member-search"]').exists()).toBe(true);
    });

    it("starts on today's Vilnius date, not the UTC one", () => {
      mountSheet();

      expect(lastForm().start_date).toBe('2026-09-20');
    });

    it('posts to the store route with the chosen member', async () => {
      const wrapper = mountSheet({ user: { id: 'user-9', name: 'Ona' } });
      const form = lastForm();

      await wrapper.find('form').trigger('submit');

      expect(form.transform).toHaveBeenCalled();
      expect(form.post).toHaveBeenCalledWith(
        '/mocked-route/dutiables.store',
        expect.objectContaining({ preserveScroll: true }),
      );
      expect(form.user_id).toBe('user-9');
    });

    it('sends an empty description as null, and a written one as translations', async () => {
      const wrapper = mountSheet();
      const form = lastForm();
      await wrapper.find('form').trigger('submit');

      const transform = vi.mocked(form.transform).mock.calls[0][0] as (
        data: Record<string, unknown>,
      ) => Record<string, unknown>;
      const note = { lt: '', en: '' };

      expect(
        transform({ description: { lt: '  ', en: '' }, study_program_note: note }).description,
      ).toBeNull();
      expect(
        transform({ description: { lt: '<p>Sveiki</p>', en: '' }, study_program_note: note })
          .description,
      ).toEqual({ lt: '<p>Sveiki</p>', en: '' });
    });

    it('sends an empty study-programme note as null, and a written one as translations', async () => {
      const wrapper = mountSheet();
      const form = lastForm();
      await wrapper.find('form').trigger('submit');

      const transform = vi.mocked(form.transform).mock.calls[0][0] as (
        data: Record<string, unknown>,
      ) => Record<string, unknown>;
      const description = { lt: '', en: '' };

      expect(
        transform({ description, study_program_note: { lt: ' ', en: '' } }).study_program_note,
      ).toBeNull();
      expect(
        transform({ description, study_program_note: { lt: '1 kursas', en: '' } })
          .study_program_note,
      ).toEqual({ lt: '1 kursas', en: '' });
    });

    it.each([null, 1, 38])('does not warn about an informational seat count of %s', (places) => {
      const wrapper = mountSheet({
        duty: { ...duty, places_to_occupy: places },
        existingTerms: [{ user_id: 'current-holder', start_date: '2026-01-01' }],
      });

      expect(wrapper.find('[data-testid="assign-sheet-full-notice"]').exists()).toBe(false);
    });

    it('hides the danger zone', () => {
      const wrapper = mountSheet();

      expect(wrapper.text()).not.toContain('Ištrinti priskyrimą');
    });
  });

  describe('edit', () => {
    const dutiable = {
      id: 'dutiable-1',
      duty_id: 'duty-1',
      dutiable_id: 'user-1',
      start_date: '2026-01-01',
      end_date: null,
      description: { lt: '<p>Vadovas</p>', en: '' },
      duty: { id: 'duty-1', name: { lt: 'Sekretorius' } },
      user: { id: 'user-1', name: 'Jonas Jonaitis', email: 'jonas@stud.vu.lt' },
    };

    it('shows the member and no search, and reads the description as translations', () => {
      const wrapper = mountSheet({ dutiable, duty: null });

      expect(wrapper.text()).toContain('entity_actions.edit:dutiable');
      expect(wrapper.text()).toContain('Jonas Jonaitis');
      expect(wrapper.text()).toContain('Sekretorius');
      expect(wrapper.find('[data-testid="member-search"]').exists()).toBe(false);
      expect(wrapper.text()).not.toContain('[object Object]');
      expect(lastForm().description).toEqual({ lt: '<p>Vadovas</p>', en: '' });
    });

    it('patches the dutiable on submit', async () => {
      const wrapper = mountSheet({ dutiable, duty: null });
      const form = lastForm();

      await wrapper.find('form').trigger('submit');

      expect(form.patch).toHaveBeenCalledTimes(1);
      expect(vi.mocked(form.patch).mock.calls[0][0]).toContain('/mocked-route/dutiables.update');
    });

    it('moves the term to another duty, and back when the change is cancelled', async () => {
      const wrapper = mountSheet({ dutiable });
      expect(wrapper.find('[data-testid="move-duty"]').exists()).toBe(false);

      await wrapper.get('[data-testid="change-duty"]').trigger('click');
      await wrapper.get('[data-testid="duty-search"]').trigger('click');
      expect(lastForm().duty_id).toBe('duty-7');

      await wrapper.get('[data-testid="change-duty"]').trigger('click');
      expect(lastForm().duty_id).toBe('duty-1');
    });

    describe('quota padalinys', () => {
      const quotaTenants = [{ id: 3, shortname: 'VU SA MIF', quota: 3, occupied: 2 }];
      const submittedPayload = async (wrapper: ReturnType<typeof mount>) => {
        const form = lastForm();
        await wrapper.find('form').trigger('submit');
        const transform = vi.mocked(form.transform).mock.calls[0][0] as (
          data: Record<string, unknown>,
        ) => Record<string, unknown>;

        return transform({ ...form.data() });
      };

      it('is offered only to those who may assign quotas', () => {
        expect(
          mountSheet({ dutiable, duty: null, quotaTenants })
            .find('[data-testid="assign-quota-tenant"]')
            .exists(),
        ).toBe(false);

        const wrapper = mountSheet({
          dutiable: { ...dutiable, tenant_id: 3 },
          duty: null,
          quotaTenants,
          canAssignQuota: true,
        });

        expect(wrapper.find('[data-testid="assign-quota-tenant"]').text()).toContain(
          'VU SA MIF · 2/3',
        );
        expect(lastForm().tenant_id).toBe(3);
      });

      it('sends the chosen padalinys only when the picker is shown', async () => {
        expect(
          await submittedPayload(
            mountSheet({ dutiable, duty: null, quotaTenants, canAssignQuota: true }),
          ),
        ).toHaveProperty('tenant_id', null);

        vi.mocked(useForm).mockClear();
        expect(
          await submittedPayload(mountSheet({ dutiable, duty: null, quotaTenants })),
        ).not.toHaveProperty('tenant_id');
      });
    });

    it('asks before ending the term, then ends it today (Vilnius date)', async () => {
      const wrapper = mountSheet({ dutiable, duty: null });
      const form = lastForm();

      expect(wrapper.findAll('[data-testid="confirm"]')).toHaveLength(0);

      const endButton = wrapper
        .findAll('button')
        .find((b) => b.text().includes('Užbaigti pareigas'));
      await endButton!.trigger('click');
      await wrapper.find('[data-testid="confirm-yes"]').trigger('click');

      expect(form.end_date).toBe('2026-09-20');
      expect(form.patch).toHaveBeenCalled();
    });

    it('asks before deleting the assignment', async () => {
      const wrapper = mountSheet({ dutiable, duty: null });

      const deleteButton = wrapper.findAll('button').find((b) => b.text() === 'common.delete');
      await deleteButton!.trigger('click');

      expect(wrapper.find('[data-testid="confirm"]').exists()).toBe(true);
    });

    it('cannot end a term that has not started', () => {
      const wrapper = mountSheet({
        dutiable: { ...dutiable, start_date: '2027-01-01' },
        duty: null,
      });

      expect(wrapper.findAll('button').some((b) => b.text().includes('Užbaigti pareigas'))).toBe(
        false,
      );
      expect(wrapper.findAll('button').some((b) => b.text() === 'common.delete')).toBe(true);
    });

    it('locks dates and hides moving, ending or deleting for an ex-officio term', () => {
      const wrapper = mountSheet({
        dutiable: { ...dutiable, via_dutiable_id: 'source-1' },
        duty: null,
      });

      expect(wrapper.text()).toContain('Pareigos pagal pareigas (ex-officio)');
      expect(
        wrapper.findAll('input.date').every((input) => input.attributes('disabled') !== undefined),
      ).toBe(true);
      expect(wrapper.text()).not.toContain('Ištrinti priskyrimą');
    });
  });

  describe('live checks', () => {
    const only = ['user_id', 'new_user.email', 'start_date', 'end_date', 'tenant_id'];
    const endpoint = () =>
      vi.mocked(lastForm().withPrecognition).mock.calls[0]![0] as unknown as () => {
        method: string;
      };

    it('waits for both the duty and the person', async () => {
      const wrapper = mountSheet({ duty: null });
      lastForm().isDirty = true;

      await wrapper.get('[data-testid="member-search"]').trigger('click');
      expect(lastForm().validate).not.toHaveBeenCalled();

      await wrapper.get('[data-testid="duty-search"]').trigger('click');
      await nextTick();
      expect(lastForm().validate).toHaveBeenCalledWith(expect.objectContaining({ only }));
      expect(endpoint()().method).toBe('post');
    });

    it('offers the base term checked by default and lets the editor opt out', async () => {
      const wrapper = mountSheet();
      await wrapper.get('[data-testid="member-search"]').trigger('click');
      const [options] = vi.mocked(lastForm().validate).mock.calls.at(-1)! as unknown as [
        {
          onPrecognitionSuccess: (response: { headers: Record<string, string> }) => void;
          onFinish: () => void;
        },
      ];
      options.onPrecognitionSuccess({
        headers: {
          'duty-assignment-options': JSON.stringify({
            base_term_missing: { duty_id: 'base-1', name: 'Tarybos narys' },
            can_add_base_term: true,
          }),
        },
      });
      options.onFinish();
      await nextTick();

      expect(lastForm().add_base_term).toBe(true);
      await wrapper.get('#add_base_term').trigger('click');
      expect(lastForm().add_base_term).toBe(false);
      wrapper.unmount();
    });

    it('checks an edited term against its own record', async () => {
      mountSheet({
        dutiable: {
          id: 'd-1',
          duty_id: 'duty-1',
          dutiable_id: 'u-1',
          start_date: '2026-07-01',
          end_date: null,
          duty,
        },
        duty: null,
      });
      lastForm().isDirty = true;
      lastForm().end_date = '2026-01-01';
      await nextTick();

      expect(lastForm().validate).toHaveBeenCalledWith({ only });
      expect(endpoint()().method).toBe('patch');
    });

    it('leaves an ex officio term alone', async () => {
      mountSheet({
        dutiable: {
          id: 'd-1',
          via_dutiable_id: 'd-0',
          duty_id: 'duty-1',
          dutiable_id: 'u-1',
          start_date: '2026-07-01',
          end_date: null,
          duty,
        },
        duty: null,
      });
      lastForm().isDirty = true;
      lastForm().end_date = '2026-01-01';
      await nextTick();

      expect(lastForm().validate).not.toHaveBeenCalled();
    });
  });
});
