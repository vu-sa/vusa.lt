import { afterEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';

import WorkspacePicker from '../WorkspacePicker.vue';

import { atstovavimas, grouped, pradzia, rezervacijos } from './fixtures';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

// Same reasoning as PadalinysSelector's test: reka's Popover portals and traps focus in ways jsdom
// cannot reproduce, so the pieces are stubbed and what is asserted is the wiring.
const stubs = {
  Popover: { props: ['open'], emits: ['update:open'], template: '<div :data-open="open"><slot /></div>' },
  PopoverTrigger: { template: '<div><slot /></div>' },
  PopoverContent: { emits: ['open-auto-focus', 'close-auto-focus'], template: '<div data-testid="panel"><slot /></div>' },
};

const mountPicker = (props: Record<string, unknown> = {}, attachTo?: HTMLElement) => mount(WorkspacePicker, {
  attachTo,
  props: {
    workspaces: [pradzia, atstovavimas, rezervacijos],
    activeWorkspace: atstovavimas,
    ...props,
  },
  global: { stubs },
});

const isOpen = (wrapper: ReturnType<typeof mount>) => wrapper.find('[data-open]').attributes('data-open') === 'true';

describe('WorkspacePicker', () => {
  it('uses a compact trigger alongside the search field', () => {
    const trigger = mountPicker().find('button');

    expect(trigger.classes()).toContain('h-8');
    expect(trigger.classes()).not.toContain('min-h-10');
    expect(trigger.classes()).toContain('pointer-coarse:h-11');
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('names the current workspace on the trigger', () => {
    expect(mountPicker().find('button').text()).toContain('shell.workspaces.atstovavimas.title');
  });

  it('lists every workspace, and describes only Mano and ViSAK', () => {
    const text = mountPicker().find('[data-testid="panel"]').text();

    for (const key of ['pradzia', 'atstovavimas', 'rezervacijos']) {
      expect(text).toContain(`shell.workspaces.${key}.title`);
    }
    expect(text).toContain('shell.workspaces.pradzia.description');
    expect(text).toContain('shell.workspaces.atstovavimas.description');
    expect(text).not.toContain('shell.workspaces.rezervacijos.description');
  });

  it('tags only experimental workspaces', () => {
    const wiki = { ...rezervacijos, key: 'wiki', label: 'shell.workspaces.wiki.title', experimental: true };
    const wrapper = mountPicker({ workspaces: [pradzia, wiki] });
    const tag = wrapper.get('[data-testid="workspace-experimental"]');

    expect(wrapper.findAll('[data-testid="workspace-experimental"]')).toHaveLength(1);
    expect(tag.text()).toBe('shell.chrome.experimental');
    expect(tag.element.closest('a')?.textContent).toContain('shell.workspaces.wiki.title');
  });

  it('marks the current workspace', () => {
    const wrapper = mountPicker();
    const links = wrapper.findAll('[data-slot="workspace-link"]');

    const current = links.find(link => link.text().includes('shell.workspaces.atstovavimas.title'));
    const other = links.find(link => link.text().includes('shell.workspaces.pradzia.title'));

    expect(current?.attributes('aria-current')).toBe('true');
    expect(other?.attributes('aria-current')).toBeUndefined();
    expect(links).toHaveLength(3);
  });

  it('links each workspace to its first section', () => {
    const link = mountPicker().findAll('a').find(candidate => candidate.text().includes('shell.workspaces.pradzia.title'));

    expect(link?.attributes('href')).toBe('/mocked-route/dashboard');
  });

  it('offers Visi skyriai only when the user may open it', () => {
    expect(mountPicker().text()).not.toContain('shell.chrome.all_sections');
    expect(mountPicker({ showAllSections: true }).text()).toContain('shell.chrome.all_sections');
  });

  describe('pages of a workspace', () => {
    const pages = (wrapper: ReturnType<typeof mountPicker>) => wrapper.findAll('[data-slot="workspace-page"]').map(link => link.text());
    const row = (wrapper: ReturnType<typeof mountPicker>, key: string) => wrapper.get(`[data-workspace="${key}"]`);

    const hover = async (wrapper: ReturnType<typeof mountPicker>, key: string) => {
      vi.useFakeTimers();
      await row(wrapper, key).trigger('pointerenter', { pointerType: 'mouse' });
      await vi.advanceTimersByTimeAsync(200);
    };

    it('opens with the workspaces alone, and again after a preview', async () => {
      const wrapper = mountPicker();
      expect(wrapper.find('[data-slot="workspace-pages"]').exists()).toBe(false);

      await hover(wrapper, 'rezervacijos');
      expect(wrapper.find('[data-slot="workspace-pages"]').exists()).toBe(true);

      await wrapper.findComponent(stubs.PopoverTrigger).trigger('pointerenter');
      expect(wrapper.find('[data-slot="workspace-pages"]').exists()).toBe(false);
    });

    it('marks the current page of the current workspace', async () => {
      const wrapper = mountPicker({ activeSection: atstovavimas.sections[1] });
      await hover(wrapper, 'atstovavimas');

      expect(pages(wrapper)).toEqual(['shell.sections.apzvalga', 'shell.sections.posedziai']);
      expect(wrapper.get('[data-slot="workspace-page"][aria-current]').text()).toBe('shell.sections.posedziai');
    });

    it('lists one row per menu entry, with separators between groups, and marks the entry holding the page', async () => {
      const wrapper = mountPicker({ workspaces: [grouped], activeWorkspace: grouped, activeSection: grouped.sections[4] });
      await hover(wrapper, grouped.key);
      const items = wrapper.findAll('[data-slot="workspace-pages"] li');

      expect(pages(wrapper)).toEqual(['shell.sections.apzvalga', 'shell.sections.posedziai', 'shell.menu.stebesena']);
      expect(items.map(item => item.classes().includes('border-t'))).toEqual([false, true, true]);
      expect(wrapper.get('[data-slot="workspace-page"][aria-current]').text()).toBe('shell.menu.stebesena');
      expect(wrapper.findAll('[data-slot="workspace-page"]')[2]!.attributes('href')).toBe('/mocked-route/dashboard.atstovavimas.padaliniai');
    });

    const hoverPage = async (wrapper: ReturnType<typeof mountPicker>, key: string) => {
      await wrapper.get(`[data-page="${key}"]`).trigger('pointerenter', { pointerType: 'mouse' });
      await vi.advanceTimersByTimeAsync(200);
    };
    const innerPages = (wrapper: ReturnType<typeof mountPicker>) => wrapper.findAll('[data-slot="workspace-inner-page"]');

    it('opens a third pane for an entry with several pages, and marks the current one', async () => {
      const wrapper = mountPicker({ workspaces: [grouped], activeWorkspace: grouped, activeSection: grouped.sections[4] });
      await hover(wrapper, grouped.key);
      expect(innerPages(wrapper)).toHaveLength(0);

      await hoverPage(wrapper, 'stebesena');
      expect(innerPages(wrapper).map(link => link.text())).toEqual(['shell.sections.padaliniu_apzvalga', 'shell.sections.statistika']);
      expect(innerPages(wrapper).map(link => link.attributes('aria-current'))).toEqual([undefined, 'page']);

      await hoverPage(wrapper, 'apzvalga');
      expect(innerPages(wrapper)).toHaveLength(0);
    });

    it('opens the pages under their entry when a third pane does not fit', async () => {
      const width = vi.spyOn(window, 'innerWidth', 'get').mockReturnValue(200);
      const wrapper = mountPicker({ workspaces: [grouped], activeWorkspace: grouped });
      await hover(wrapper, grouped.key);
      await hoverPage(wrapper, 'posedziai');

      expect(wrapper.find('[data-slot="workspace-inner-pages"]').exists()).toBe(false);
      expect(innerPages(wrapper).map(link => link.text())).toEqual(['shell.sections.darbotvarkes_klausimai']);
      width.mockRestore();
    });

    it('gives each workspace a pane of its own instead of moving one', async () => {
      const wrapper = mountPicker();
      await hover(wrapper, 'atstovavimas');
      const first = wrapper.get('[data-slot="workspace-pages"]').element;

      await hover(wrapper, 'rezervacijos');
      expect(wrapper.get('[data-slot="workspace-pages"]').element).not.toBe(first);
    });

    it('switches only after the pointer rests on a workspace', async () => {
      vi.useFakeTimers();
      const wrapper = mountPicker();

      await row(wrapper, 'rezervacijos').trigger('pointerenter', { pointerType: 'mouse' });
      await row(wrapper, 'rezervacijos').trigger('pointerleave');
      await vi.advanceTimersByTimeAsync(200);
      expect(pages(wrapper)).toEqual([]);

      await row(wrapper, 'rezervacijos').trigger('pointerenter', { pointerType: 'mouse' });
      await vi.advanceTimersByTimeAsync(200);
      expect(pages(wrapper)).toContain('shell.sections.rezervacijos');
    });

    it('shows the pages on the first tap and opens the workspace on the second', async () => {
      const wrapper = mountPicker();
      const tap = async () => {
        const link = wrapper.get('[data-workspace="rezervacijos"]').element;
        const down = new Event('pointerdown', { bubbles: true });
        Object.assign(down, { pointerType: 'touch' });
        link.dispatchEvent(down);
        const click = new MouseEvent('click', { bubbles: true, cancelable: true });
        link.dispatchEvent(click);
        await wrapper.vm.$nextTick();

        return click.defaultPrevented;
      };

      expect(await tap()).toBe(true);
      expect(pages(wrapper)).toContain('shell.sections.rezervacijos');
      expect(wrapper.get('[data-workspace="rezervacijos"]').attributes('data-previewed')).toBe('true');
    });

    it('moves between the two lists with the arrow keys', async () => {
      const wrapper = mountPicker({}, document.body);
      wrapper.findComponent(stubs.Popover).vm.$emit('update:open', true);
      await wrapper.vm.$nextTick();

      await wrapper.get('[data-workspace="atstovavimas"]').trigger('keydown', { key: 'ArrowRight' });
      await vi.waitFor(() => expect(document.activeElement?.getAttribute('data-slot')).toBe('workspace-page'));

      await wrapper.get('[data-slot="workspace-page"]').trigger('keydown', { key: 'ArrowLeft' });
      expect(document.activeElement?.getAttribute('data-workspace')).toBe('atstovavimas');
      wrapper.unmount();
    });
  });

  it('moves focus for a keyboard open but leaves it alone on hover', async () => {
    const wrapper = mountPicker();
    const prevented = async () => {
      const event = new Event('closeAutoFocus', { cancelable: true });
      wrapper.findComponent(stubs.PopoverContent).vm.$emit('close-auto-focus', event);
      await wrapper.vm.$nextTick();

      return event.defaultPrevented;
    };

    wrapper.findComponent(stubs.Popover).vm.$emit('update:open', true);
    expect(await prevented()).toBe(false);
  });

  it('opens on hover, and closes only after the grace period', async () => {
    vi.useFakeTimers();
    const wrapper = mountPicker();
    const trigger = wrapper.findComponent(stubs.PopoverTrigger);

    await trigger.trigger('pointerenter');
    expect(isOpen(wrapper)).toBe(true);

    await trigger.trigger('pointerleave');
    await vi.advanceTimersByTimeAsync(100);
    expect(isOpen(wrapper)).toBe(true);

    await vi.advanceTimersByTimeAsync(100);
    expect(isOpen(wrapper)).toBe(false);
  });

  it('leaves opening and closing to the tap itself on touch', async () => {
    vi.useFakeTimers();
    const wrapper = mountPicker();
    const trigger = wrapper.findComponent(stubs.PopoverTrigger);

    await trigger.trigger('pointerenter', { pointerType: 'touch' });
    expect(isOpen(wrapper)).toBe(false);

    wrapper.findComponent(stubs.Popover).vm.$emit('update:open', true);
    await trigger.trigger('pointerleave', { pointerType: 'touch' });
    await vi.advanceTimersByTimeAsync(400);
    expect(isOpen(wrapper)).toBe(true);
  });

  it('stays open when the pointer moves from the trigger into the panel', async () => {
    vi.useFakeTimers();
    const wrapper = mountPicker();

    await wrapper.findComponent(stubs.PopoverTrigger).trigger('pointerenter');
    await wrapper.findComponent(stubs.PopoverTrigger).trigger('pointerleave');
    await wrapper.findComponent(stubs.PopoverContent).trigger('pointerenter');
    await vi.advanceTimersByTimeAsync(400);

    expect(isOpen(wrapper)).toBe(true);
  });

  it('ignores the click that follows a hover-open instead of closing the panel again', async () => {
    const wrapper = mountPicker();

    await wrapper.findComponent(stubs.PopoverTrigger).trigger('pointerenter');
    wrapper.findComponent(stubs.Popover).vm.$emit('update:open', false);
    await wrapper.vm.$nextTick();

    expect(isOpen(wrapper)).toBe(true);
  });
});
