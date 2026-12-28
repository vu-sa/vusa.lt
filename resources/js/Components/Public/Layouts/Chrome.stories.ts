import { expect } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import SiteFooter from '@/Components/Public/FullWidth/SiteFooter.vue';
import MainNavigationMenuContent from '@/Components/Public/Nav/MainNavigationMenuContent.vue';
import SecondMenu from '@/Components/Public/Nav/SecondMenu.vue';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import {
  NavigationMenu,
  NavigationMenuItem,
  NavigationMenuList,
  NavigationMenuTrigger,
} from '@/Components/ui/navigation-menu';
import { createBreadcrumbState } from '@/Composables/useBreadcrumbsUnified';
import { navItem, navLink, publicPageProps } from '@/mocks/publicPageProps';
import { withPageProps } from '@/mocks/withPageProps';

import MainNavigation from './MainNavigation.vue';

/**
 * Shared public site chrome: header, secondary quick-links bar, mega menu panel, breadcrumbs, and
 * footer. Review in both themes with the toolbar.
 */
const meta = preview.meta({
  title: 'Public/Chrome/Header and footer',
  component: MainNavigation as Component,
  subcomponents: { SecondMenu, MainNavigationMenuContent, PublicBreadcrumbs, SiteFooter },
  globals: { surface: 'public' },
  decorators: [withPageProps(() => publicPageProps())],
});

export default meta;

/** Fixed header in production; wrapped with reserved height so it never overlaps adjacent docs blocks. */
export const Header = meta.story({
  parameters: { docs: { story: { inline: false, height: '360px' } } },
  render: () => ({
    components: { MainNavigation },
    template: '<div class="relative min-h-64"><MainNavigation :is-theme-dark="false" /></div>',
  }),
});

/** Guards the Language toolbar on public chrome: copy, the language button and links all follow it. */
export const HeaderInEnglish = Header.extend({
  tags: ['variant'],
  globals: { locale: 'en' },
  play: async ({ canvas, canvasElement }) => {
    await expect(await canvas.findByText('EN')).toBeVisible();
    await expect(document.documentElement).toHaveAttribute('lang', 'en');
    await expect(canvasElement.querySelector('a[href="/en"]')).toBeVisible();
  },
});

/** Tenant quick-links row (sentence case; primary nav stays uppercase). */
export const SecondaryBar = meta.story({
  render: () => ({
    components: { SecondMenu },
    template: '<SecondMenu />',
  }),
});

/** Mega-menu panel; the featured card stays fixed-dark in both themes by design. */
export const MegaMenuPanel = meta.story({
  render: () => ({
    components: { MainNavigationMenuContent },
    setup() {
      const item = navItem('VU SA', [
        [
          { name: 'Renginiai', type: 'heading' },
          navLink('Ad Astra', '/lt/ad-astra', 'Integracijos festivalis', {
            type: 'card',
            image: '/images/placeholders/foto1.jpg',
          }),
          navLink('Pirmakursių stovyklos', '/lt/stovyklos', 'Bendruomenės pradžia'),
        ],
        [
          { name: 'Projektai', type: 'heading' },
          navLink('START FM', 'https://startfm.lt', 'Studentų radijas 94.2'),
          navLink('Savanorystė', '/lt/savanoryste', 'Prisidėk prie pokyčių'),
        ],
      ]);

      return { item };
    },
    template:
      '<div class="max-w-4xl border border-border"><MainNavigationMenuContent :item="item" is-used-without-root /></div>',
  }),
});

/** Hairline breadcrumb trail rendered by `PublicLayout` above every page. */
export const Breadcrumbs = meta.story({
  render: () => ({
    components: { PublicBreadcrumbs },
    setup() {
      const state = createBreadcrumbState('public');
      state.set([
        { label: 'Pradinis', href: '/' },
        { label: 'Naujienos', href: '/lt/naujienos' },
        { label: 'Atstovavimas' },
      ]);

      return {};
    },
    template: '<div class="p-4"><PublicBreadcrumbs /></div>',
  }),
});

export const Footer = meta.story({
  render: () => ({
    components: { SiteFooter },
    template: '<SiteFooter />',
  }),
});

/** Interactive `MegaMenuPanel` toggles for standalone mode, disabled links and editor icons. */
export const Playground = meta
  .type<{
    args: { isUsedWithoutRoot: boolean; areLinksDisabled: boolean; showEditIcons: boolean };
  }>()
  .story({
    argTypes: {
      isUsedWithoutRoot: { control: 'boolean' },
      areLinksDisabled: { control: 'boolean' },
      showEditIcons: { control: 'boolean' },
    },
    args: {
      isUsedWithoutRoot: true,
      areLinksDisabled: false,
      showEditIcons: false,
    },
    parameters: {
      controls: { include: ['isUsedWithoutRoot', 'areLinksDisabled', 'showEditIcons'] },
    },
    render: (args) => ({
      components: {
        MainNavigationMenuContent,
        NavigationMenu,
        NavigationMenuItem,
        NavigationMenuList,
        NavigationMenuTrigger,
      },
      setup() {
        const item = navItem('VU SA', [
          [
            { name: 'Renginiai', type: 'heading' },
            navLink('Ad Astra', '/lt/ad-astra', 'Integracijos festivalis', {
              type: 'card',
              image: '/images/placeholders/foto1.jpg',
            }),
            navLink('Pirmakursių stovyklos', '/lt/stovyklos', 'Bendruomenės pradžia'),
          ],
          [
            { name: 'Projektai', type: 'heading' },
            navLink('START FM', 'https://startfm.lt', 'Studentų radijas 94.2'),
            navLink('Savanorystė', '/lt/savanoryste', 'Prisidėk prie pokyčių'),
          ],
        ]);

        return { args, item };
      },
      template: `
      <div class="p-4">
        <div v-if="args.isUsedWithoutRoot" class="max-w-4xl border border-border">
          <MainNavigationMenuContent
            :item="item"
            is-used-without-root
            :are-links-disabled="args.areLinksDisabled"
            :show-edit-icons="args.showEditIcons"
          >
            <template #editIconsLink>
              <span class="border border-border bg-secondary px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground">Redaguoti</span>
            </template>
            <template #editIconsBg>
              <span class="text-[11px] font-medium text-foreground">Redaguoti</span>
            </template>
          </MainNavigationMenuContent>
        </div>
        <NavigationMenu v-else model-value="vu-sa" :viewport="false" class="block max-w-4xl">
          <NavigationMenuList class="block">
            <NavigationMenuItem value="vu-sa">
              <NavigationMenuTrigger class="mb-2 border border-border">VU SA</NavigationMenuTrigger>
              <MainNavigationMenuContent
                :item="item"
                :is-used-without-root="false"
                :are-links-disabled="args.areLinksDisabled"
                :show-edit-icons="args.showEditIcons"
                class="static border border-border"
              >
                <template #editIconsLink>
                  <span class="border border-border bg-secondary px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground">Redaguoti</span>
                </template>
                <template #editIconsBg>
                  <span class="text-[11px] font-medium text-foreground">Redaguoti</span>
                </template>
              </MainNavigationMenuContent>
            </NavigationMenuItem>
          </NavigationMenuList>
        </NavigationMenu>
      </div>
    `,
    }),
  });
