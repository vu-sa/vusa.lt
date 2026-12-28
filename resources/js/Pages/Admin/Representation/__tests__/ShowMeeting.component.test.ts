import { router, WhenVisible } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import * as i18n from 'laravel-vue-i18n';
import { describe, it, expect, vi, beforeEach, afterEach } from 'vite-plus/test';

import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import ShowMeeting from '@/Pages/Admin/Representation/ShowMeeting.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';
import { ActionType, AgendaItemType, MeetingKind, MeetingType } from '@/Types/enums';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => {
  stubGlobal('route', (name?: string, params?: unknown) =>
    name === undefined
      ? { current: () => false }
      : `/mocked/${name}${params ? `?${new URLSearchParams(params as Record<string, string>).toString()}` : ''}`,
  );
});

const stubs = {
  ...commonStubs,
  ActivityLogSheet: { template: '<div data-testid="activity-log" />' },
  UsersAvatarGroup: {
    props: ['users', 'max', 'size'],
    template:
      '<div data-testid="users-avatar-group" :data-user-ids="users.map(user => user.id).join(\',\')" />',
  },
  MeetingAgendaList: {
    name: 'MeetingAgendaList',
    props: ['agendaItems', 'meetingId', 'missingActions'],
    emits: ['add'],
    template:
      '<div data-testid="agenda-list"><button data-testid="paste-agenda" @click="$emit(\'add\', \'paste\')">Įklijuoti darbotvarkę</button></div>',
  },
  DiscussionPanel: { template: '<div />' },
  FileableFilesPanel: { name: 'FileableFilesPanel', template: '<div data-testid="files-panel" />' },
  TaskManager: { name: 'TaskManager', template: '<div data-testid="task-manager" />' },
  MeetingDocumentsPanel: {
    name: 'MeetingDocumentsPanel',
    template: '<div data-testid="documents-panel" />',
  },
  MeetingForm: { name: 'MeetingForm', props: ['open'], template: '<div />' },
  AddAgendaItemsSheet: {
    name: 'AddAgendaItemsSheet',
    props: { open: Boolean, initialMode: String, meetingId: String, recentAgendas: Array },
    template: '<div data-testid="add-agenda-sheet" :data-open="open" :data-mode="initialMode" />',
  },
  AnnounceMeetingDialog: { template: '<div />' },
  RecordActivity: {
    name: 'RecordActivity',
    emits: ['cancelEmpty'],
    template: '<div data-testid="record-activity" />',
  },
};

type PageProps = InstanceType<typeof ShowMeeting>['$props'];
type Meeting = PageProps['meeting'];
type FullAgendaItem = Extract<Meeting['agenda_items'][number], { votes: unknown[] }>;
type Institution = Meeting['institutions'][number];
type Representative = PageProps['representatives'][number];
type Task = NonNullable<PageProps['tasks']>[number];

const makeAgendaItem = (overrides: Partial<FullAgendaItem> = {}): FullAgendaItem => ({
  id: 'a1',
  order: 1,
  title: 'Studijų klausimai',
  type: AgendaItemType.Informational,
  is_private: false,
  brought_by_students: false,
  start_time: null,
  end_time: null,
  votes: [],
  comments_count: 0,
  has_notes: false,
  can: { update: true, delete: true },
  ...overrides,
});

const makeInstitution = (overrides: Partial<Institution> = {}): Institution => ({
  id: 'i1',
  name: 'VU SA MIF',
  tenant_id: null,
  is_active: true,
  tenant: null,
  ...overrides,
});

const makeRepresentative = (overrides: Partial<Representative> = {}): Representative => ({
  id: 'u1',
  name: 'Jonas Jonaitis',
  email: 'jonas@example.com',
  phone: null,
  pronouns: null,
  show_pronouns: false,
  profile_photo_path: null,
  profile_photo_focal_point: null,
  ...overrides,
});

const makeTask = (overrides: Partial<Task> = {}): Task => ({
  id: 't1',
  name: 'Papildyk posėdžio darbotvarkę',
  description: null,
  due_date: null,
  completed_at: null,
  cancelled_at: null,
  created_at: '2026-03-01T09:00:00.000Z',
  updated_at: '2026-03-01T09:00:00.000Z',
  action_type: ActionType.Manual,
  metadata: null,
  progress: null,
  is_overdue: false,
  can_be_manually_completed: true,
  can_update: true,
  icon: 'clipboard-check',
  color: 'zinc',
  taskable: { id: 'meet1', name: 'Senato posėdis', type: 'meeting' },
  taskable_type: 'meeting',
  taskable_id: 'meet1',
  users: [],
  ...overrides,
});

const baseMeeting: Meeting = {
  id: 'meet1',
  title: 'Senato posėdis',
  start_time: '2026-03-04T10:00:00.000Z',
  end_time: null,
  created_at: '2026-03-01T09:00:00.000Z',
  updated_at: '2026-03-01T09:00:00.000Z',
  type: MeetingType.InPerson,
  meeting_kind: null,
  inherited_meeting_kind: MeetingKind.Sitting,
  agenda_template_schemas: [],
  title_noun: 'posėdis',
  description: { lt: '', en: '' },
  institutions: [],
  agenda_items: [makeAgendaItem(), makeAgendaItem({ id: 'a2', order: 2 })],
  sharepointPath: null,
  sharepointFolderUrl: null,
  has_calendar_event: false,
  type_label: 'Gyvas posėdis',
};

const createWrapper = (overrides: Partial<PageProps> = {}) => {
  const props: PageProps = {
    meeting: baseMeeting,
    representatives: [],
    incompleteTasksCount: 0,
    files: [],
    availableInstitutionsForAttach: [],
    readOnly: false,
    publicVisibility: { mode: 'internal', url: null },
    abilities: {
      update: true,
      delete: true,
      discard: false,
      createAgendaItems: true,
      reorderAgendaItems: true,
      attachInstitution: true,
      linkDocuments: true,
      pickDocuments: true,
    },
    completion: { status: 'complete', missingActions: [] },
    ...overrides,
  };

  return mount(ShowMeeting, { props, global: { stubs } });
};

describe('ShowMeeting.vue', () => {
  beforeEach(() => {
    vi.mocked(router.reload).mockClear();
    localStorage.clear();
    window.history.replaceState({}, '', '/');
  });

  it.each([
    ['lt', 'Senatas', 'Senato posėdis'],
    ['en', 'Senate', 'Senate meeting'],
  ])('includes the institution in the heading in %s', (locale, name, ending) => {
    const language = vi.spyOn(i18n, 'getActiveLanguage').mockReturnValue(locale);
    const wrapper = createWrapper({
      meeting: {
        ...baseMeeting,
        title_noun: locale === 'lt' ? 'posėdis' : 'meeting',
        institutions: [makeInstitution({ id: 'i1', name })],
      },
    });

    try {
      expect(wrapper.get('[data-slot="record-title"]').text()).toMatch(new RegExp(`\\s${ending}$`));
      if (locale === 'en')
        expect(wrapper.get('[data-slot="record-title"]').text()).toContain('March');
    } finally {
      wrapper.unmount();
      language.mockRestore();
    }
  });

  it('leaves the date to the plate on a phone only when the title names an institution', () => {
    const dateClasses = (institutions: ReturnType<typeof makeInstitution>[]) =>
      createWrapper({ meeting: { ...baseMeeting, institutions } })
        .get('[data-slot="record-title"] span')
        .classes();

    expect(dateClasses([makeInstitution({ id: 'i1', name: 'Senatas' })])).toContain(
      'max-sm:sr-only',
    );
    expect(dateClasses([])).not.toContain('max-sm:sr-only');
  });

  it('uses the server’s joint noun without an institution prefix', () => {
    const wrapper = createWrapper({
      meeting: {
        ...baseMeeting,
        title_noun: 'jungtinė konferencija',
        institutions: [
          makeInstitution({ id: 'i1', name: 'Senatas' }),
          makeInstitution({ id: 'i2', name: 'Taryba' }),
        ],
      },
    });

    const title = wrapper.get('[data-slot="record-title"]').text();
    expect(title).toContain('jungtinė konferencija');
    expect(title).not.toContain('Senato');
    expect(title).not.toContain('Tarybos');
  });

  it('shows only representatives in the people fact', () => {
    const wrapper = createWrapper({
      representatives: [makeRepresentative()],
    });

    const peopleFact = wrapper.get('[data-fact="people"]');

    expect(peopleFact.find('dt').text()).toBe('Atstovai');
    expect(peopleFact.get('[data-slot="labelled-users-fact"]').text()).toContain('Atstovauja');
    expect(peopleFact.get('[data-slot="labelled-users-fact"]').text()).toContain('Jonas Jonaitis');
    expect(peopleFact.find('[data-testid="users-avatar-group"]').exists()).toBe(false);
    expect(wrapper.text()).not.toContain('secretaries.label');
  });

  it('keeps the expandable avatar group for multiple representatives', () => {
    const peopleFact = createWrapper({
      representatives: [
        makeRepresentative(),
        makeRepresentative({ id: 'u2', name: 'Rūta Petraitė' }),
      ],
    }).get('[data-fact="people"]');

    expect(peopleFact.find('[data-testid="users-avatar-group"]').attributes('data-user-ids')).toBe(
      'u1,u2',
    );
  });

  it('has no people fact when there are no representatives', () => {
    expect(createWrapper().find('[data-fact="people"]').exists()).toBe(false);
  });

  it('renders a trigger for each tab, with the agenda item count', () => {
    // A VU body: agenda, files, tasks. Its paperwork lives in SharePoint, not in documents.
    const triggers = createWrapper().findAll('[role="tab"]');

    expect(triggers).toHaveLength(3);
    expect(triggers[0].text()).toContain('2');
    expect(triggers.map((t) => t.text()).join(' ')).not.toContain('Dokumentai');
  });

  it('shows the files count from filesCount before files load and from files.length once loaded', () => {
    const unloaded = createWrapper({ files: undefined, filesCount: 4 });
    expect(unloaded.get('[role="tab"][data-section="files"]').text()).toContain('4');

    const loaded = createWrapper({
      files: [{ id: 'f1' } as never, { id: 'f2' } as never],
      filesCount: 4,
    });
    expect(loaded.get('[role="tab"][data-section="files"]').text()).toContain('2');
  });

  it('adds the documents tab only for a VU SA body', () => {
    const triggers = createWrapper({ governanceScope: 'vusa' }).findAll('[role="tab"]');

    expect(triggers).toHaveLength(4);
    expect(triggers.map((t) => t.text()).join(' ')).toContain('Dokumentai');
  });

  /**
   * "Paskelbti" and "Atsieti" are not two halves of one condition: a body VU SA only
   * delegates into has nothing to announce, and with no event nothing to unlink either.
   * The v-else offered unlinking on every such meeting.
   */
  describe('the calendar menu item', () => {
    const menuText = (props: Partial<PageProps> = {}) =>
      createWrapper(props).find('[data-testid="dropdown-menu-content"]').text();

    it('offers neither option for an external body with no announcement', () => {
      const text = menuText();

      expect(text).not.toContain('Atsieti nuo kalendoriaus');
      expect(text).not.toContain('Paskelbti kalendoriuje');
    });

    it('offers announcing for a VU SA body with no announcement', () => {
      const text = menuText({ governanceScope: 'vusa' });

      expect(text).toContain('Paskelbti kalendoriuje');
      expect(text).not.toContain('Atsieti nuo kalendoriaus');
    });

    it('offers unlinking once an announcement exists, whatever the body', () => {
      const announced = { ...baseMeeting, has_calendar_event: true };

      expect(menuText({ meeting: announced })).toContain('Atsieti nuo kalendoriaus');
      expect(menuText({ meeting: announced, governanceScope: 'vusa' })).toContain(
        'Atsieti nuo kalendoriaus',
      );
    });

    it('unlinks without reloading the document and task panels', async () => {
      const wrapper = createWrapper({ meeting: { ...baseMeeting, has_calendar_event: true } });

      wrapper.findComponent({ name: 'RecordPage' }).vm.$emit('action', 'unlink-calendar');
      await wrapper.vm.$nextTick();

      expect(router.delete).toHaveBeenCalledWith(
        '/mocked/meetings.calendarEvent.destroy?meeting=meet1',
        expect.objectContaining({ except: ['documents', 'tasks', 'pendingDocuments'] }),
      );
    });
  });

  it.each([
    ['files', 'files'],
    ['tasks', 'tasks'],
    ['documents', ['documents', 'pendingDocuments']],
  ] as const)(
    'loads the %s section through WhenVisible without selecting its tab',
    (section, data) => {
      const wrapper = createWrapper({ files: undefined, governanceScope: 'vusa' });
      const panel = wrapper
        .findAllComponents(WhenVisible)
        .find((component) =>
          component.element
            .closest('section')
            ?.getAttribute('aria-labelledby')
            ?.endsWith(`-${section}`),
        );

      expect(panel).toBeDefined();
      expect(panel?.props('data')).toEqual(data);
      expect(panel?.props('always')).toBe(false);
      expect(panel?.props('buffer')).toBe(0);
      expect(panel?.vm.$slots.fallback).toBeTypeOf('function');
      expect(router.reload).not.toHaveBeenCalled();
      wrapper.unmount();
    },
  );

  it.each([
    ['files', 'files'],
    ['tasks', 'tasks'],
    ['documents', ['documents', 'pendingDocuments']],
  ] as const)('keeps the %s deep link ready for visibility loading', (tab, data) => {
    window.history.replaceState({}, '', `/?tab=${tab}`);
    const wrapper = createWrapper({ files: undefined, governanceScope: 'vusa' });
    const record = wrapper.findComponent({ name: 'RecordPage' });
    const panel = wrapper
      .findAllComponents(WhenVisible)
      .find((component) =>
        component.element.closest('section')?.getAttribute('aria-labelledby')?.endsWith(`-${tab}`),
      );

    expect(record.props('section')).toBe(tab);
    expect(panel?.props('data')).toEqual(data);
    expect(panel?.element.closest('section')?.className).toContain('md:block');
    expect(router.reload).not.toHaveBeenCalled();
    wrapper.unmount();
  });

  it('keeps internal panels out of the read-only agenda view', () => {
    window.history.replaceState({}, '', '/?tab=files');
    const wrapper = createWrapper({ readOnly: true, files: undefined, governanceScope: 'vusa' });

    expect(wrapper.findComponent({ name: 'RecordPage' }).props('section')).toBe('agenda');
    expect(wrapper.findAllComponents(WhenVisible)).toHaveLength(0);
    expect(wrapper.find('[data-testid="agenda-list"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="files-panel"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="task-manager"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="documents-panel"]').exists()).toBe(false);
    expect(router.reload).not.toHaveBeenCalled();
    wrapper.unmount();
  });

  it('keeps unopened panels out of mutation responses and refreshes loaded tasks', () => {
    const wrapper = createWrapper({ files: undefined, tasks: [] });
    const before = [...vi.mocked(router.on).mock.calls]
      .reverse()
      .find(([event]) => event === 'before')?.[1];
    expect(before).toBeDefined();
    const event = new CustomEvent('inertia:before', {
      detail: { visit: { method: 'patch', only: [] as string[], except: [] as string[] } },
    });
    before?.(event as Parameters<NonNullable<typeof before>>[0]);
    expect(event.detail.visit.except).toEqual([
      'files',
      'documents',
      'pendingDocuments',
      'recentAgendas',
    ]);
    wrapper.unmount();
  });

  it('offers „Pridėti komentarą“ below the agenda when the thread is empty', async () => {
    const wrapper = createWrapper();
    const agendaPanel = wrapper.get('[data-testid="agenda-list"]').element.closest('section')!;
    const addComment = '[data-testid="record-fill-action-comment"]';

    expect(agendaPanel.querySelector(addComment)).toBe(wrapper.get(addComment).element);
    expect(wrapper.get('[data-slot="record-actions"]').find(addComment).exists()).toBe(false);
    expect(agendaPanel.lastElementChild?.contains(wrapper.get(addComment).element)).toBe(true);

    await wrapper.find('[role="tab"][data-section="files"]').trigger('click');
    expect(agendaPanel.classList.contains('md:hidden')).toBe(true);
    await wrapper.find('[role="tab"][data-section="agenda"]').trigger('click');

    expect(wrapper.find('[data-testid="record-activity"]').exists()).toBe(false);
    await wrapper.get(addComment).trigger('click');

    expect(wrapper.find('[data-testid="record-activity"]').exists()).toBe(true);
    expect(wrapper.get('[role="tab"][aria-selected="true"]').attributes('data-section')).toBe(
      'agenda',
    );
    expect(wrapper.find(addComment).exists()).toBe(false);

    wrapper.findComponent({ name: 'RecordActivity' }).vm.$emit('cancelEmpty');
    await wrapper.vm.$nextTick();
    expect(wrapper.find('[data-testid="record-activity"]').exists()).toBe(false);
    expect(wrapper.find(addComment).exists()).toBe(true);
  });

  it('shows the thread at once when the meeting has comments, and never to a read-only viewer', () => {
    expect(
      createWrapper({ commentsCount: 1 }).find('[data-testid="record-activity"]').exists(),
    ).toBe(true);

    const readOnly = createWrapper({ readOnly: true, commentsCount: 1 });
    expect(readOnly.find('[data-testid="record-activity"]').exists()).toBe(false);
    expect(readOnly.find('[data-testid="record-fill-action-comment"]').exists()).toBe(false);
  });

  it('shows the meeting type supplied by the server', () => {
    const wrapper = createWrapper();
    expect(wrapper.findComponent({ name: 'RecordPage' }).props('eyebrow')).toBe('Gyvas posėdis');
    wrapper.unmount();
  });

  it('loads attach options when the dialog opens', async () => {
    const wrapper = createWrapper({ availableInstitutionsForAttach: undefined });
    expect(router.reload).not.toHaveBeenCalled();
    wrapper.findComponent({ name: 'RecordPage' }).vm.$emit('action', 'attach-institution');
    await wrapper.vm.$nextTick();
    expect(router.reload).toHaveBeenCalledExactlyOnceWith(
      expect.objectContaining({ only: ['availableInstitutionsForAttach'] }),
    );
    wrapper.unmount();
  });

  it('lands on the agenda tab by default', () => {
    const wrapper = createWrapper();

    expect(wrapper.find('[data-testid="agenda-list"]').exists()).toBe(true);
    expect(
      wrapper.find('[data-testid="agenda-list"]').element.closest('section')?.className,
    ).toContain('md:block');
    expect(
      wrapper.find('[data-testid="files-panel"]').element.closest('section')?.className,
    ).toContain('md:hidden');
  });

  /**
   * The action window creates the meeting server-side and hands the page the
   * sheet to open, so the two `?action=` values must not be interchangeable.
   */
  it('opens the add sheet on the paste box for ?action=add-bulk', async () => {
    window.history.replaceState({}, '', '/?action=add-bulk');

    const wrapper = createWrapper();
    await vi.waitFor(() => {
      const sheet = wrapper.find('[data-testid="add-agenda-sheet"]');
      expect(sheet.attributes('data-open')).toBe('true');
      expect(sheet.attributes('data-mode')).toBe('paste');
    });
  });

  it('opens the add sheet on the line editor for ?action=add', async () => {
    window.history.replaceState({}, '', '/?action=add');

    const wrapper = createWrapper();
    await vi.waitFor(() => {
      const sheet = wrapper.find('[data-testid="add-agenda-sheet"]');
      expect(sheet.attributes('data-open')).toBe('true');
      expect(sheet.attributes('data-mode')).toBe('lines');
    });
  });

  it('opens the paste mode when the agenda paste action is clicked', async () => {
    const wrapper = createWrapper({ meeting: { ...baseMeeting, agenda_items: [] } });

    await wrapper.find('[data-testid="paste-agenda"]').trigger('click');

    const sheet = wrapper.find('[data-testid="add-agenda-sheet"]');
    expect(sheet.attributes('data-open')).toBe('true');
    expect(sheet.attributes('data-mode')).toBe('paste');
  });

  it('opens the agenda sheet when Papildyti points to a missing agenda', async () => {
    const wrapper = createWrapper({
      meeting: { ...baseMeeting, agenda_items: [] },
      completion: { status: 'incomplete', missingActions: [{ type: 'agenda_missing' }] },
    });

    await wrapper
      .findAll('button')
      .find((button) => button.text() === 'Papildyti')!
      .trigger('click');

    const sheet = wrapper.find('[data-testid="add-agenda-sheet"]');
    expect(sheet.attributes('data-open')).toBe('true');
    expect(sheet.attributes('data-mode')).toBe('paste');
  });

  describe('the status card', () => {
    const detail = (completion: PageProps['completion']) =>
      createWrapper({ completion }).get('[data-fact="status"] dd').text();

    it('counts the items still to fill in, each once', () => {
      const choice = vi.mocked(i18n.transChoice);
      choice.mockClear();

      expect(
        detail({
          status: 'incomplete',
          missingActions: [
            { type: 'agenda_item_type_missing', agenda_item_id: 'a5', title: 'Kita', position: 5 },
            {
              type: 'agenda_item_vote_missing',
              agenda_item_id: 'a6',
              title: 'Biudžetas',
              position: 6,
              missing_fields: ['decision'],
            },
            {
              type: 'agenda_item_vote_missing',
              agenda_item_id: 'a6',
              title: 'Biudžetas',
              position: 6,
              missing_fields: ['student_vote'],
            },
          ],
        }),
      ).toContain('meetings.completion.items_missing');
      expect(choice).toHaveBeenCalledWith('meetings.completion.items_missing', 2, { count: '2' });
    });

    it('reads on its own in every other state', () => {
      expect(detail({ status: 'incomplete', missingActions: [] })).toContain(
        'meetings.completion.agenda_incomplete',
      );
      expect(detail({ status: 'complete', missingActions: [] })).toContain(
        'meetings.completion.agenda_complete',
      );
      expect(
        detail({ status: 'no_items', missingActions: [{ type: 'agenda_missing' }] }),
      ).toContain('Nėra darbotvarkės');
    });
  });

  it('links a sole institution from the title instead of a card', () => {
    const meeting = {
      ...baseMeeting,
      institutions: [makeInstitution({ id: 'i1', name: 'Senatas' })],
    };
    const wrapper = createWrapper({ meeting });
    const link = wrapper.get('[data-slot="record-title"] a');

    expect(link.text()).toBe('Senato');
    expect(link.attributes('href')).toContain('institutions.show');
    expect(link.classes()).not.toContain('text-brand');
    expect(wrapper.find('[data-fact="institution"]').exists()).toBe(false);
    expect(
      createWrapper({ meeting, readOnly: true }).find('[data-slot="record-title"] a').exists(),
    ).toBe(false);
  });

  it('marks an inactive sole institution under the title', () => {
    const inactive = createWrapper({
      meeting: { ...baseMeeting, institutions: [makeInstitution({ is_active: false })] },
    });
    const active = createWrapper({
      meeting: { ...baseMeeting, institutions: [makeInstitution()] },
    });

    expect(inactive.find('[data-slot="record-subtitle"]').exists()).toBe(true);
    expect(active.find('[data-slot="record-subtitle"]').exists()).toBe(false);
  });

  it("lists a joint meeting's linked institutions after representatives", () => {
    const wrapper = createWrapper({
      meeting: {
        ...baseMeeting,
        institutions: [
          makeInstitution({ id: 'i1', name: 'Senatas' }),
          makeInstitution({ id: 'i2', name: 'Taryba' }),
        ],
      },
      representatives: [makeRepresentative()],
    });

    const keys = wrapper.findAll('[data-fact]').map((node) => node.attributes('data-fact'));
    expect(keys[keys.indexOf('people') + 1]).toBe('institution');
    expect(wrapper.findAll('[data-fact="institution"] a').map((link) => link.text())).toEqual([
      'Senatas',
      'Taryba',
    ]);
    expect(wrapper.find('[data-slot="record-title"] a').exists()).toBe(false);
  });

  it('shows the Vilnius clock time on the date plate, and no card for a far meeting', () => {
    const wrapper = createWrapper();

    expect(wrapper.get('[data-slot="meeting-date-plate-time"]').text()).toBe('12:00');
    expect(wrapper.find('[data-fact="time"]').exists()).toBe(false);
  });

  it('has no clock for a decision by email', () => {
    expect(
      createWrapper({ meeting: { ...baseMeeting, type: MeetingType.Email } })
        .find('[data-slot="meeting-date-plate-time"]')
        .exists(),
    ).toBe(false);
  });

  it.each([
    [MeetingType.InPerson, 'users'],
    [MeetingType.Remote, 'video'],
    [MeetingType.Email, 'mail'],
    [null, 'presentation'],
  ] as const)('shows the corresponding eyebrow icon for meeting type %s', (type, icon) => {
    const wrapper = createWrapper({ meeting: { ...baseMeeting, type } });

    expect(wrapper.get('[data-slot="record-eyebrow"] svg').classes()).toContain(`lucide-${icon}`);
  });

  it('opens the public page in a new tab, from the visibility card', () => {
    const link = createWrapper({
      publicVisibility: { mode: 'public_page', url: 'https://www.vusa.test/lt/meeting' },
    }).get('[data-fact="visibility"] a');

    expect(link.attributes('target')).toBe('_blank');
    expect(link.find('svg').exists()).toBe(true);
  });

  it('shows a near meeting relative to now', () => {
    const startTime = new Date(Date.now() - 2 * 24 * 60 * 60 * 1000).toISOString();
    const time = createWrapper({ meeting: { ...baseMeeting, start_time: startTime } }).get(
      '[data-fact="time"]',
    );

    expect(time.find('dd').text()).toBe('prieš 2 d.');
  });

  it('names who sees the meeting, linking the public page', () => {
    const publicFact = createWrapper({
      publicVisibility: { mode: 'public_page', url: 'https://www.vusa.test/lt/meeting' },
    }).get('[data-fact="visibility"]');

    expect(publicFact.find('dt').text()).toBe('Matomumas');
    expect(publicFact.find('dd a').text()).toBe('meetings.record.visible_public');
    expect(publicFact.classes()).not.toContain('border');
    expect(createWrapper().get('[data-fact="visibility"] dd').text()).toContain(
      'meetings.record.internal_only',
    );
  });

  it('places representatives before the borderless visibility text', () => {
    const wrapper = createWrapper({
      representatives: [
        {
          id: 'u1',
          name: 'Jonas Jonaitis',
          email: null,
          phone: null,
          pronouns: null,
          show_pronouns: false,
          profile_photo_path: null,
          profile_photo_focal_point: null,
        },
      ],
    });
    const keys = wrapper.findAll('[data-fact]').map((node) => node.attributes('data-fact'));

    expect(keys.indexOf('people')).toBeLessThan(keys.indexOf('visibility'));
  });

  it('shows a meeting announced through a published calendar event as visible there', () => {
    const fact = createWrapper({
      publicVisibility: {
        mode: 'calendar_event',
        url: 'https://www.vusa.test/lt/kalendorius/2026/posedis',
      },
    }).get('[data-fact="visibility"]');

    expect(fact.find('dd a').text()).toBe('meetings.record.visible_event');
    expect(fact.find('dd a').attributes('href')).toBe(
      'https://www.vusa.test/lt/kalendorius/2026/posedis',
    );
  });

  it('keeps a meeting with a draft calendar event internal and says why', () => {
    const fact = createWrapper({ publicVisibility: { mode: 'calendar_draft', url: null } }).get(
      '[data-fact="visibility"]',
    );

    expect(fact.find('dd a').exists()).toBe(false);
    expect(fact.find('dd').text()).toContain('meetings.record.event_draft');
  });

  it('explains what vusa.lt shows for this meeting', async () => {
    const wrapper = createWrapper({
      publicVisibility: { mode: 'public_page', url: 'https://www.vusa.test/lt/meeting' },
    });
    const dialog = wrapper.findComponent({ name: 'MeetingPublicVisibilityDialog' });

    expect(dialog.props('open')).toBe(false);

    await wrapper.get('[data-testid="meeting-visibility-explain"]').trigger('click');

    expect(dialog.props('open')).toBe(true);
    expect(dialog.props('mode')).toBe('public_page');
  });

  it('hides the explanation trigger in the read-only view', () => {
    expect(
      createWrapper({ readOnly: true }).find('[data-testid="meeting-visibility-explain"]').exists(),
    ).toBe(false);
  });

  it('keeps the protocol out of the header', () => {
    expect(createWrapper().find('[data-fact="protocol"]').exists()).toBe(false);
  });

  it('keeps editing beside the primary action when filling in leads, only for editors', async () => {
    const completion: PageProps['completion'] = {
      status: 'incomplete',
      missingActions: [
        { type: 'agenda_item_type_missing', agenda_item_id: 'a2', title: 'Biudžetas', position: 2 },
      ],
    };
    const wrapper = createWrapper({ completion });

    await wrapper.get('[data-testid="meeting-edit"]').trigger('click');
    expect(wrapper.getComponent({ name: 'MeetingForm' }).props('open')).toBe(true);
    expect(wrapper.get('[data-testid="dropdown-menu-content"]').text()).not.toContain(
      'entity_actions.edit:meeting',
    );

    const abilities = {
      update: false,
      delete: false,
      discard: false,
      createAgendaItems: false,
      reorderAgendaItems: false,
      attachInstitution: false,
      linkDocuments: false,
      pickDocuments: false,
    };
    expect(
      createWrapper({ completion, abilities }).find('[data-testid="meeting-edit"]').exists(),
    ).toBe(false);
    expect(createWrapper().find('[data-testid="meeting-edit"]').exists()).toBe(false);
  });

  it('lets someone who may only update items complete them', () => {
    const wrapper = createWrapper({
      abilities: {
        update: false,
        delete: false,
        discard: false,
        createAgendaItems: false,
        reorderAgendaItems: false,
        attachInstitution: false,
        linkDocuments: false,
        pickDocuments: false,
      },
      completion: {
        status: 'incomplete',
        missingActions: [
          {
            type: 'agenda_item_type_missing',
            agenda_item_id: 'a2',
            title: 'Biudžetas',
            position: 2,
          },
        ],
      },
    });

    expect(wrapper.get('[data-slot="record-actions"]').text()).toContain('Papildyti');
  });

  it('confirms every filled-in item at once when nothing else is missing', async () => {
    const wrapper = createWrapper({
      completion: {
        status: 'incomplete',
        missingActions: ['a2', 'a5'].map((id, index) => ({
          type: 'agenda_item_confirmation_missing',
          agenda_item_id: id,
          title: 'x',
          position: index + 1,
        })),
      },
    });
    expect(wrapper.get('[data-fact="status"] dd').text()).toContain(
      'agenda_confirmation.items_unconfirmed',
    );
    expect(wrapper.text().split('agenda_confirmation.confirm_all')).toHaveLength(2);

    await wrapper.get('[data-testid="meeting-unconfirmed"] button').trigger('click');
    expect(router.post).not.toHaveBeenCalled();

    const review = wrapper
      .findAllComponents(ConfirmDialog)
      .find((dialog) => dialog.props('title').startsWith('agenda_confirmation.all_title'))!;
    expect(review.props('open')).toBe(true);
    review.vm.$emit('confirm');

    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('/mocked/meetings.agendaConfirmation.store'),
      {},
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('leads to what is not filled in before what is only unconfirmed', async () => {
    const wrapper = createWrapper({
      completion: {
        status: 'incomplete',
        missingActions: [
          {
            type: 'agenda_item_confirmation_missing',
            agenda_item_id: 'a2',
            title: 'x',
            position: 2,
          },
          { type: 'agenda_item_type_missing', agenda_item_id: 'a5', title: 'Kita', position: 5 },
        ],
      },
    });

    expect(wrapper.find('[data-testid="meeting-unconfirmed"] button').exists()).toBe(true);
    await wrapper
      .findAll('[data-slot="record-actions"] button')
      .find((button) => button.text() === 'Papildyti')!
      .trigger('click');

    expect(router.visit).toHaveBeenCalledWith(
      '/mocked/agendaItems.edit?agendaItem=a5&mode=edit&focus=type',
    );
  });

  it('opens the first incomplete item from the primary action', async () => {
    const wrapper = createWrapper({
      completion: {
        status: 'incomplete',
        missingActions: [
          {
            type: 'agenda_item_vote_missing',
            agenda_item_id: 'a2',
            title: 'Biudžetas',
            position: 2,
            missing_fields: ['decision'],
          },
          { type: 'agenda_item_type_missing', agenda_item_id: 'a5', title: 'Kita', position: 5 },
        ],
      },
    });

    await wrapper
      .findAll('[data-slot="record-actions"] button')
      .find((button) => button.text() === 'Papildyti')!
      .trigger('click');

    expect(router.visit).toHaveBeenCalledWith(
      '/mocked/agendaItems.edit?agendaItem=a2&mode=edit&focus=votes',
    );
  });

  /**
   * Editing is the page's headline action, so it keeps its own labelled button;
   * attaching another institution is rare enough to live in the overflow menu.
   */
  it('labels the edit button and keeps attaching an institution in the menu', () => {
    const wrapper = createWrapper({
      meeting: { ...baseMeeting, institutions: [makeInstitution({ id: 'i1', name: 'VU SA MIF' })] },
      availableInstitutionsForAttach: [
        { id: 'i2', name: 'VU SA CHGF', is_active: true, tenant_shortname: null },
      ],
    });

    const menu = wrapper.find('[data-testid="dropdown-menu-content"]');

    expect(wrapper.text()).toContain('entity_actions.edit:meeting');
    expect(menu.text()).toContain('entity_actions.add:institution');
    expect(menu.text()).not.toContain('entity_actions.edit:meeting');
  });

  it('opens the tab named by the ?tab= URL parameter', () => {
    window.history.replaceState({}, '', '/?tab=files');

    const wrapper = createWrapper();

    expect(wrapper.find('[data-testid="files-panel"]').exists()).toBe(true);
    expect(
      wrapper.find('[data-testid="files-panel"]').element.closest('section')?.className,
    ).toContain('md:block');
    expect(
      wrapper.find('[data-testid="agenda-list"]').element.closest('section')?.className,
    ).toContain('md:hidden');
  });

  describe('tasks tab count', () => {
    const tasksTabText = (wrapper: ReturnType<typeof mount>) =>
      wrapper
        .findAll('[role="tab"], button')
        .map((node) => node.text())
        .find((text) => text.includes('Užduotys')) ?? '';

    it('counts only the tasks still outstanding', () => {
      const wrapper = createWrapper({
        meeting: { ...baseMeeting },
        tasks: [
          makeTask({ id: 't1', completed_at: null }),
          makeTask({ id: 't2', completed_at: '2026-03-04T10:00:00.000Z' }),
          makeTask({ id: 't3', completed_at: null }),
        ],
      });

      // Three tasks, one done — the badge reports what is left to act on.
      expect(tasksTabText(wrapper)).toContain('2');
    });

    it('shows no number once every task is done', () => {
      const wrapper = createWrapper({
        meeting: { ...baseMeeting },
        tasks: [makeTask({ id: 't1', completed_at: '2026-03-04T10:00:00.000Z' })],
      });

      expect(tasksTabText(wrapper)).not.toContain('1');
    });
  });

  it('steps to the neighbouring meetings from the date plate', () => {
    const wrapper = createWrapper({
      recordNavigation: {
        position: 2,
        total: 3,
        previousHref: '/m/earlier',
        nextHref: '/m/later',
        previousDate: '2026-02-04T10:00:00+02:00',
        nextDate: '2026-04-04T10:00:00+03:00',
        previousType: MeetingType.Remote,
        nextType: MeetingType.Email,
      },
    });

    expect(
      wrapper.get('[data-slot="meeting-date-plate"] [data-step="previous"]').attributes('href'),
    ).toBe('/m/earlier');
    expect(
      wrapper.get('[data-slot="meeting-date-plate"] [data-step="next"]').attributes('href'),
    ).toBe('/m/later');
    expect(wrapper.find('[data-slot="record-navigation"]').exists()).toBe(false);
  });

  it('draws the meeting clock span from start time to the latest agenda item end time', () => {
    const wrapper = createWrapper({
      meeting: {
        ...baseMeeting,
        start_time: '2026-03-04T11:00:00.000Z',
        agenda_items: [
          makeAgendaItem({ id: 'a1', order: 1, start_time: '13:00:00', end_time: '13:30:00' }),
          makeAgendaItem({ id: 'a2', order: 2, start_time: '13:30:00', end_time: '15:15:00' }),
        ],
      },
    });

    const plateTime = wrapper.get('[data-slot="meeting-date-plate-time"]');
    expect(plateTime.attributes('title')).toBe('13:00–15:15');
    expect(plateTime.find('[data-span="hours"]').exists()).toBe(true);
  });
});

it.each([true, false])(
  'opens the meeting edit sheet from action=edit only for editors (%s)',
  async (allowed) => {
    window.history.replaceState({}, '', '/mano/meetings/meet1?action=edit&tab=agenda');
    const wrapper = createWrapper({
      abilities: {
        update: allowed,
        delete: false,
        discard: false,
        createAgendaItems: false,
        reorderAgendaItems: false,
        attachInstitution: false,
        linkDocuments: false,
        pickDocuments: false,
      },
    });
    await wrapper.vm.$nextTick();
    expect(wrapper.findComponent({ name: 'MeetingForm' }).props('open')).toBe(allowed);
    if (allowed) expect(new URLSearchParams(window.location.search).has('action')).toBe(false);
    expect(new URLSearchParams(window.location.search).get('tab')).toBe('agenda');
    wrapper.unmount();
    window.history.replaceState({}, '', '/');
  },
);

it('ignores duplicate meeting delete confirms while a delete request is in flight', () => {
  vi.clearAllMocks();
  const wrapper = createWrapper({
    abilities: {
      update: true,
      delete: true,
      discard: false,
      createAgendaItems: false,
      reorderAgendaItems: false,
      attachInstitution: false,
      linkDocuments: false,
      pickDocuments: false,
    },
  });

  const dialog = wrapper
    .findAllComponents(ConfirmDialog)
    .find((component) => String(component.props('description')).includes('meetings.delete_notes'));
  expect(dialog).toBeDefined();

  dialog!.vm.$emit('confirm');
  dialog!.vm.$emit('confirm');
  expect(router.delete).toHaveBeenCalledTimes(1);

  const options = vi.mocked(router.delete).mock.calls[0]?.[1] as
    | { onFinish?: () => void }
    | undefined;
  options?.onFinish?.();

  dialog!.vm.$emit('confirm');
  expect(router.delete).toHaveBeenCalledTimes(2);
  wrapper.unmount();
});
