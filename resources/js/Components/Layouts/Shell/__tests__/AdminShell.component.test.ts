import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { usePage } from '@inertiajs/vue3';
import { defineComponent, h } from 'vue';

import { createShellFocusProvider, type ShellFocusContext } from '@/Composables/useShellFocus';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

import AdminShell from '../AdminShell.vue';

import { atstovavimas, pradzia } from './fixtures';

const { stubGlobal, restoreGlobals } = scopedGlobals();

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
// `virtual:pwa-register` only exists inside a Vite build.
vi.mock('@/Composables/usePWA', () => ({ usePWA: () => ({ isPWA: false, setAppBadge: vi.fn() }) }));

beforeEach(() => {
  stubGlobal('route', () => ({ current: () => 'pages.edit', params: {} }));
});

afterEach(() => {
  restoreGlobals();
});

const stubs = {
  StartFmPlayer: true,
  StagingBanner: {
    props: ['dismissed', 'compact'],
    emits: ['update:dismissed'],
    template: '<button data-testid="staging" :data-compact="compact" :data-dismissed="dismissed" @click="$emit(\'update:dismissed\', !dismissed)" />',
  },
  ImpersonateBanner: true,
  MobileMenuPanel: true,
  SectionTabs: { template: '<nav data-testid="section-tabs" v-bind="$attrs" />' },
  MobileBottomBar: { template: '<nav data-testid="bottom-bar" />' },
  MobileContextBar: { template: '<div data-testid="context-bar"><slot name="staging-warning" /></div>' },
  ShellTopBar: { props: ['focused'], template: '<header data-testid="top-bar" :data-focused="focused"><slot name="staging-warning" /></header>' },
};

function mountShell() {
  let focus: ShellFocusContext | undefined;

  const Host = defineComponent({
    setup() {
      focus = createShellFocusProvider();
      return () => h(AdminShell, null, { default: () => h('p', 'Puslapis') });
    },
  });

  const wrapper = mount(Host, { global: { stubs } });

  return { wrapper, focus: () => focus! };
}

describe('AdminShell focus mode', () => {
  it('keeps the navigation over the scrolling page while the mobile bar stays outside', () => {
    const { wrapper } = mountShell();
    const scrollArea = wrapper.find('[data-slot="admin-scroll-area"]');

    expect(scrollArea.classes()).toContain('overflow-auto');
    expect(scrollArea.attributes('scroll-region')).toBeDefined();
    expect(scrollArea.find('[data-testid="top-bar"]').exists()).toBe(false);
    expect(scrollArea.find('[data-slot="admin-page-measure"]').text()).toBe('Puslapis');
    expect(scrollArea.find('[data-testid="bottom-bar"]').exists()).toBe(false);
    const bottomStack = wrapper.get('[data-slot="shell-bottom-stack"]');
    expect(bottomStack.find('start-fm-player-stub').exists()).toBe(true);
    expect(bottomStack.find('#shell-mobile-actions').exists()).toBe(true);
    expect(bottomStack.find('[data-testid="bottom-bar"]').exists()).toBe(true);
  });

  it('wears the panel glass at the top of a page and a denser ground once content scrolls under it', async () => {
    const { wrapper } = mountShell();
    const chrome = wrapper.get('[data-slot="shell-chrome"]');
    const scrollArea = wrapper.get('[data-slot="admin-scroll-area"]');

    expect(chrome.classes()).toContain('bg-(--panel)');
    expect(chrome.classes()).toContain('[.a11y-contrast_&]:bg-background');

    Object.defineProperty(scrollArea.element, 'scrollTop', { value: 120, configurable: true });
    await scrollArea.trigger('scroll');
    expect(chrome.classes()).toContain('bg-background/85');
    expect(chrome.classes()).not.toContain('bg-(--panel)');

    Object.defineProperty(scrollArea.element, 'scrollTop', { value: 0, configurable: true });
    await scrollArea.trigger('scroll');
    expect(chrome.classes()).toContain('bg-(--panel)');
  });

  it('keeps the chrome out of page view transitions and the window pinned at the top', async () => {
    const { wrapper } = mountShell();
    const scrollTo = vi.spyOn(window, 'scrollTo').mockImplementation(() => undefined);

    expect(wrapper.get('[data-slot="shell-chrome"]').classes()).toContain('[view-transition-name:admin-chrome]');
    expect(wrapper.get('[data-slot="shell-chrome"]').classes()).toContain('backdrop-blur-md');
    expect(wrapper.get('[data-slot="shell-chrome"]').classes()).toContain('[.a11y-contrast_&]:backdrop-blur-none');

    Object.defineProperty(window, 'scrollY', { value: 34, configurable: true });
    document.dispatchEvent(new FocusEvent('focusout'));

    expect(scrollTo).toHaveBeenCalledWith(0, 0);

    Object.defineProperty(window, 'scrollY', { value: 0, configurable: true });
    wrapper.unmount();
  });

  it('shows the navigation chrome when no form is open', () => {
    const { wrapper } = mountShell();

    expect(wrapper.find('[data-testid="section-tabs"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="bottom-bar"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="top-bar"]').attributes('data-focused')).toBe('false');
  });

  it('gives way to the form while one holds focus, and returns when it leaves', async () => {
    const { wrapper, focus } = mountShell();

    const release = focus().enter();
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-testid="section-tabs"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="context-bar"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="bottom-bar"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="top-bar"]').attributes('data-focused')).toBe('true');

    release();
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-testid="section-tabs"]').exists()).toBe(true);
  });

  it('stays focused across a form-to-form visit, where the next form enters before the last leaves', async () => {
    const { wrapper, focus } = mountShell();

    const releaseFirst = focus().enter();
    const releaseSecond = focus().enter();
    releaseFirst();
    releaseFirst();
    await wrapper.vm.$nextTick();

    expect(focus().isFocused.value).toBe(true);

    releaseSecond();
    expect(focus().isFocused.value).toBe(false);
  });
});

describe('AdminShell on phones', () => {
  const onRoute = (routeName: string) => {
    stubGlobal('route', () => ({ current: () => routeName, params: {} }));
    vi.mocked(usePage).mockReturnValue(createMockPage({
      adminNavigation: { workspaces: [pradzia, atstovavimas] },
    }) as ReturnType<typeof usePage>);
  };

  it.each(['dashboard', 'meetings.index'])('swaps the tab row for the context bar below md on %s', (routeName) => {
    onRoute(routeName);
    const { wrapper } = mountShell();

    expect(wrapper.find('[data-testid="section-tabs"]').classes()).toContain('max-md:hidden');
    expect(wrapper.get('[data-slot="shell-chrome"]').find('[data-testid="context-bar"]').exists()).toBe(true);
  });
});

describe('AdminShell staging warning', () => {
  const storageKey = () => `admin-staging-warning:${usePage().props.auth?.user.id}`;

  afterEach(() => localStorage.removeItem(storageKey()));

  it('keeps the collapsed state across shell mounts and lets the topbar reopen it', async () => {
    const key = storageKey();
    const first = mountShell();
    await first.wrapper.findAll('[data-testid="staging"]')[0].trigger('click');

    expect(localStorage.getItem(key)).toBe('true');
    first.wrapper.unmount();

    const second = mountShell();
    const topbarWarning = second.wrapper.find('[data-testid="top-bar"] [data-testid="staging"]');
    expect(topbarWarning.attributes('data-dismissed')).toBe('true');
    await topbarWarning.trigger('click');

    expect(localStorage.getItem(key)).toBe('false');
    second.wrapper.unmount();
  });
});

describe('AdminShell accessibility', () => {
  it('renders a skip-to-content link pointing to main content', () => {
    const { wrapper } = mountShell();
    const skipLink = wrapper.find('a[href="#main-content"]');
    expect(skipLink.exists()).toBe(true);
    expect(skipLink.classes()).toContain('sr-only');

    const main = wrapper.find('main#main-content');
    expect(main.exists()).toBe(true);
  });
});
