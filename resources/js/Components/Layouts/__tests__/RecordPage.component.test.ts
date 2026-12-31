import { router, usePage } from '@inertiajs/vue3';
import { CircleCheck } from '@lucide/vue';
import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { h, reactive } from 'vue';

import RecordPage from '@/Components/Layouts/RecordPage.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

afterEach(() => vi.useRealTimers());

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const createWrapper = () =>
  mount(RecordPage, {
    props: {
      title: 'Senato posėdis',
      entityType: 'meeting',
      status: { label: 'Užpildyta', role: 'success', icon: CircleCheck },
      facts: [{ key: 'institution', label: 'Institucija', value: 'VU Senatas' }],
      sections: [
        { value: 'agenda', label: 'Darbotvarkė', count: 2 },
        { value: 'files', label: 'Failai' },
        { value: 'tasks', label: 'Užduotys' },
      ],
      primaryAction: { key: 'edit', label: 'Redaguoti' },
      navigation: { position: 3, total: 24, previousHref: '/previous', nextHref: '/next' },
    },
    slots: {
      agenda: '<div data-testid="agenda">Agenda</div>',
      files: '<div data-testid="files">Files</div>',
      tasks: '<div data-testid="tasks">Tasks</div>',
      activity: '<div data-testid="activity">Activity</div>',
    },
    global: { stubs: commonStubs },
  });

describe('RecordPage', () => {
  it('stacks every section with persistent headings when requested', async () => {
    const wrapper = createWrapper();
    await wrapper.setProps({ sectionLayout: 'stacked', section: 'files' });

    expect(wrapper.findAll('[role="tab"]')).toHaveLength(0);
    for (const key of ['agenda', 'files', 'tasks']) {
      const section = wrapper.get(`[aria-labelledby$="-${key}"]`);
      expect(section.classes()).not.toContain('md:hidden');
      expect(section.get('h2').classes()).not.toContain('md:hidden');
      expect(section.get(`[data-testid="${key}"]`).exists()).toBe(true);
    }
    expect(wrapper.get('[data-slot="record-activity"]').classes()).not.toContain('md:hidden');
    expect(
      wrapper
        .get('[aria-labelledby$="-agenda"]')
        .element.parentElement?.classList.contains('md:space-y-0'),
    ).toBe(false);
  });

  it('renders rich title content inside the existing heading and keeps the plain browser title', () => {
    const wrapper = mount(RecordPage, {
      props: { title: 'Koordinatorius', entityType: 'duty' },
      slots: { title: '<span data-testid="rich-title">Koordinatorė</span>' },
      global: { stubs: commonStubs },
    });

    expect(wrapper.get('h1 [data-testid="rich-title"]').text()).toBe('Koordinatorė');
    expect(wrapper.get('h1').classes()).toContain('u-display');
    expect(wrapper.get('title').text()).toContain('Koordinatorius');
    wrapper.unmount();
  });

  it('keeps identity, every action and the facts in one order, the status first among the facts', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senato posėdis',
        entityType: 'meeting',
        status: { label: 'Neužpildyta', role: 'attention', icon: CircleCheck },
        statusDetail: 'Nepilnų punktų: 8',
        facts: [{ key: 'time', label: 'Laikas', value: '13:00' }],
        primaryAction: { key: 'complete', label: 'Papildyti' },
        nextActions: [{ key: 'upload', label: 'Įkelti protokolą', run: vi.fn() }],
        overflowActions: [{ key: 'copy', label: 'Kopijuoti' }],
        navigation: { position: 1, total: 2 },
      },
      slots: { lead: '<p>Aprašymas</p>', alert: '<p>Žinutė</p>' },
      global: { stubs: commonStubs },
    });

    const order = [
      'record-eyebrow',
      'record-title',
      'record-lead',
      'record-navigation',
      'record-actions',
      'record-facts',
      'record-alert',
    ];
    const positions = [...wrapper.element.querySelectorAll('[data-slot]')].map((element) =>
      element.getAttribute('data-slot'),
    );
    expect(positions.filter((slot) => order.includes(slot!))).toEqual(order);
    expect(wrapper.findAll('[data-fact]').map((fact) => fact.attributes('data-fact'))).toEqual([
      'status',
      'time',
    ]);
    expect(wrapper.get('[data-fact="status"]').attributes('data-status-role')).toBe('attention');
    expect(wrapper.get('[data-fact="status"] [data-slot="fact-detail"]').text()).toBe(
      'Nepilnų punktų: 8',
    );

    const labels = wrapper
      .get('[data-slot="record-actions"]')
      .findAll('button')
      .map((button) => button.text())
      .filter(Boolean);
    expect(labels.slice(0, 2)).toEqual(['Papildyti', 'Įkelti protokolą']);
  });

  it('pins the phone controls under the title when the record has no identity', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senatas',
        entityType: 'institution',
        primaryAction: { key: 'edit', label: 'Redaguoti' },
      },
      global: { stubs: commonStubs },
    });

    // The grid's first row is empty without an identity; an auto-placed group would land there, above the title.
    expect(wrapper.get('h1').classes()).toContain('row-start-3');
    expect(wrapper.get('[data-slot="record-controls"]').classes()).toContain('row-start-6');
  });

  it('keeps the actions alongside when the headline only shortens at the full stacked width', async () => {
    vi.useFakeTimers();
    const wrapper = createWrapper();
    const grid = wrapper.get('[data-slot="record-identity"]').element;
    const title = wrapper.get<HTMLHeadingElement>('h1').element;
    const actions = wrapper.get('[data-slot="record-actions"]').element;
    Object.defineProperty(actions, 'clientWidth', { value: 160 });
    Object.defineProperty(title, 'scrollHeight', {
      get: () =>
        title.style.inlineSize || grid.getAttribute('data-controls-layout') === 'beside' ? 64 : 32,
    });

    await wrapper.setProps({ title: 'Vilniaus universiteto Senato posėdis' });
    vi.runAllTimers();

    expect(grid.getAttribute('data-controls-layout')).toBe('beside');
    expect(title.style.inlineSize).toBe('');
  });

  it('can name its steps and additions under the facts instead of beside the title', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Klausimas',
        entityType: 'agenda_item',
        actionsPlacement: 'below',
        primaryAction: { key: 'edit', label: 'Redaguoti' },
        nextActions: [{ key: 'type', label: 'Keisti tipą', run: vi.fn() }],
        fillActions: [{ key: 'time', label: 'Pridėti laiką', run: vi.fn() }],
      },
      slots: { 'next-actions': '<button>Užrašai</button>' },
      global: { stubs: commonStubs },
    });

    expect(wrapper.get('[data-slot="record-actions"]').text()).toBe('Redaguoti');
    expect(
      wrapper
        .get('[data-slot="record-next-actions"]')
        .findAll('button')
        .map((button) => button.text()),
    ).toEqual(['Keisti tipą', 'Užrašai', 'Pridėti laiką']);
  });

  it('fills at most one action with the brand colour', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senato posėdis',
        entityType: 'meeting',
        primaryAction: { key: 'complete', label: 'Papildyti' },
        nextActions: [{ key: 'upload', label: 'Įkelti protokolą', run: vi.fn() }],
        fillActions: [{ key: 'file', label: 'Pridėti failą', run: vi.fn() }],
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.findAll('[data-slot="record-actions"] .bg-brand-fill')).toHaveLength(1);
  });

  it('quiets the empty section action only while the header has a brand action', async () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senatas',
        entityType: 'institution',
        primaryAction: { key: 'edit', label: 'Redaguoti' },
        sections: [{ value: 'duties', label: 'Pareigybės' }],
      },
      slots: { duties: () => h(EmptyState, { title: 'Tuščia', actionLabel: 'Pridėti pareigybę' }) },
      global: { stubs: commonStubs },
    });

    const emptyAction = wrapper.get('[data-slot="empty-state"] button');
    expect(emptyAction.text()).toContain('Pridėti pareigybę');
    expect(emptyAction.classes()).toContain('u-control');
    expect(emptyAction.find('svg').exists()).toBe(true);
    expect(wrapper.findAll('.bg-brand-fill')).toHaveLength(1);

    await wrapper.setProps({ primaryAction: undefined });

    const restoredAction = wrapper.get('[data-slot="empty-state"] button');
    expect(restoredAction.classes()).toContain('bg-brand-fill');
    expect(restoredAction.find('svg').exists()).toBe(true);
    wrapper.unmount();
  });

  it('keeps the mobile section selector wrapper translucent like desktop tabs', () => {
    const wrapper = createWrapper();
    const switcher = wrapper.get('[data-slot="record-section-switcher"]');

    expect(switcher.classes()).toContain('bg-transparent');
    expect(switcher.classes()).not.toContain('bg-background');
  });

  it('starts compact facts at the page edge, under an identity plate', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senato posėdis',
        entityType: 'meeting',
        factsDensity: 'compact',
        status: { label: 'Užpildyta', role: 'success', icon: CircleCheck },
        facts: [{ key: 'visibility', label: 'Matomumas', value: 'Matoma vusa.lt' }],
      },
      slots: { identity: '<div data-testid="plate" />' },
      global: { stubs: commonStubs },
    });

    const facts = wrapper.get('[data-slot="record-identity"] [data-slot="record-facts"]');
    expect(facts.classes()).toContain('col-span-full');
    expect(facts.classes()).toContain('row-start-7');
    expect(facts.classes()).toContain(
      'group-data-[controls-layout=beside]/record-header:row-start-6',
    );
  });

  it('renders eyebrow-action inside the eyebrow and aligns below-actions with #aside when untabbed', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Klausimas',
        entityType: 'agenda_item',
        actionsPlacement: 'below',
        sections: [{ value: 'item', label: 'Punktas' }],
        fillActions: [{ key: 'comment', label: 'Pridėti komentarą', run: vi.fn() }],
      },
      slots: {
        'eyebrow-action': '<button data-testid="edit-brow">Keisti</button>',
        item: '<div>Body</div>',
        aside: '<div>Notes</div>',
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.find('[data-slot="record-eyebrow"] [data-testid="edit-brow"]').exists()).toBe(
      true,
    );
    expect(
      wrapper.find('[data-slot="record-body"] [data-slot="record-next-actions"]').exists(),
    ).toBe(true);
  });

  it('gives a reader an empty action bar', () => {
    const wrapper = mount(RecordPage, {
      props: { title: 'Senatas', entityType: 'institution' },
      global: { stubs: commonStubs },
    });

    expect(wrapper.get('[data-slot="record-actions"]').findAll('button, a')).toHaveLength(0);
  });

  it('names a type that has no model entry', () => {
    const wrapper = mount(RecordPage, {
      props: { title: 'Neveikia', entityType: 'support_request', entityLabel: 'Pagalbos užklausa' },
      global: { stubs: commonStubs },
    });

    expect(wrapper.get('[data-slot="record-eyebrow"]').text()).toBe('Pagalbos užklausa');
  });

  it('can name the record by its own type in the eyebrow and keeps the entity in the browser title', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senatas',
        entityType: 'institution',
        eyebrow: 'Taryba',
        eyebrowSuffix: 'VU SA FsF',
        eyebrowClass: 'text-scope',
        eyebrowSrLabel: 'VU organas',
      },
      global: { stubs: commonStubs },
    });
    const eyebrow = wrapper.get('[data-slot="record-eyebrow"]');

    expect(eyebrow.text()).toMatch(/Taryba.*VU organas.*VU SA FsF/s);
    expect(eyebrow.get('.sr-only').text()).toBe('VU organas');
    expect(eyebrow.classes()).toContain('text-scope');
    expect(eyebrow.classes()).not.toContain('text-brand');
    expect(wrapper.get('title').text()).toContain('Institucija');
  });

  it('renders the canonical record anatomy', () => {
    const wrapper = createWrapper();

    expect(wrapper.text()).toContain('Senato posėdis');
    expect(wrapper.text()).toContain('VU Senatas');
    expect(wrapper.text()).toContain('3 / 24');
    expect(wrapper.find('[data-testid="activity"]').exists()).toBe(true);
    expect(wrapper.findAll('[role="tab"]')).toHaveLength(3);
  });

  /** Phones stack every section, so the comments stay at the bottom there; only desktop tabs hide them. */
  it('shows comments under the first tab only', async () => {
    const wrapper = createWrapper();
    const activity = () => wrapper.get('[data-slot="record-activity"]');

    expect(activity().classes()).not.toContain('md:hidden');

    await wrapper.findAll('[role="tab"]')[1]!.trigger('click');
    expect(activity().classes()).toContain('md:hidden');
    expect(activity().find('[data-testid="activity"]').exists()).toBe(true);
  });

  it('wires the tabs to their panels and moves between them with the arrow keys', async () => {
    const wrapper = createWrapper();
    const tabs = () => wrapper.findAll('[role="tab"]');

    expect(wrapper.find('[role="tablist"]').exists()).toBe(true);
    expect(tabs()[0]!.attributes('tabindex')).toBe('0');
    expect(tabs()[0]!.attributes('data-section')).toBe('agenda');
    expect(tabs()[0]!.text()).toMatch(/Darbotvarkė\s*2/);
    expect(wrapper.find(`[id="${tabs()[0]!.attributes('aria-controls')}"]`).exists()).toBe(true);
    expect(tabs()[1]!.attributes('tabindex')).toBe('-1');
    expect(wrapper.find('[id^="record-panel-"][id$="-files"]').exists()).toBe(true);

    await tabs()[0]!.trigger('keydown', { key: 'ArrowLeft' });
    expect(tabs()[2]!.attributes('aria-selected')).toBe('true');

    await tabs()[2]!.trigger('keydown', { key: 'Home' });
    expect(tabs()[0]!.attributes('aria-selected')).toBe('true');
  });

  it('keeps the sections and comments at least a screen tall so a short tab cannot pull the page up', () => {
    const wrapper = createWrapper();
    const body = wrapper.get('[data-slot="record-body"]');

    expect(body.classes().some((name) => name.startsWith('md:min-h-'))).toBe(true);
    // The comments sit inside the reserved height, right after the first section.
    expect(body.find('[data-slot="record-activity"]').exists()).toBe(true);
  });

  /** Phones have no tabs: the select narrows the stacked sections to one, or shows them all. */
  it('narrows the phone view to the section picked in the switcher', async () => {
    const wrapper = createWrapper();
    const sectionOf = (key: string) =>
      wrapper.get(`[id^="record-panel-"][id$="-${key}"]`).classes();
    const select = wrapper.get('[data-slot="record-section-switcher"] select');

    expect((select.element as HTMLSelectElement).value).toBe('agenda');
    expect(sectionOf('files')).toContain('max-md:hidden');

    await select.setValue('files');

    expect(sectionOf('files')).not.toContain('max-md:hidden');
    expect(sectionOf('agenda')).toContain('max-md:hidden');
    expect(wrapper.get('[data-slot="record-activity"]').classes()).toContain('max-md:hidden');
    expect(wrapper.emitted('update:section')?.at(-1)).toEqual(['files']);

    expect(select.find('option[value="__all"]').exists()).toBe(false);
  });

  it('opens a phone on the section a link points to', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senato posėdis',
        entityType: 'meeting',
        section: 'tasks',
        sections: [
          { value: 'agenda', label: 'Darbotvarkė' },
          { value: 'files', label: 'Failai' },
          { value: 'tasks', label: 'Užduotys', count: 4 },
        ],
      },
      global: { stubs: commonStubs },
    });

    const select = wrapper.get('[data-slot="record-section-switcher"] select');
    expect((select.element as HTMLSelectElement).value).toBe('tasks');
    expect(select.text()).toContain('Užduotys · 4');
    expect(wrapper.get('[id^="record-panel-"][id$="-agenda"]').classes()).toContain(
      'max-md:hidden',
    );
  });

  /** Each tab a reader opens is a step back can undo, without a request. */
  it('records the open section in the URL as a history entry and follows back navigation', async () => {
    const page = reactive({ ...createMockPage(), url: '/mano/institutions/1?tab=agenda' });
    vi.mocked(usePage).mockReturnValue(page as unknown as ReturnType<typeof usePage>);
    vi.mocked(router.push).mockClear();
    const wrapper = createWrapper();
    await wrapper.setProps({ sectionQueryKey: 'tab' });

    await wrapper.findAll('[role="tab"]')[2]!.trigger('click');
    expect(router.push).toHaveBeenCalledWith(
      expect.objectContaining({ url: '/mano/institutions/1?tab=tasks', preserveState: true }),
    );

    page.url = '/mano/institutions/1?tab=files';
    await wrapper.vm.$nextTick();
    expect(wrapper.findAll('[role="tab"]')[1]!.attributes('aria-selected')).toBe('true');

    vi.mocked(router.push).mockClear();
    await wrapper.findAll('[role="tab"]')[0]!.trigger('click');
    expect(router.push).toHaveBeenCalledWith(
      expect.objectContaining({ url: '/mano/institutions/1?tab=agenda' }),
    );

    page.url = '/mano/institutions/1';
    await wrapper.vm.$nextTick();
    expect(router.push).toHaveBeenCalledTimes(1);
    expect(wrapper.findAll('[role="tab"]')[0]!.attributes('aria-selected')).toBe('true');
  });

  it('keeps the latest tab when switching away and back before Inertia finishes pushing the URL', async () => {
    const page = reactive({ ...createMockPage(), url: '/mano/institutions/1?tab=tasks' });
    vi.mocked(usePage).mockReturnValue(page as unknown as ReturnType<typeof usePage>);
    vi.mocked(router.push).mockClear();
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senato posėdis',
        entityType: 'meeting',
        sectionQueryKey: 'tab',
        sections: [
          { value: 'agenda', label: 'Darbotvarkė' },
          { value: 'files', label: 'Failai' },
          { value: 'tasks', label: 'Užduotys' },
        ],
      },
      global: { stubs: commonStubs },
    });

    await wrapper.findAll('[role="tab"]')[0]!.trigger('click');
    await wrapper.findAll('[role="tab"]')[2]!.trigger('click');

    expect(vi.mocked(router.push).mock.calls).toEqual([
      [expect.objectContaining({ url: '/mano/institutions/1?tab=agenda' })],
      [expect.objectContaining({ url: '/mano/institutions/1?tab=tasks' })],
    ]);

    // The earlier push lands while the reader is already back on tasks; stay on tasks.
    page.url = '/mano/institutions/1?tab=agenda';
    await wrapper.vm.$nextTick();
    expect(wrapper.findAll('[role="tab"]')[2]!.attributes('aria-selected')).toBe('true');

    page.url = '/mano/institutions/1?tab=tasks';
    await wrapper.vm.$nextTick();
    expect(wrapper.findAll('[role="tab"]')[2]!.attributes('aria-selected')).toBe('true');
    expect(router.push).toHaveBeenCalledTimes(2);

    // Once the queue has drained, browser Back still restores the previous tab.
    page.url = '/mano/institutions/1?tab=agenda';
    await wrapper.vm.$nextTick();
    expect(wrapper.findAll('[role="tab"]')[0]!.attributes('aria-selected')).toBe('true');
    expect(router.push).toHaveBeenCalledTimes(2);
  });

  it('leaves the URL alone without a section key', async () => {
    vi.mocked(router.push).mockClear();
    const wrapper = createWrapper();

    await wrapper.findAll('[role="tab"]')[1]!.trigger('click');
    expect(router.push).not.toHaveBeenCalled();
  });

  it('keeps mobile sections mounted while showing only the selected section on desktop', async () => {
    const wrapper = createWrapper();

    expect(wrapper.find('[data-testid="agenda"]').element.closest('section')?.className).toContain(
      'md:block',
    );
    expect(wrapper.find('[data-testid="files"]').element.closest('section')?.className).toContain(
      'md:hidden',
    );

    await wrapper.findAll('[role="tab"]')[1]!.trigger('click');

    expect(wrapper.find('[data-testid="agenda"]').element.closest('section')?.className).toContain(
      'md:hidden',
    );
    expect(wrapper.find('[data-testid="files"]').element.closest('section')?.className).toContain(
      'md:block',
    );
  });

  it('emits the primary action key', async () => {
    const wrapper = createWrapper();

    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('Redaguoti'))!
      .trigger('click');

    expect(wrapper.emitted('action')).toEqual([['edit']]);
  });

  it('follows an overflow action that carries a link, and emits one that does not', async () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Projektorius',
        entityType: 'resource',
        overflowActions: [
          { key: 'edit', label: 'Redaguoti', href: '/mano/resources/1/edit' },
          { key: 'delete', label: 'Ištrinti', destructive: true },
        ],
      },
      global: { stubs: { ...commonStubs, SheetClose: { template: '<div><slot /></div>' } } },
    });

    const button = (label: string) =>
      wrapper.findAll('button').find((candidate) => candidate.text() === label);

    expect(wrapper.get('a[href="/mano/resources/1/edit"]').text()).toBe('Redaguoti');
    expect(wrapper.emitted('action')).toBeUndefined();

    await button('Ištrinti')!.trigger('click');
    expect(wrapper.emitted('action')).toEqual([['delete']]);
  });

  /** Rarely needed, and about the whole record — so it waits in ⋯ rather than beside the comments. */
  it('puts history with view actions before following and deletion, without repeating the visible Edit', async () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senato posėdis',
        entityType: 'meeting',
        primaryAction: { key: 'edit', label: 'Redaguoti' },
        overflowActions: [
          { key: 'follow', group: 'personal', label: 'Sekti' },
          { key: 'edit', group: 'edit', label: 'Redaguoti' },
          { key: 'copy-link', group: 'view', label: 'Kopijuoti nuorodą' },
          { key: 'delete', label: 'Šalinti', destructive: true },
        ],
        historySubject: { type: 'meeting', id: 'm1' },
      },
      global: {
        stubs: {
          ...commonStubs,
          ActivityLogSheet: {
            name: 'ActivityLogSheet',
            props: ['open', 'subjectType', 'subjectId'],
            template: '<div data-testid="history" :data-open="open" />',
          },
        },
      },
    });

    const labels = wrapper.find('[data-testid="dropdown-menu-content"]').text();
    expect(labels.indexOf('activity.title')).toBeGreaterThan(labels.indexOf('Kopijuoti nuorodą'));
    expect(labels.indexOf('activity.title')).toBeLessThan(labels.indexOf('Sekti'));
    expect(labels.indexOf('Sekti')).toBeLessThan(labels.indexOf('Šalinti'));
    expect(labels).not.toContain('Redaguoti');

    await wrapper
      .find('[data-testid="dropdown-menu-content"]')
      .findAll('button')
      .find((button) => button.text().includes('activity.title'))!
      .trigger('click');
    expect(wrapper.find('[data-testid="history"]').attributes('data-open')).toBe('true');
    expect(wrapper.emitted('action')).toBeUndefined();
  });

  it('can set a long title in sentence case instead of the display face', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Dėl studijų tvarkos pakeitimų',
        entityType: 'agenda_item',
        titleVoice: 'sentence',
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.find('h1').classes()).not.toContain('u-display');
  });

  /** DropdownMenu's root renders no element, so a breakpoint class on it never applied — ⋯ showed twice on phones. */
  it('shows the menu ⋯ only from md and the sheet ⋯ only below it', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senato posėdis',
        entityType: 'meeting',
        overflowActions: [{ key: 'copy-link', label: 'Kopijuoti nuorodą' }],
      },
      global: { stubs: commonStubs },
    });

    const triggers = wrapper
      .findAll('button[aria-label="Daugiau veiksmų"]')
      .map((button) => button.classes());
    expect(triggers).toHaveLength(2);
    expect(triggers[0]).toEqual(expect.arrayContaining(['hidden', 'md:inline-flex']));
    expect(triggers[1]).toContain('md:hidden');
  });

  it('shows a section icon', () => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Senato posėdis',
        entityType: 'meeting',
        sections: [
          { value: 'agenda', label: 'Darbotvarkė', icon: CircleCheck },
          { value: 'files', label: 'Failai' },
          { value: 'tasks', label: 'Užduotys' },
        ],
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.findAll('[role="tab"]')[0]!.find('svg').exists()).toBe(true);
    expect(wrapper.findAll('[role="tab"]')[1]!.find('svg').exists()).toBe(false);
  });

  it('folds a title longer than three lines behind a toggle', async () => {
    vi.useFakeTimers();
    const wrapper = mount(RecordPage, {
      props: { title: 'Trumpas', entityType: 'agenda_item', titleVoice: 'sentence' },
      global: { stubs: commonStubs },
    });
    expect(wrapper.find('[data-testid="record-title-toggle"]').exists()).toBe(false);

    // jsdom has no layout, so give the clamped heading the measurements of an overflowing one.
    const heading = wrapper.find('[data-slot="record-title"]').element;
    Object.defineProperty(heading, 'scrollHeight', { configurable: true, value: 200 });
    Object.defineProperty(heading, 'clientHeight', { configurable: true, value: 90 });
    await wrapper.setProps({ title: 'Labai ilgas pavadinimas '.repeat(20) });
    vi.runAllTimers();
    await wrapper.vm.$nextTick();

    expect(wrapper.find('h1').classes()).toContain('line-clamp-3');
    await wrapper.find('[data-testid="record-title-toggle"]').trigger('click');
    expect(wrapper.find('h1').classes()).not.toContain('line-clamp-3');
  });
});

it.each([false, true])(
  'renders a fact with an unsupported URL as text when external is %s',
  (external) => {
    const wrapper = mount(RecordPage, {
      props: {
        title: 'Kontaktai',
        entityType: 'user',
        facts: [
          {
            key: 'profile',
            label: 'Profilis',
            value: 'Facebook',
            href: 'java\tscript:void(0)',
            external,
          },
        ],
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.text()).toContain('Facebook');
    expect(wrapper.find('a[href*="script"]').exists()).toBe(false);
    wrapper.unmount();
  },
);

it('preserves the initial section without a URL tab and lets explicit links override it', () => {
  const page = reactive({ ...createMockPage(), url: '/mano/meetings/1' });
  vi.mocked(usePage).mockReturnValue(page as unknown as ReturnType<typeof usePage>);
  const mountRecord = () =>
    mount(RecordPage, {
      props: {
        title: 'Meeting',
        entityType: 'meeting',
        section: 'files',
        sectionQueryKey: 'tab',
        sections: [
          { value: 'agenda', label: 'Agenda' },
          { value: 'files', label: 'Files' },
        ],
      },
      global: { stubs: commonStubs },
    });
  const stored = mountRecord();
  expect(stored.emitted('update:section')).toBeUndefined();
  stored.unmount();
  page.url = '/mano/meetings/1?tab=agenda';
  const linked = mountRecord();
  expect(linked.emitted('update:section')?.at(-1)).toEqual(['agenda']);
  linked.unmount();
});
