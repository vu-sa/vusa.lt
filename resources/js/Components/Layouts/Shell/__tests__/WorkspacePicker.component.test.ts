import { afterEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';

import WorkspacePicker from '../WorkspacePicker.vue';

import { atstovavimas, pradzia, rezervacijos } from './fixtures';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

// Same reasoning as PadalinysSelector's test: reka's Popover portals and traps focus in ways jsdom
// cannot reproduce, so the pieces are stubbed and what is asserted is the wiring.
const stubs = {
  Popover: { props: ['open'], emits: ['update:open'], template: '<div :data-open="open"><slot /></div>' },
  PopoverTrigger: { template: '<div><slot /></div>' },
  PopoverContent: { emits: ['open-auto-focus', 'close-auto-focus'], template: '<div data-testid="panel"><slot /></div>' },
};

const mountPicker = (props: Record<string, unknown> = {}) => mount(WorkspacePicker, {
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

  it('lists every workspace with its description', () => {
    const text = mountPicker().find('[data-testid="panel"]').text();

    for (const key of ['pradzia', 'atstovavimas', 'rezervacijos']) {
      expect(text).toContain(`shell.workspaces.${key}.title`);
      expect(text).toContain(`shell.workspaces.${key}.description`);
    }
  });

  it('tags only experimental workspaces', () => {
    const wiki = { ...rezervacijos, key: 'wiki', label: 'shell.workspaces.wiki.title', experimental: true };
    const wrapper = mountPicker({ workspaces: [pradzia, wiki] });
    const tag = wrapper.get('[data-testid="workspace-experimental"]');

    expect(wrapper.findAll('[data-testid="workspace-experimental"]')).toHaveLength(1);
    expect(tag.text()).toBe('shell.chrome.experimental');
    expect(tag.element.closest('a')?.textContent).toContain('shell.workspaces.wiki.title');
  });

  it('marks the current workspace and only lists workspace links', () => {
    const wrapper = mountPicker();
    const links = wrapper.findAll('a');

    const current = links.find(link => link.text().includes('shell.workspaces.atstovavimas.title'));
    const other = links.find(link => link.text().includes('shell.workspaces.pradzia.title'));

    expect(current?.attributes('aria-current')).toBe('true');
    expect(current?.classes()).toContain('border-brand-fill');
    expect(other?.attributes('aria-current')).toBeUndefined();
    expect(links).toHaveLength(3);
    expect(links.some(link => link.text().includes('shell.sections.'))).toBe(false);
  });

  it('links each workspace to its first section', () => {
    const link = mountPicker().findAll('a').find(candidate => candidate.text().includes('shell.workspaces.pradzia.title'));

    expect(link?.attributes('href')).toBe('/mocked-route/dashboard');
  });

  it('offers Visi skyriai only when the user may open it', () => {
    expect(mountPicker().text()).not.toContain('shell.chrome.all_sections');
    expect(mountPicker({ showAllSections: true }).text()).toContain('shell.chrome.all_sections');
  });

  it('renders a workspace quick section link only when the catalog includes one and marks it current when active', () => {
    expect(mountPicker().findAll('[data-slot="workspace-quick-link"]')).toHaveLength(0);

    const visakWithPadaliniai = {
      ...atstovavimas,
      quickSections: [{
        key: 'padaliniu_apzvalga',
        label: 'shell.sections.padaliniu_apzvalga',
        routeName: 'dashboard.atstovavimas.padaliniai',
        routeParams: {},
      }],
    };
    const wrapper = mountPicker({
      workspaces: [pradzia, visakWithPadaliniai, rezervacijos],
      activeWorkspace: visakWithPadaliniai,
      activeSection: { ...atstovavimas.sections[0], key: 'padaliniu_apzvalga' },
    });

    const quickLink = wrapper.get('[data-slot="workspace-quick-link"]');
    expect(quickLink.attributes('href')).toBe('/mocked-route/dashboard.atstovavimas.padaliniai');
    expect(quickLink.text()).toContain('shell.sections.padaliniu_apzvalga');
    expect(quickLink.attributes('aria-current')).toBe('page');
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

    await trigger.trigger('mouseenter');
    expect(isOpen(wrapper)).toBe(true);

    await trigger.trigger('mouseleave');
    await vi.advanceTimersByTimeAsync(100);
    expect(isOpen(wrapper)).toBe(true);

    await vi.advanceTimersByTimeAsync(100);
    expect(isOpen(wrapper)).toBe(false);
  });

  it('stays open when the pointer moves from the trigger into the panel', async () => {
    vi.useFakeTimers();
    const wrapper = mountPicker();

    await wrapper.findComponent(stubs.PopoverTrigger).trigger('mouseenter');
    await wrapper.findComponent(stubs.PopoverTrigger).trigger('mouseleave');
    await wrapper.findComponent(stubs.PopoverContent).trigger('mouseenter');
    await vi.advanceTimersByTimeAsync(400);

    expect(isOpen(wrapper)).toBe(true);
  });

  it('ignores the click that follows a hover-open instead of closing the panel again', async () => {
    const wrapper = mountPicker();

    await wrapper.findComponent(stubs.PopoverTrigger).trigger('mouseenter');
    wrapper.findComponent(stubs.Popover).vm.$emit('update:open', false);
    await wrapper.vm.$nextTick();

    expect(isOpen(wrapper)).toBe(true);
  });
});
