import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import type { CalendarRelatedMeeting } from '@/Components/AdminForms/Calendar/CalendarRelatedMeetingPanel.vue';
import CalendarForm from '@/Components/AdminForms/CalendarForm.vue';
import { text } from '@/mocks/formFixtures';
import { createMockPage } from '@/tests/helpers/createMockPage';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => {
  vi.clearAllMocks();
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      app: { locale: 'lt', url: 'https://www.vusa.test' },
    }),
  );
});

describe('CalendarForm.vue — create tenant default', () => {
  let wrapper: ReturnType<typeof mount>;

  const calendar: CalendarEventForm = {
    title: { lt: '', en: '' },
    date: null,
    end_date: null,
    description: { lt: '', en: '' },
    location: { lt: '', en: '' },
    organizer: { lt: '', en: '' },
    cto_url: { lt: '', en: '' },
    tenant_id: null,
    event_type_id: null,
    facebook_url: '',
    is_draft: false,
    is_all_day: false,
    is_international: false,
    is_remote: false,
    hero_style: 'card',
  };

  function createWrapper(assignableTenants: App.Entities.Tenant[], rememberKey: string) {
    return mount(CalendarForm, {
      shallow: true,
      props: {
        calendar,
        eventTypes: [],
        assignableTenants,
        rememberKey,
        submitUrl: '/mano/calendar',
        submitMethod: 'post',
      },
    });
  }

  afterEach(() => {
    wrapper?.unmount();
  });

  it('prefers VU SA when it is available', () => {
    wrapper = createWrapper(
      [
        { id: 2, shortname: 'VU SA FF', type: 'padalinys' },
        { id: 16, shortname: 'VU SA', type: 'pagrindinis' },
      ] as App.Entities.Tenant[],
      'CreateCalendarMainTenant',
    );

    const vm = wrapper.vm as unknown as { form: { tenant_id: number | null } };
    expect(vm.form.tenant_id).toBe(16);
  });

  it('uses the first available tenant when VU SA is unavailable', () => {
    wrapper = createWrapper(
      [
        { id: 2, shortname: 'VU SA FF', type: 'padalinys' },
        { id: 11, shortname: 'VU SA MIF', type: 'padalinys' },
      ] as App.Entities.Tenant[],
      'CreateCalendarFallbackTenant',
    );

    const vm = wrapper.vm as unknown as { form: { tenant_id: number | null } };
    expect(vm.form.tenant_id).toBe(2);
  });

  it('submits the selected event type and allows clearing it', async () => {
    wrapper = mount(CalendarForm, {
      shallow: true,
      props: {
        calendar,
        eventTypes: [{ id: 5, name: 'Seminaras' }] as unknown as App.Entities.EventType[],
        assignableTenants: [],
        submitUrl: '/mano/calendar',
        submitMethod: 'post',
      },
      global: {
        stubs: {
          FormPage: {
            emits: ['submit'],
            template: `<form @submit.prevent="$emit('submit')"><slot name="aside" /></form>`,
          },
          FormPanel: { template: '<section><slot /></section>' },
          ContentPublishPanel: { template: '<div><slot /></div>' },
          FormFieldWrapper: { template: '<div><slot /></div>' },
          NativeSelect: false,
        },
      },
    });

    const select = wrapper.get('select#event_type');
    const submit = () => wrapper.get('form').trigger('submit');
    await select.setValue('5');
    await submit();
    expect(wrapper.emitted('submit:form')?.at(-1)).toEqual([
      expect.objectContaining({ event_type_id: 5 }),
    ]);

    await select.setValue('');
    await submit();
    expect(wrapper.emitted('submit:form')?.at(-1)).toEqual([
      expect.objectContaining({ event_type_id: null }),
    ]);
  });
});

describe('CalendarForm.vue — public URL status link and meeting integration', () => {
  let wrapper: ReturnType<typeof mount>;

  afterEach(() => {
    wrapper?.unmount();
  });

  function createEditWrapper(
    calendar: Partial<CalendarEventForm> & { id: number },
    readOnly = false,
    meeting: CalendarRelatedMeeting | null = null,
  ) {
    return mount(CalendarForm, {
      shallow: true,
      global: {
        stubs: {
          FormPage: {
            name: 'FormPage',
            props: [
              'mode',
              'disabled',
              'publicUrl',
              'availableLocales',
              'locale',
              'barTitle',
              'title',
            ],
            template:
              '<div><slot name="title-status" /><slot name="locale-addon" /><slot /><slot name="aside" /><slot name="danger-zone" /></div>',
          },
          FormPanel: {
            name: 'FormPanel',
            props: ['title', 'icon'],
            template: '<div data-testid="form-panel"><slot /></div>',
          },
          ContentPublishPanel: {
            name: 'ContentPublishPanel',
            props: ['published', 'callout', 'hidePublishTime', 'disabled'],
            template: '<div><slot /></div>',
          },
          TenantSelectField: {
            name: 'TenantSelectField',
            props: ['modelValue', 'disabled'],
            template: '<div />',
          },
          ImageUpload: {
            name: 'ImageUpload',
            template: '<div />',
          },
          TiptapEditor: {
            name: 'TiptapEditor',
            props: ['disabled'],
            template: '<div />',
          },
          PublicUrlHistoryCard: {
            name: 'PublicUrlHistoryCard',
            template: '<div />',
          },
          PermalinkField: {
            name: 'PermalinkField',
            props: [
              'permalink',
              'baseUrl',
              'viewUrl',
              'changed',
              'keepOldUrl',
              'label',
              'disabled',
            ],
            template: '<div />',
          },
          PermalinkPreviewHint: {
            name: 'PermalinkPreviewHint',
            template: '<div data-testid="permalink-preview-hint" />',
          },
          FormFieldWrapper: {
            props: ['id', 'label'],
            template: '<div :data-field="id"><slot /></div>',
          },
          DateTimePicker: {
            name: 'DateTimePicker',
            props: {
              modelValue: [Date, String],
              clearable: Boolean,
              disabled: Boolean,
            },
            template: '<div />',
          },
          Button: { template: '<slot />' },
          TagMultiSelect: {
            name: 'TagMultiSelect',
            template: '<div />',
          },
        },
      },
      props: {
        calendar: calendar as CalendarEventForm,
        eventTypes: [],
        assignableTenants: [],
        meeting,
        submitUrl: '/mano/calendar/1',
        submitMethod: 'patch',
        readOnly,
      },
    });
  }

  it('uses non-mutating form controls in read-only mode', () => {
    wrapper = createEditWrapper(
      {
        id: 5,
        title: { lt: 'Renginys', en: 'Event' },
        permalink: { lt: 'renginys', en: 'event' },
        description: { lt: '<p>Aprašymas</p>', en: '<p>Description</p>' },
        date: '2026-05-01T10:00:00',
        images: [{ id: 1, name: 'gallery.jpg', url: '/gallery.jpg' }],
        main_image_url: '/main.jpg',
      },
      true,
    );

    expect(wrapper.findComponent({ name: 'FormPage' }).props()).toMatchObject({
      mode: 'view',
      disabled: true,
    });
    expect(wrapper.findComponent({ name: 'ImageUpload' }).exists()).toBe(false);
    expect(wrapper.findComponent({ name: 'TiptapEditor' }).props('disabled')).toBe(true);
    expect(wrapper.findComponent({ name: 'ContentPublishPanel' }).props('disabled')).toBe(true);
  });

  it('links to the URL built from permalink and year once both exist', () => {
    wrapper = createEditWrapper({
      id: 5,
      title: { lt: 'Renginys', en: 'Event' },
      permalink: { lt: 'renginys', en: '' },
      date: '2026-05-01T10:00:00',
      is_draft: false,
    });

    const publicUrl = wrapper.findComponent({ name: 'FormPage' }).props('publicUrl') as string;
    expect(publicUrl).toContain('permalink=renginys');
    expect(publicUrl).toContain('year=2026');
  });

  it('shows no link while the event has no permalink for the active locale yet', () => {
    wrapper = createEditWrapper({
      id: 7,
      title: { lt: 'Renginys', en: 'Event' },
      permalink: { lt: '', en: '' },
      is_draft: false,
    });

    expect(wrapper.findComponent({ name: 'FormPage' }).props('publicUrl')).toBeUndefined();
  });

  it('shows no link before the event has been saved', () => {
    wrapper = createEditWrapper({
      id: 0,
      title: { lt: '', en: '' },
      permalink: { lt: '', en: '' },
      is_draft: false,
    });

    expect(wrapper.findComponent({ name: 'FormPage' }).props('publicUrl')).toBeUndefined();
  });

  it('shows no link for a saved draft, which visitors cannot open', () => {
    wrapper = createEditWrapper({
      id: 5,
      title: { lt: 'Renginys', en: 'Event' },
      permalink: { lt: 'renginys', en: '' },
      date: '2026-05-01T10:00:00',
      is_draft: true,
    });

    expect(wrapper.findComponent({ name: 'FormPage' }).props('publicUrl')).toBeUndefined();
  });

  it('provides form-level LT and EN availableLocales', () => {
    wrapper = createEditWrapper({ id: 5, title: { lt: 'Renginys', en: 'Event' } });

    expect(wrapper.findComponent({ name: 'FormPage' }).props('availableLocales')).toEqual([
      'lt',
      'en',
    ]);
  });

  it.each([
    ['an LT-only event', { is_international: false, title: { lt: 'A', en: '' } }, 0],
    ['no English title', { is_international: true, title: { lt: 'A', en: '' } }, 1],
    [
      'no English description',
      {
        is_international: true,
        title: { lt: 'A', en: 'B' },
        description: { lt: '<p>Tekstas</p>', en: '<p></p>' },
      },
      1,
    ],
    [
      'an emptied Lithuanian description',
      {
        is_international: true,
        title: { lt: 'A', en: 'B' },
        description: { lt: '<p></p>', en: '' },
      },
      0,
    ],
  ])('counts the English texts an event still needs: %s', (_, calendar, missing) => {
    wrapper = createEditWrapper({ id: 5, ...calendar } as unknown as Partial<CalendarEventForm> & {
      id: number;
    });

    expect(
      (wrapper.vm as unknown as { missingLocaleCounts: { en: number } }).missingLocaleCounts.en,
    ).toBe(missing);
  });

  it('follows the typed title in the heading but keeps the saved one in the bar', async () => {
    wrapper = createEditWrapper({ id: 5, title: { lt: 'Išsaugotas renginys', en: '' } });
    const vm = wrapper.vm as unknown as { form: { title: { lt: string } } };

    vm.form.title.lt = 'Pakeistas pavadinimas';
    await wrapper.vm.$nextTick();

    expect(wrapper.findComponent({ name: 'FormPage' }).props('barTitle')).toBe(
      'Išsaugotas renginys',
    );
    expect(wrapper.findComponent({ name: 'FormPage' }).props('title')).toBe(
      'Pakeistas pavadinimas',
    );
  });

  it('stores the status segment as the inverse draft flag', async () => {
    wrapper = createEditWrapper({ id: 5, is_draft: false });
    const vm = wrapper.vm as unknown as { form: { is_draft: boolean } };

    expect(vm.form.is_draft).toBe(false);
    expect(wrapper.findComponent({ name: 'ContentPublishPanel' }).props('published')).toBe(true);

    wrapper.findComponent({ name: 'ContentPublishPanel' }).vm.$emit('update:published', false);
    await wrapper.vm.$nextTick();

    expect(vm.form.is_draft).toBe(true);
  });

  it.each([
    [false, true],
    [true, false],
  ])(
    'offers to create a meeting only where the event can be edited (read-only: %s)',
    (readOnly, isOffered) => {
      vi.mocked(usePage).mockReturnValue(
        createMockPage({
          app: { locale: 'lt', url: 'https://www.vusa.test' },
          auth: { can: { create: { meeting: true } } },
        }),
      );
      wrapper = createEditWrapper({ id: 8, title: { lt: 'Renginys', en: '' } }, readOnly);

      expect(wrapper.text().includes('meetings.announce.create_from_event')).toBe(isOffered);
    },
  );

  it('keeps linking to the saved page while the address is being changed', async () => {
    wrapper = createEditWrapper({
      id: 5,
      title: text('Renginys') as never,
      permalink: text('renginys') as never,
      date: '2026-05-01T10:00:00',
      is_draft: false,
    });
    const field = wrapper.findComponent({ name: 'PermalinkField' });
    expect(field.props('changed')).toBe(false);

    field.vm.$emit('update:permalink', 'naujas-adresas');
    await wrapper.vm.$nextTick();

    expect(field.props()).toMatchObject({ changed: true, keepOldUrl: true });
    expect(wrapper.findComponent({ name: 'FormPage' }).props('publicUrl')).toContain(
      'permalink=renginys',
    );
  });

  it('displays a quick status tag next to the language switcher when announcing a meeting', () => {
    wrapper = createEditWrapper(
      {
        id: 5,
        title: { lt: 'Renginys', en: 'Event' },
      },
      false,
      {
        id: 'meeting-123',
        type: 'in-person',
        title_noun: 'posėdis',
        is_joint: false,
        institution_name: 'VU SA Valdyba',
        start_time: '2026-05-01 10:00:00',
        trashed: false,
        agenda_items_count: 3,
      },
    );

    const meetingTag = wrapper.find('a[title="Peržiūrėti posėdį naujame lange"]');
    expect(meetingTag.exists()).toBe(true);
    expect(meetingTag.attributes('target')).toBe('_blank');
    expect(meetingTag.text()).toContain('Susietas su posėdžiu');
  });

  it('renders the announced meeting details in the sider panel', () => {
    wrapper = createEditWrapper(
      {
        id: 5,
        title: { lt: 'Renginys', en: 'Event' },
      },
      false,
      {
        id: 'meeting-123',
        type: 'in-person',
        title_noun: 'posėdis',
        is_joint: false,
        institution_name: 'VU SA Valdyba',
        start_time: '2026-05-01 10:00:00',
        trashed: false,
        agenda_items_count: 3,
      },
    );

    expect(wrapper.findComponent({ name: 'CalendarRelatedMeetingPanel' }).props()).toMatchObject({
      meeting: expect.objectContaining({
        institution_name: 'VU SA Valdyba',
        agenda_items_count: 3,
      }),
    });
  });

  it('configures the end date picker as clearable', () => {
    wrapper = createEditWrapper({
      id: 5,
      date: '2026-05-01 10:00:00',
      end_date: '2026-05-01 12:00:00',
    });
    const pickers = wrapper.findAllComponents({ name: 'DateTimePicker' });
    expect(pickers[1].props('clearable')).toBe(true);
  });
});

describe('CalendarForm.vue — all-day default', () => {
  let wrapper: ReturnType<typeof mount>;

  const calendar: CalendarEventForm = {
    title: { lt: '', en: '' },
    date: null,
    end_date: null,
    description: { lt: '', en: '' },
    location: { lt: '', en: '' },
    organizer: { lt: '', en: '' },
    cto_url: { lt: '', en: '' },
    tenant_id: null,
    event_type_id: null,
    facebook_url: '',
    is_draft: false,
    is_all_day: false,
    is_international: false,
    is_remote: false,
    hero_style: 'card',
  };

  interface FormVm {
    form: { date: string | null; end_date: string | null; is_all_day: boolean };
    isAllDayTouched: boolean;
  }

  function createWrapper(rememberKey: string) {
    return mount(CalendarForm, {
      global: {
        stubs: {
          FormPage: { template: '<form @submit.prevent><slot /></form>' },
          FormPanel: true,
          DateTimePicker: true,
          TiptapEditor: true,
          PermalinkPreviewHint: true,
        },
      },
      props: {
        calendar,
        eventTypes: [],
        assignableTenants: [],
        rememberKey,
        submitUrl: '/mano/calendar',
        submitMethod: 'post',
      },
    });
  }

  afterEach(() => {
    wrapper?.unmount();
  });

  it('defaults to all-day once a new event starts and ends at midnight', async () => {
    wrapper = createWrapper('CreateCalendarAllDayMultiDay');
    const vm = wrapper.vm as unknown as FormVm;

    vm.form.date = '2026-08-25 00:00:00';
    vm.form.end_date = '2026-08-27 00:00:00';
    await wrapper.vm.$nextTick();

    expect(vm.form.is_all_day).toBe(true);

    vm.form.end_date = null;
    await wrapper.vm.$nextTick();
    expect(vm.form.is_all_day).toBe(false);
  });

  it.each([
    ['a camp', '2026-08-28 18:00:00', '2026-08-30 12:00:00'],
    ['a night', '2026-08-28 22:00:00', '2026-08-29 02:00:00'],
    ['a late end at midnight', '2026-08-28 18:00:00', '2026-08-29 00:00:00'],
  ])('keeps the hours of %s spanning several days', async (_, start, end) => {
    wrapper = createWrapper(`CreateCalendarTimed${start}${end}`);
    const vm = wrapper.vm as unknown as FormVm;

    vm.form.date = start;
    vm.form.end_date = end;
    await wrapper.vm.$nextTick();

    expect(vm.form.is_all_day).toBe(false);
  });

  it('leaves a same-day event timed', async () => {
    wrapper = createWrapper('CreateCalendarAllDaySameDay');
    const vm = wrapper.vm as unknown as FormVm;

    vm.form.date = '2026-08-25 09:00:00';
    vm.form.end_date = '2026-08-25 17:00:00';
    await wrapper.vm.$nextTick();

    expect(vm.form.is_all_day).toBe(false);
  });

  it('preserves the checkbox choice when the dates later have no times', async () => {
    wrapper = createWrapper('CreateCalendarAllDayTouched');
    const vm = wrapper.vm as unknown as FormVm;

    const checkbox = wrapper.get('button#is_all_day[role="checkbox"]');
    expect(wrapper.get('label[for="is_all_day"]').exists()).toBe(true);
    await checkbox.trigger('click');
    expect(vm.form.is_all_day).toBe(true);
    await checkbox.trigger('click');
    vm.form.date = '2026-08-25 00:00:00';
    vm.form.end_date = '2026-08-27 00:00:00';
    await wrapper.vm.$nextTick();

    expect(vm.form.is_all_day).toBe(false);
  });
});

describe('CalendarForm.vue — event type from title', () => {
  let wrapper: ReturnType<typeof mount>;

  const eventTypes = [
    { id: 1, slug: 'posedis', name: 'Posėdis' },
    { id: 2, slug: 'mokymai', name: 'Mokymai' },
  ] as unknown as App.Entities.EventType[];

  interface FormVm {
    form: { title: { lt: string; en: string }; event_type_id: number | null };
    isEventTypeTouched: boolean;
    isEventTypeSuggested: boolean;
    eventTypeFlashKey: number;
  }

  function createWrapper(rememberKey: string, eventTypeId: number | null = null) {
    return mount(CalendarForm, {
      shallow: true,
      props: {
        calendar: {
          title: { lt: '', en: '' },
          date: null,
          end_date: null,
          tenant_id: null,
          event_type_id: eventTypeId,
          is_draft: false,
          is_all_day: false,
          is_international: false,
          is_remote: false,
          hero_style: 'card',
        } as unknown as CalendarEventForm,
        eventTypes,
        assignableTenants: [],
        rememberKey,
        submitUrl: '/mano/calendar',
        submitMethod: 'post',
      },
    });
  }

  afterEach(() => {
    wrapper?.unmount();
  });

  it('follows the title until it no longer matches', async () => {
    wrapper = createWrapper('CreateCalendarTypeFollows');
    const vm = wrapper.vm as unknown as FormVm;

    vm.form.title.lt = 'Fakulteto tarybos posėdis';
    await wrapper.vm.$nextTick();
    expect(vm.form.event_type_id).toBe(1);
    expect(vm.isEventTypeSuggested).toBe(true);

    vm.form.title.lt = 'Vadovų mokymai';
    await wrapper.vm.$nextTick();
    expect(vm.form.event_type_id).toBe(2);
    // Each new suggestion replays the flash; typing on within the same match does not.
    expect(vm.eventTypeFlashKey).toBe(2);

    vm.form.title.lt = 'Vadovų mokymai II';
    await wrapper.vm.$nextTick();
    expect(vm.eventTypeFlashKey).toBe(2);

    vm.form.title.lt = 'Kalėdinis vakarėlis';
    await wrapper.vm.$nextTick();
    expect(vm.form.event_type_id).toBeNull();
    expect(vm.isEventTypeSuggested).toBe(false);
  });

  it('keeps a type the admin picked and drops the automatic mark', async () => {
    wrapper = createWrapper('CreateCalendarTypePicked');
    const vm = wrapper.vm as unknown as FormVm;

    vm.form.title.lt = 'Fakulteto tarybos posėdis';
    await wrapper.vm.$nextTick();

    vm.form.event_type_id = 2;
    vm.isEventTypeTouched = true;
    vm.form.title.lt = 'Fakulteto tarybos posėdis, antra dalis';
    await wrapper.vm.$nextTick();

    expect(vm.form.event_type_id).toBe(2);
    expect(vm.isEventTypeSuggested).toBe(false);
  });

  it('keeps the type an event was saved with', async () => {
    wrapper = createWrapper('CreateCalendarTypeSaved', 2);
    const vm = wrapper.vm as unknown as FormVm;

    vm.form.title.lt = 'Fakulteto tarybos posėdis';
    await wrapper.vm.$nextTick();

    expect(vm.form.event_type_id).toBe(2);
  });
});

describe('CalendarForm.vue — optional fields', () => {
  let wrapper: ReturnType<typeof mount>;

  function createWrapper(
    calendar: Record<string, unknown> = {},
    props: Record<string, unknown> = {},
  ) {
    return mount(CalendarForm, {
      shallow: true,
      props: {
        calendar: {
          id: 5,
          title: { lt: 'Renginys', en: '' },
          date: '2026-05-01 10:00:00',
          ...calendar,
        } as unknown as CalendarEventForm,
        eventTypes: [],
        assignableTenants: [],
        submitUrl: '/mano/calendar/5',
        submitMethod: 'patch',
        ...props,
      },
      global: {
        stubs: {
          FormPage: { template: '<div><slot /><slot name="aside" /></div>' },
          FormPanel: {
            name: 'FormPanel',
            props: ['title', 'collapsible', 'summary', 'invalid'],
            template: '<section><slot /></section>',
          },
          ContentPublishPanel: { template: '<div data-testid="publish"><slot /></div>' },
          FormFieldWrapper: {
            props: ['id', 'hint'],
            template: '<div :data-field="id"><slot /></div>',
          },
          FormFillActions: false,
          FillActionButton: false,
          Button: { template: '<button type="button"><slot /></button>' },
          CalendarGalleryField: { template: '<div data-field="images" />' },
          Input: { props: ['modelValue'], template: '<input>' },
        },
      },
    });
  }

  const hasField = (id: string) => wrapper.find(`[data-field="${id}"]`).exists();

  afterEach(() => wrapper?.unmount());

  it.each(['images', 'facebook_url'])('reveals %s with its own button', async (field) => {
    wrapper = createWrapper();
    expect(hasField(field)).toBe(false);

    await wrapper.get(`[data-testid="form-fill-${field}"]`).trigger('click');

    expect(hasField(field)).toBe(true);
    expect(wrapper.find(`[data-testid="form-fill-${field}"]`).exists()).toBe(false);
    expect(wrapper.findAll('[data-slot="form-fill-actions"] li')).toHaveLength(1);
  });

  it('shows filled fields without a button, whichever language holds the link', () => {
    wrapper = createWrapper({
      end_date: '2026-05-01 12:00:00',
      cto_url: { lt: '', en: 'https://example.test' },
      facebook_url: 'https://facebook.com/events/1',
      images: [{ id: 1, url: '/a.jpg' }],
    });

    expect(['end_date', 'cto_url', 'facebook_url', 'images'].every(hasField)).toBe(true);
    expect(wrapper.find('[data-slot="form-fill-actions"]').exists()).toBe(false);
  });

  it('reveals the end date and keeps it once emptied', async () => {
    wrapper = createWrapper();
    await wrapper.get('[data-testid="calendar-add-end"]').trigger('click');
    expect(hasField('end_date')).toBe(true);

    const vm = wrapper.vm as unknown as { form: { end_date: string | null } };
    vm.form.end_date = null;
    await wrapper.vm.$nextTick();
    expect(hasField('end_date')).toBe(true);
  });

  interface DatesVm {
    form: { date: string | null; end_date: string | null; is_all_day: boolean };
    endDate: Date | null;
  }

  it('suggests an end an hour after the start and moves it with the start', async () => {
    wrapper = createWrapper();
    const vm = wrapper.vm as unknown as DatesVm;
    await wrapper.get('[data-testid="calendar-add-end"]').trigger('click');
    expect(vm.form.end_date).toContain('2026-05-01 11:00');

    vm.form.date = '2026-05-02 23:30:00';
    await wrapper.vm.$nextTick();
    expect(vm.form.end_date).toContain('2026-05-03 00:30');
  });

  it('fills the end once a start is chosen', async () => {
    wrapper = createWrapper({ date: null });
    const vm = wrapper.vm as unknown as DatesVm;
    await wrapper.get('[data-testid="calendar-add-end"]').trigger('click');
    expect(vm.form.end_date).toBeNull();

    vm.form.date = '2026-05-02 10:00:00';
    await wrapper.vm.$nextTick();
    expect(vm.form.end_date).toContain('2026-05-02 11:00');
  });

  it('leaves an end the author set or cleared alone', async () => {
    wrapper = createWrapper();
    const vm = wrapper.vm as unknown as DatesVm;
    await wrapper.get('[data-testid="calendar-add-end"]').trigger('click');

    vm.endDate = null;
    vm.form.date = '2026-05-02 10:00:00';
    await wrapper.vm.$nextTick();
    expect(vm.form.end_date).toBeNull();
  });

  it('does not take a suggested end past midnight for an all-day event', async () => {
    wrapper = createWrapper(
      { id: undefined, date: '2026-05-01 23:30:00' },
      { rememberKey: 'CreateCalendarLate' },
    );
    const vm = wrapper.vm as unknown as DatesVm;
    await wrapper.get('[data-testid="calendar-add-end"]').trigger('click');
    await wrapper.vm.$nextTick();

    expect(vm.form.end_date).toContain('2026-05-02 00:30');
    expect(vm.form.is_all_day).toBeFalsy();
  });

  it('opens a hidden field that fails validation', async () => {
    wrapper = createWrapper();
    const vm = wrapper.vm as unknown as { form: { errors: Record<string, string> } };
    vm.form.errors = { facebook_url: 'Netinkama nuoroda' };
    await wrapper.vm.$nextTick();

    expect(hasField('facebook_url')).toBe(true);
  });

  it('always offers the event link, and shows it to a read-only viewer only when set', () => {
    wrapper = createWrapper();
    expect(hasField('cto_url')).toBe(true);
    wrapper.unmount();

    wrapper = createWrapper({}, { readOnly: true });
    expect(hasField('cto_url')).toBe(false);
  });

  it.each([
    [
      { is_draft: false, is_international: false },
      'Renginys rodomas tik lietuviškos svetainės kalendoriuje.',
      null,
    ],
    [
      { is_draft: true, is_international: false },
      'bus rodomas tik lietuviškos svetainės kalendoriuje.',
      null,
    ],
    [
      { is_draft: false, is_international: true, title: { lt: 'A', en: 'B' } },
      'Renginys rodomas lietuviškos ir angliškos svetainės',
      null,
    ],
    [
      { is_draft: false, is_international: true, title: { lt: 'A', en: '' } },
      'Renginys rodomas lietuviškos ir angliškos svetainės',
      'Įrašyk pavadinimą anglų kalba',
    ],
  ])('says where the event appears for %j', (calendar, where, englishNote) => {
    wrapper = createWrapper(calendar);
    const { statusCallout } = wrapper.vm as unknown as { statusCallout: string };

    expect(statusCallout).toContain(where);
    expect(statusCallout.includes('Įrašyk pavadinimą anglų kalba')).toBe(englishNote !== null);
  });

  it.each([
    ['read-only forms', { readOnly: true }],
    [
      'a meeting-owned time',
      {
        meeting: {
          id: 'm1',
          title: 'Posėdis',
          start_time: '',
          trashed: false,
          agenda_items_count: 0,
          institution_name: null,
        },
      },
    ],
  ])('offers no end date in %s', (_, props) => {
    wrapper = createWrapper({}, props);

    expect(wrapper.find('[data-testid="calendar-add-end"]').exists()).toBe(false);
  });

  it('offers no fill buttons to a read-only viewer', () => {
    wrapper = createWrapper({}, { readOnly: true });

    expect(wrapper.find('[data-slot="form-fill-actions"]').exists()).toBe(false);
  });

  it('hides the address of a remote event but keeps its value', async () => {
    wrapper = createWrapper({ location: { lt: 'Universiteto g. 3', en: '' } });
    expect(wrapper.find('input#location').exists()).toBe(true);

    const vm = wrapper.vm as unknown as {
      isRemote: boolean;
      form: { location: { lt: string }; is_remote: boolean };
    };
    vm.isRemote = true;
    await wrapper.vm.$nextTick();

    expect(wrapper.find('input#location').exists()).toBe(false);
    expect(vm.form).toMatchObject({ is_remote: true, location: { lt: 'Universiteto g. 3' } });
  });

  it('keeps the type and audience with publishing and collapses the two settings panels', () => {
    wrapper = createWrapper({ organizer: { lt: 'VU SA MIF', en: '' }, is_international: false });

    expect(wrapper.find('[data-testid="publish"] [data-field="event_type"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="publish"] [data-field="audience"]').exists()).toBe(true);
    const panels = wrapper.findAllComponents({ name: 'FormPanel' });
    expect(panels.map((panel) => [panel.props('title'), panel.props('collapsible')])).toEqual([
      ['Renginio nustatymai', ''],
      ['Papildomi nustatymai', ''],
    ]);
    expect(panels.map((panel) => panel.props('summary'))[0]).toBe('VU SA MIF');
  });

  it('round-trips stored wall-clock dates through the picker without shifting the time', () => {
    // 2026-01-01 00:30 in Europe/Vilnius (UTC+2) is 2025-12-31T22:30:00Z.
    wrapper = createWrapper({
      date: '2026-01-01 00:30',
      end_date: '2026-01-01 02:15:00',
    });

    const vm = wrapper.vm as unknown as {
      eventYear: number;
      startDate: Date | null | undefined;
      endDate: Date | null | undefined;
      form: { date: string | null; end_date: string | null };
    };

    expect(vm.eventYear).toBe(2026);
    expect(vm.startDate).toBeInstanceOf(Date);
    expect(vm.endDate).toBeInstanceOf(Date);

    // Mirror DateTimePicker changing only the calendar day while keeping the current hours/minutes.
    const pickedStart = vm.startDate!;
    const pickedEnd = vm.endDate!;
    vm.startDate = new Date(
      pickedStart.getFullYear(),
      pickedStart.getMonth(),
      pickedStart.getDate() + 1,
      pickedStart.getHours(),
      pickedStart.getMinutes(),
    );
    vm.endDate = pickedEnd;
    expect(vm.form.date).toBe('2026-01-02 00:30:00');
    expect(vm.form.end_date).toBe('2026-01-01 02:15:00');

    vm.startDate = null;
    vm.endDate = undefined;
    expect(vm.form.date).toBeNull();
    expect(vm.form.end_date).toBeNull();
  });
});

describe('CalendarForm.vue — a new event', () => {
  let wrapper: ReturnType<typeof mount>;

  interface FormVm {
    form: {
      title: { lt: string };
      date: string | null;
      end_date: string | null;
      meeting_id: string | null;
    };
    pickedMeeting: unknown;
    showEndDate: boolean;
    isTimingLocked: boolean;
    reveal: (field: string) => Promise<void>;
  }

  beforeEach(() => {
    wrapper = mount(CalendarForm, {
      shallow: true,
      global: {
        stubs: {
          FormPage: {
            name: 'FormPage',
            props: ['title', 'barTitle'],
            template: '<div><slot /><slot name="aside" /></div>',
          },
          FormFieldWrapper: {
            props: ['id', 'label'],
            template: '<div :data-field="id" :data-label="label"><slot /></div>',
          },
        },
      },
      props: {
        calendar: {
          title: { lt: '', en: '' },
          date: null,
          end_date: null,
        } as unknown as CalendarEventForm,
        eventTypes: [],
        assignableTenants: [],
        rememberKey: 'CreateCalendarNew',
        submitUrl: '/mano/calendar',
        submitMethod: 'post',
      },
    });
  });

  afterEach(() => wrapper.unmount());

  it('names itself after the typed title', async () => {
    const page = wrapper.findComponent({ name: 'FormPage' });
    expect(page.props('title')).toBe('entity_actions.new:calendar');

    (wrapper.vm as unknown as FormVm).form.title.lt = 'Pirmakursių stovykla';
    await wrapper.vm.$nextTick();

    expect(page.props('title')).toBe('Pirmakursių stovykla');
    expect(page.props('barTitle')).toBe('entity_actions.new:calendar');
  });

  it('calls the date the event time until there is an end', async () => {
    expect(wrapper.get('[data-field="date"]').attributes('data-label')).toBe('Renginio laikas');

    await (wrapper.vm as unknown as FormVm).reveal('end_date');

    expect(wrapper.get('[data-field="date"]').attributes('data-label')).toBe('Renginio pradžia');
  });

  it('takes the time from a chosen meeting and frees it once the meeting is removed', async () => {
    const vm = wrapper.vm as unknown as FormVm;
    await vm.reveal('end_date');

    vm.pickedMeeting = {
      recordId: 'meeting-1',
      title: 'Parlamento posėdis',
      raw: { start_time_formatted: '2026-10-14 19:00' },
    };
    await wrapper.vm.$nextTick();

    expect(vm.form).toMatchObject({
      meeting_id: 'meeting-1',
      date: '2026-10-14 19:00:00',
      end_date: null,
    });
    expect(vm.isTimingLocked).toBe(true);
    expect(vm.showEndDate).toBe(false);

    vm.pickedMeeting = null;
    await wrapper.vm.$nextTick();

    expect(vm.form.meeting_id).toBeNull();
    expect(vm.isTimingLocked).toBe(false);
  });
});

describe('CalendarForm.vue — submitted payload keys', () => {
  let wrapper: ReturnType<typeof mount>;

  // Top-level keys validated by CalendarRequest + StoreCalendarRequest / UpdateCalendarRequest.
  const sharedRuleKeys = [
    'title',
    'permalink',
    'description',
    'location',
    'organizer',
    'cto_url',
    'facebook_url',
    'date',
    'end_date',
    'tenant_id',
    'event_type_id',
    'is_draft',
    'is_all_day',
    'is_international',
    'is_remote',
    'hero_style',
    'main_image_media',
    'images',
    'tags',
  ];

  const editPayloadFromServer = {
    id: 42,
    title: { lt: 'Renginys', en: 'Event' },
    permalink: { lt: 'renginys', en: 'event' },
    description: { lt: '<p>Tekstas</p>', en: '<p>Text</p>' },
    location: { lt: 'Vilnius', en: 'Vilnius' },
    organizer: { lt: 'VU SA', en: 'VU SR' },
    cto_url: { lt: 'https://vusa.lt', en: '' },
    facebook_url: 'https://www.facebook.com/events/1',
    date: '2026-05-01 10:00:00',
    end_date: '2026-05-01 12:00:00',
    tenant_id: 1,
    event_type_id: 2,
    meeting_id: 'meeting-1',
    is_draft: false,
    is_all_day: false,
    is_international: true,
    is_remote: false,
    hero_style: 'card',
    main_image_media: { id: 9, url: '/main.jpg', thumb: '/main-thumb.jpg', focal_point: null },
    main_image_focal_point: '50% 30%',
    main_image_url: '/main.jpg',
    images: [{ id: 1, name: 'gallery.jpg', url: '/gallery.jpg', status: 'finished' }],
    tags: [3, 4],
    tenant: { id: 1, shortname: 'VU SA' },
    public_urls: [{ id: 1, url: 'https://vusa.lt/old', locale: 'lt' }],
    legacy_date_urls: { lt: 'https://vusa.lt/legacy', en: null },
    registration_form_id: 7,
    created_at: '2026-01-01 00:00:00',
    updated_at: '2026-01-02 00:00:00',
    deleted_at: null,
  } as unknown as CalendarEventForm;

  afterEach(() => wrapper?.unmount());

  it.each([
    [
      'post' as const,
      'StoreCalendarRequest',
      [...sharedRuleKeys, 'meeting_id'],
      'CreateCalendarKeys',
    ],
    ['patch' as const, 'UpdateCalendarRequest', [...sharedRuleKeys, 'keep_old_url'], undefined],
  ])(
    'submits only keys with a server rule on %s (%s)',
    async (submitMethod, _request, serverRuleKeys, rememberKey) => {
      wrapper = mount(CalendarForm, {
        shallow: true,
        props: {
          calendar: editPayloadFromServer,
          eventTypes: [],
          assignableTenants: [],
          rememberKey,
          submitUrl: submitMethod === 'post' ? '/mano/calendar' : '/mano/calendar/42',
          submitMethod,
        },
        global: {
          stubs: {
            FormPage: {
              emits: ['submit'],
              template: '<form @submit.prevent="$emit(\'submit\')"><slot /></form>',
            },
          },
        },
      });

      await wrapper.get('form').trigger('submit');

      const submittedForm = wrapper.emitted('submit:form')?.[0]?.[0] as {
        data: () => Record<string, unknown>;
      };
      const submitted = submittedForm.data();

      expect(Object.keys(submitted).sort()).toEqual([...serverRuleKeys].sort());
      expect(submitted.images).toEqual([]);
      expect(submitted.main_image_media).toMatchObject({ id: 9, focal_point: '50% 30%' });
    },
  );
});
