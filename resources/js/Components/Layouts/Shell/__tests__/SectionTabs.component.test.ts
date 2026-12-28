import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { reactive } from 'vue';

import { clearTrail, enterAgendaItem } from '@/Composables/useRecordTrail';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import SectionTabs from '../SectionTabs.vue';
import { atstovavimas, grouped, menuEntry, pradzia, section, workspace } from './fixtures';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

describe('SectionTabs', () => {
  describe('an entry with several pages', () => {
    beforeEach(() => clearTrail());
    afterEach(() => vi.restoreAllMocks());

    const mountGrouped = (activeSection = grouped.sections[4]) =>
      mount(SectionTabs, {
        props: { workspace: grouped, activeSection },
        global: { stubs: commonStubs },
      });

    it('keeps its own name on every page, so the bar matches the workspace menu', () => {
      const tab = mountGrouped().findAll('[data-slot="section-tab-crumb"]')[1]!;

      expect(tab.get('a .truncate').text()).toBe('shell.menu.stebesena');
      expect(tab.get('a').attributes('href')).toBe(
        '/mocked-route/dashboard.atstovavimas.padaliniai',
      );
      expect(tab.classes()).toContain('border-brand-fill');
    });

    it('lists its pages behind the chevron and marks the current one', () => {
      const links = mountGrouped()
        .findAll('[data-testid="dropdown-menu-content"]')[1]!
        .findAll('a');

      expect(links.map((link) => link.text())).toEqual([
        'shell.sections.padaliniu_apzvalga',
        'shell.sections.statistika',
      ]);
      expect(links.map((link) => link.attributes('aria-current'))).toEqual([undefined, 'page']);
    });

    it('opens its menu once the pointer rests on the tab, but not for a touch', async () => {
      vi.useFakeTimers();
      const tab = mountGrouped().findAll('[data-slot="section-tab-crumb"]')[1]!;
      const menu = () => tab.getComponent({ name: 'DropdownMenuStub' }).vm.$attrs.open;

      await tab.trigger('pointerenter', { pointerType: 'touch' });
      await vi.advanceTimersByTimeAsync(300);
      expect(menu()).toBe(false);

      await tab.trigger('pointerenter', { pointerType: 'mouse' });
      await vi.advanceTimersByTimeAsync(300);
      expect(menu()).toBe(true);

      await tab.trigger('pointerleave', { pointerType: 'mouse' });
      await vi.advanceTimersByTimeAsync(300);
      expect(menu()).toBe(false);
      vi.useRealTimers();
    });

    it('lists its pages under it when it overflows, without repeating a first page of the same name', async () => {
      vi.spyOn(HTMLElement.prototype, 'clientWidth', 'get').mockReturnValue(150);
      vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(function (
        this: HTMLElement,
      ) {
        const index = [...(this.parentElement?.children ?? [])].indexOf(this);

        return { left: 0, right: this.tagName === 'LI' ? (index + 1) * 100 : 150 } as DOMRect;
      });
      const wrapper = mountGrouped();
      await flushPromises();

      expect(wrapper.get('[data-slot="section-tabs-more"]').text()).toContain(
        'shell.menu.stebesena',
      );
      const children = wrapper.findAll('[data-slot="section-tabs-more-child"]');
      expect(children.map((link) => link.text())).toEqual([
        'shell.sections.darbotvarkes_klausimai',
        'shell.sections.padaliniu_apzvalga',
        'shell.sections.statistika',
      ]);
      expect(children[2]!.attributes('aria-current')).toBe('page');
    });
  });

  it('renders one tab per menu entry of the workspace', () => {
    const wrapper = mount(SectionTabs, {
      props: { workspace: pradzia, activeSection: pradzia.sections[0] },
    });

    expect(wrapper.findAll('li a').map((link) => link.text())).toEqual([
      'shell.sections.apzvalga',
      'shell.sections.uzduotys',
      'shell.sections.atsakomybes',
    ]);
    expect(wrapper.findAll('li a svg')).toHaveLength(3);
    expect(wrapper.findAll('li a').every((link) => link.classes().includes('font-semibold'))).toBe(
      true,
    );
  });

  it("ends Pradžia's row with Visi skyriai, and no other workspace's", () => {
    const allSections = (props: Record<string, unknown>) =>
      mount(SectionTabs, { props }).find('[data-slot="section-tabs-all-sections"]');

    expect(allSections({ workspace: pradzia, activeSection: pradzia.sections[0] }).text()).toBe(
      'shell.chrome.all_sections',
    );
    expect(
      allSections({ workspace: atstovavimas, activeSection: atstovavimas.sections[0] }).exists(),
    ).toBe(false);
  });

  it('lights Visi skyriai on its own page', () => {
    const originalRoute = route;
    const spy = vi
      .spyOn(globalThis, 'route')
      .mockImplementation(((name?: string) =>
        name
          ? originalRoute(name)
          : { current: (pattern: string) => pattern === 'administration' }) as typeof route);
    const tab = mount(SectionTabs, { props: { workspace: pradzia } }).get(
      '[data-slot="section-tabs-all-sections"]',
    );

    expect(tab.attributes('aria-current')).toBe('page');
    expect(tab.classes()).toContain('text-brand');
    spy.mockRestore();
  });

  it('draws a separator before a section that starts a group, but never before the first tab', () => {
    const items = mount(SectionTabs, { props: { workspace: grouped } }).findAll('li');

    expect(items.map((item) => item.classes().includes('border-l'))).toEqual([false, true, true]);
  });

  it('marks the active section with aria-current and a brand rule', () => {
    const wrapper = mount(SectionTabs, {
      props: { workspace: atstovavimas, activeSection: atstovavimas.sections[1] },
    });
    const [overview, meetings] = wrapper.findAll('a');

    expect(meetings.attributes('aria-current')).toBe('page');
    expect(meetings.classes()).toEqual(expect.arrayContaining(['border-brand-fill', 'text-brand']));
    expect(overview.attributes('aria-current')).toBeUndefined();
    expect(overview.classes()).toContain('border-transparent');
    expect(overview.classes()).toContain('focus-visible:outline-ring');
  });

  it('prefetches tabs with a short fresh and stale cache window', () => {
    const wrapper = mount(SectionTabs, {
      props: { workspace: atstovavimas, activeSection: atstovavimas.sections[1] },
    });

    for (const link of wrapper.findAllComponents({ name: 'InertiaLink' })) {
      expect(link.props('prefetch')).toBe(true);
      expect(link.props('cacheFor')).toEqual(['15s', '1m']);
    }
  });

  it('collapses to nothing when the workspace has a single section', () => {
    const wrapper = mount(SectionTabs, {
      props: {
        workspace: workspace('rezervacijos', [section('rezervacijos', 'reservations.index')]),
      },
    });

    expect(wrapper.find('nav').exists()).toBe(false);
  });

  it('renders nothing without a workspace', () => {
    expect(mount(SectionTabs).find('nav').exists()).toBe(false);
    expect(
      mount(SectionTabs, { props: { workspace: workspace('empty', []) } })
        .find('nav')
        .exists(),
    ).toBe(false);
  });

  describe('on the institution → meeting → agenda item trail', () => {
    const visak = workspace(
      'atstovavimas',
      [
        section('apzvalga', 'dashboard.atstovavimas'),
        section('institucijos', 'institutions.index'),
        section('posedziai', 'meetings.index'),
        section('darbotvarkes_klausimai', 'agendaItems.index'),
      ],
      [],
      [
        menuEntry('apzvalga', ['apzvalga']),
        menuEntry('institucijos', ['institucijos']),
        menuEntry('posedziai', ['posedziai', 'darbotvarkes_klausimai']),
      ],
    );
    const meeting = {
      id: 'm1',
      start_time: '2026-09-12T10:00:00',
      institutions: [{ id: 'senatas', name: 'Vilniaus universiteto senatas' }],
    };

    const onAgendaItem = () => {
      vi.mocked(usePage).mockReturnValue(
        reactive({
          ...createMockPage(),
          component: 'Admin/Representation/ShowAgendaItem',
        }) as ReturnType<typeof usePage>,
      );
      clearTrail();
      enterAgendaItem({ id: 'a1', title: 'Dėl studijų programų' }, 3, meeting);
    };

    afterEach(() => {
      vi.restoreAllMocks();
      clearTrail();
    });

    const mountVisak = (activeSection = visak.sections[3]) =>
      mount(SectionTabs, {
        props: { workspace: visak, activeSection },
        global: { stubs: commonStubs },
      });

    it('names the tabs after the institution and the open agenda item', () => {
      onAgendaItem();
      const [institution, meetings] = mountVisak().findAll('[data-slot="section-tab-crumb"]');

      expect(institution!.find('a').attributes('href')).toBe(
        '/mocked-route/institutions.show?institution=senatas',
      );
      expect(institution!.find('a .truncate').text()).toBe('Vilniaus universiteto senatas');
      expect(institution!.find('[data-testid="dropdown-menu-content"] a').attributes('href')).toBe(
        '/mocked-route/institutions.index',
      );
      expect(institution!.find('a').attributes('aria-current')).toBeUndefined();
      expect(meetings!.find('a .truncate').text()).toBe('shell.trail.agenda_item');
      expect(meetings!.find('a').attributes('aria-current')).toBe('page');
      expect(meetings!.classes()).toContain('border-brand-fill');
    });

    it('keeps the meeting of the open agenda item behind the chevron', () => {
      onAgendaItem();
      const records = mountVisak().findAll('[data-slot="section-tab-record"]');

      expect(records.map((link) => [link.text(), link.attributes('href')])).toEqual([
        ['2026-09-12', '/mocked-route/meetings.show?meeting=m1'],
      ]);
    });

    it('offers the remembered agenda item from its meeting', () => {
      onAgendaItem();
      vi.mocked(usePage).mockReturnValue(
        reactive({
          ...createMockPage(),
          component: 'Admin/Representation/ShowMeeting',
        }) as ReturnType<typeof usePage>,
      );
      const wrapper = mountVisak(visak.sections[2]);

      expect(
        wrapper.findAll('[data-slot="section-tab-crumb"]')[1]!.find('a .truncate').text(),
      ).toBe('2026-09-12');
      expect(wrapper.get('[data-slot="section-tab-record"]').attributes('href')).toBe(
        '/mocked-route/agendaItems.show?agendaItem=a1',
      );
    });

    it('shows no crumbs once the user is off the record pages', () => {
      onAgendaItem();
      vi.mocked(usePage).mockReturnValue(
        reactive({
          ...createMockPage(),
          component: 'Admin/Representation/IndexMeeting',
        }) as ReturnType<typeof usePage>,
      );
      const tabs = mountVisak(visak.sections[2]).findAll('[data-slot="section-tab-crumb"]');

      expect(tabs.map((tab) => tab.find('a .truncate').text())).toEqual([
        'shell.sections.posedziai',
      ]);
    });
  });

  describe('when the tabs do not fit', () => {
    const organizacija = workspace('organizacija', [
      section('apzvalga', 'dashboard.organizacija'),
      section('nariai', 'users.index'),
      section('pareigybes', 'duties.index'),
      section('institucijos', 'institutions.index'),
    ]);

    // jsdom has no layout: a 250px row of 100px tabs, so the last two overflow.
    const fakeLayout = () => {
      vi.spyOn(HTMLElement.prototype, 'clientWidth', 'get').mockImplementation(function (
        this: HTMLElement,
      ) {
        return this.tagName === 'UL' ? 250 : 100;
      });
      vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(function (
        this: HTMLElement,
      ) {
        if (this.tagName !== 'LI') {
          return { left: 0, right: 250 } as DOMRect;
        }

        const index = [...(this.parentElement?.children ?? [])].indexOf(this);

        return { left: index * 100, right: (index + 1) * 100 } as DOMRect;
      });
    };

    const mountTabs = async (activeSection = organizacija.sections[0]) => {
      fakeLayout();
      const wrapper = mount(SectionTabs, {
        props: { workspace: organizacija, activeSection },
        global: { stubs: commonStubs },
      });
      await flushPromises();

      return wrapper;
    };

    afterEach(() => vi.restoreAllMocks());

    it('hides the overflowing tabs and lists exactly those under Daugiau', async () => {
      const wrapper = await mountTabs();
      const tabs = wrapper.findAll('li');

      expect(tabs.map((tab) => tab.classes().includes('invisible'))).toEqual([
        false,
        false,
        true,
        true,
      ]);
      expect(tabs[2].attributes('aria-hidden')).toBe('true');
      expect(tabs[2].find('a').attributes('tabindex')).toBe('-1');
      expect(
        wrapper
          .find('[data-testid="dropdown-menu-content"]')
          .findAll('a')
          .map((link) => link.text()),
      ).toEqual(['shell.sections.pareigybes', 'shell.sections.institucijos']);
      expect(wrapper.find('[data-slot="section-tabs-more"]').text()).toContain('common.more');
      expect(
        wrapper.find('[data-slot="section-tabs-more"]').attributes('aria-current'),
      ).toBeUndefined();
    });

    it('names the active section on the trigger when it has overflowed', async () => {
      const wrapper = await mountTabs(organizacija.sections[3]);
      const trigger = wrapper.find('[data-slot="section-tabs-more"]');

      expect(trigger.attributes('aria-current')).toBe('page');
      expect(trigger.classes()).toContain('border-brand-fill');
      expect(trigger.text()).toContain('shell.sections.institucijos');
    });
  });
});
