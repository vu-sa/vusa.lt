import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { clearTrail, enterLearningStep } from '@/Composables/useRecordTrail';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

import MobileContextBar from '../MobileContextBar.vue';
import { atstovavimas, grouped, section, workspace } from './fixtures';

const { stubGlobal, restoreGlobals } = scopedGlobals();

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const toggleSearch = vi.fn();
vi.mock('@/Composables/useCommandPalette', () => ({
  useCommandPalette: () => ({ toggle: toggleSearch }),
}));

const mounted: Array<ReturnType<typeof mount>> = [];
const mountBar = (props: Record<string, unknown> = {}) => {
  const wrapper = mount(MobileContextBar, {
    props: { activeWorkspace: atstovavimas, activeSection: atstovavimas.sections[1], ...props },
    attachTo: document.body,
  });
  mounted.push(wrapper);
  return wrapper;
};

const switcher = () => document.body.querySelector('[data-slot="mobile-section-switcher"]');

beforeEach(() => {
  clearTrail();
  vi.mocked(usePage).mockReturnValue(createMockPage());
  stubGlobal('route', (name?: string) =>
    name ? `/mano/${name}` : { current: (pattern: string) => pattern === 'learningPath.reps' },
  );
});

afterEach(() => {
  // Unmount before the route stub goes, or a pending recompute calls an undefined route().
  mounted.splice(0).forEach((wrapper) => wrapper.unmount());
  clearTrail();
  document.body.innerHTML = '';
  restoreGlobals();
});

describe('MobileContextBar', () => {
  it('names the open page, and lists the pages of an entry in the switcher', async () => {
    const wrapper = mountBar({ activeWorkspace: grouped, activeSection: grouped.sections[4] });
    const button = wrapper.get('[data-tour="section-switcher"]');

    expect(button.text()).toContain('shell.sections.statistika');
    await button.trigger('click');
    await flushPromises();

    const links = [...switcher()!.querySelectorAll('[data-slot="mobile-section-child"]')];
    expect(links.map((link) => link.textContent?.trim())).toEqual([
      'shell.sections.darbotvarkes_klausimai',
      'shell.sections.padaliniu_apzvalga',
      'shell.sections.statistika',
    ]);
    expect(links.map((link) => link.getAttribute('aria-current'))).toEqual([null, null, 'page']);
    (links[2] as HTMLElement).click();
    await flushPromises();

    expect(switcher()).toBeNull();
  });

  it('names a learning record before its section', () => {
    vi.mocked(usePage).mockReturnValue({
      ...createMockPage(),
      component: 'Admin/Learning/ShowLearningStep',
    });
    enterLearningStep({ id: 42, title: 'Pasiruošk posėdžiui' });

    const kelias = section('kelias', 'learningPath.show');
    const text = mountBar({
      activeWorkspace: workspace('pradzia', [kelias]),
      activeSection: kelias,
    })
      .get('[data-tour="section-switcher"]')
      .text();

    expect(text).toContain('Pasiruošk posėdžiui');
    expect(text).not.toContain('shell.sections.kelias');
  });

  it('names the workspace and the section you are in', () => {
    const wrapper = mountBar();
    const button = wrapper.get('[data-tour="section-switcher"]');

    expect(button.text()).toContain('shell.workspaces.atstovavimas.title');
    expect(button.text()).toContain('shell.sections.posedziai');
  });

  it('opens search from the bar', async () => {
    await mountBar().get('[data-tour="command-palette-mobile"]').trigger('click');

    expect(toggleSearch).toHaveBeenCalledOnce();
  });

  it('names only the workspace on its overview', () => {
    const text = mountBar({ activeSection: atstovavimas.sections[0] })
      .get('[data-tour="section-switcher"]')
      .text();

    expect(text).toContain('shell.workspaces.atstovavimas.title');
    expect(text).not.toContain('shell.sections.apzvalga');
  });

  it("opens a switcher with only this workspace's sections, the current one marked", async () => {
    const wrapper = mountBar();

    await wrapper.get('[data-tour="section-switcher"]').trigger('click');
    await flushPromises();

    const links = [...switcher()!.querySelectorAll('a')];
    expect(links.map((link) => link.getAttribute('href'))).toEqual([
      '/mano/dashboard.atstovavimas',
      '/mano/meetings.index',
    ]);
    expect(links.map((link) => link.getAttribute('aria-current'))).toEqual([null, 'page']);
  });

  it('hands off to Meniu for other workspaces', async () => {
    const wrapper = mountBar();

    await wrapper.get('[data-tour="section-switcher"]').trigger('click');
    await flushPromises();
    (
      switcher()!.querySelector('[data-slot="mobile-section-switcher-menu"]') as HTMLElement
    ).click();
    await flushPromises();

    expect(wrapper.emitted('menu')).toHaveLength(1);
    expect(switcher()).toBeNull();
  });

  it('goes straight to Meniu on a page outside every workspace', async () => {
    const wrapper = mountBar({ activeWorkspace: undefined, activeSection: undefined });

    expect(wrapper.get('[data-tour="section-switcher"]').text()).toContain('shell.chrome.product');
    await wrapper.get('[data-tour="section-switcher"]').trigger('click');

    expect(wrapper.emitted('menu')).toHaveLength(1);
  });
});
