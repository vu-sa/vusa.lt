<template>
  <component :is="rootElement" class="bg-popover text-popover-foreground">
    <ul :class="ulClasses">
      <li
        v-for="(links, columnIndex) in item.links"
        :key="columnIndex"
        class="flex flex-col"
        :class="
          isMediaColumn(links)
            ? 'p-0 dark:border-b dark:border-border/50 dark:last:border-b-0 lg:dark:border-r lg:dark:border-b-0 lg:dark:last:border-r-0' +
              ' [.a11y-contrast_&]:border-b [.a11y-contrast_&]:border-border [.a11y-contrast_&]:last:border-b-0' +
              ' lg:[.a11y-contrast_&]:border-r lg:[.a11y-contrast_&]:border-b-0 lg:[.a11y-contrast_&]:last:border-r-0'
            : 'border-b border-border/50 p-6 last:border-b-0 lg:border-r lg:border-b-0 lg:last:border-r-0'
        "
      >
        <template v-for="(link, index) in links" :key="link.id ?? link.name">
          <div
            v-if="link.type === 'divider'"
            v-bind="previewAttrs(link)"
            :class="['my-4 border-t border-border/50', dimClass(link)]"
          >
            <slot v-if="showEditIcons" :index :link :links name="editIconsDivider" />
          </div>

          <div
            v-else-if="link.type === 'heading' && !isLinked(link)"
            v-bind="previewAttrs(link)"
            :class="[
              'u-eyebrow mt-6 mb-3 flex items-center gap-1.5 border-b border-border/50 pb-3 first:mt-0',
              dimClass(link),
            ]"
          >
            <Icon v-if="link.icon" :icon="`fluent:${link.icon}`" class="size-3.5 shrink-0" />
            {{ link.name }}
          </div>

          <component
            :is="isUsedWithoutRoot ? linkComponent : NavigationMenuLink"
            v-else-if="link.type === 'card'"
            :as="isUsedWithoutRoot ? undefined : linkComponent"
            prefetch
            v-bind="previewAttrs(link)"
            :href="safeHref(link.url)"
            :target="link.new_tab ? '_blank' : undefined"
            :rel="link.new_tab ? 'noopener' : undefined"
            :class="[
              // Fixed-dark card: the scrim keeps the white copy legible in either theme, so it
              // does not follow the surface the way the rest of the panel does. `--ink` is the
              // shared ground for that — see the hero and the podcast panel.
              // Fills the cell: a photograph that stops short of the panel edge reads as a
              // thumbnail pinned to a card, not as the panel's featured image.
              'group relative flex overflow-hidden bg-ink transition-all duration-300',
              mediaCardSizeClass(links, link),
              'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
              dimClass(link),
            ]"
            @click="handleCloseMenu"
          >
            <MediaImage
              v-if="link.image"
              :class="[
                'absolute top-0 left-0 size-full object-cover contrast-110 transition-transform duration-400',
                'group-hover:scale-103',
                resolveImageOverlay(link),
                resolveImageBlur(link),
              ]"
              :style="{ objectPosition: link.image_focal ?? '50% 50%' }"
              :src="link.image"
              sizes="(min-width: 1280px) 640px, 50vw"
              alt=""
            />
            <div
              class="absolute top-0 left-0 size-full transition-opacity duration-300 group-hover:opacity-90"
              :class="resolveImageGradient(link)"
            />
            <div :class="['relative z-10 mt-auto', isCompactCard(links) ? 'p-4' : 'p-6']">
              <p
                v-if="link.eyebrow"
                class="mb-1 text-2xs font-bold tracking-[0.2em] text-brand-fill uppercase"
              >
                {{ link.eyebrow }}
              </p>
              <p
                :class="[
                  'inline-flex items-center gap-1.5 leading-tight font-bold text-balance text-white uppercase',
                  isCompactCard(links) ? 'text-sm' : 'text-lg',
                ]"
              >
                <span
                  class="[.a11y-underline_&]:underline [.a11y-underline_&]:underline-offset-2"
                  >{{ link.name }}</span
                >
                <IFluentOpen16Regular
                  v-if="link.new_tab"
                  class="size-3.5 opacity-80"
                  aria-hidden="true"
                />
                <Badge v-if="link.small_text" :variant="link.badge_variant ?? 'rose'" class="ml-1">
                  {{ link.small_text }}
                </Badge>
              </p>
              <p
                v-if="link.description"
                :class="[
                  'mt-1 text-xs leading-relaxed text-white/70',
                  isCompactCard(links) ? 'line-clamp-1' : 'mt-1.5 line-clamp-2',
                ]"
              >
                {{ link.description }}
              </p>
              <span
                v-if="link.cta && !isCompactCard(links)"
                class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold tracking-wide text-brand-fill uppercase"
              >
                {{ link.cta }}
                <IFluentArrowRight16Regular
                  class="size-3.5 transition-transform group-hover:translate-x-1"
                  aria-hidden="true"
                />
              </span>
            </div>
            <div
              v-if="showEditIcons"
              class="relative z-20 my-auto inline-flex h-fit bg-background/90 p-2"
            >
              <slot :index :link :links name="editIconsBg" />
            </div>
          </component>

          <component
            :is="isUsedWithoutRoot ? linkComponent : NavigationMenuLink"
            v-else
            :as="isUsedWithoutRoot ? undefined : linkComponent"
            prefetch
            v-bind="previewAttrs(link)"
            :href="safeHref(link.url)"
            :target="link.new_tab ? '_blank' : undefined"
            :rel="link.new_tab ? 'noopener' : undefined"
            :class="[
              'group flex h-fit items-center text-left transition-colors',
              'focus:outline-2 focus:-outline-offset-2 focus:outline-ring',
              linkClasses(link),
              dimClass(link),
              link.featured && 'border-l-2 border-brand pl-3',
            ]"
            @click="handleCloseMenu"
          >
            <div class="flex w-full items-center justify-between gap-2">
              <div class="h-fit">
                <div class="inline-flex items-center gap-1.5" :class="textClasses(link)">
                  <Icon
                    v-if="link.icon"
                    :icon="`fluent:${link.icon}`"
                    :class="[
                      'shrink-0',
                      link.type === 'heading' ? 'size-3.5' : 'mr-0.5 size-5 text-brand',
                    ]"
                  />
                  <span
                    class="[.a11y-underline_&]:underline [.a11y-underline_&]:underline-offset-2"
                    >{{ link.name }}</span
                  >
                  <IFluentOpen16Regular
                    v-if="link.new_tab"
                    class="size-3.5 opacity-60"
                    aria-hidden="true"
                  />
                  <!-- Slides in on hover instead of sitting there permanently: with one per row it
                       would read as a column of arrows rather than a pointer to the hovered link. -->
                  <IFluentArrowRight16Regular
                    v-if="link.type !== 'heading'"
                    class="size-3.5 -translate-x-1 opacity-0 transition-all group-hover:translate-x-0 group-hover:opacity-100"
                    aria-hidden="true"
                  />
                  <Badge
                    v-if="link.small_text"
                    :variant="link.badge_variant ?? 'rose'"
                    class="ml-1"
                  >
                    {{ link.small_text }}
                  </Badge>
                </div>
                <p
                  v-if="link.description && link.type !== 'heading'"
                  class="mt-0.5 line-clamp-2 text-xs leading-snug text-muted-foreground"
                >
                  {{ link.description }}
                </p>
              </div>
              <slot v-if="showEditIcons" :index :link :links name="editIconsLink" />
            </div>
          </component>
        </template>
      </li>
    </ul>
  </component>
</template>

<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { computed, markRaw } from 'vue';
import IFluentOpen16Regular from '~icons/fluent/open-16-regular';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import { Badge } from '@/Components/ui/badge';
import { NavigationMenuContent, NavigationMenuLink } from '@/Components/ui/navigation-menu';
import { safeHref } from '@/Utils/safeHref';

import SmartLink from '../SmartLink.vue';
import {
  resolveCols,
  resolveImageBlur,
  resolveImageGradient,
  resolveImageOverlay,
} from './navLinkStyles';
import type { NavItem, NavLink } from './types';

const { isUsedWithoutRoot, areLinksDisabled, item, focusedLinkId } = defineProps<{
  isUsedWithoutRoot?: boolean;
  areLinksDisabled?: boolean;
  item: NavItem;
  showEditIcons?: boolean;
  /** An editor's preview: the link being edited, with the ones around it dimmed. */
  focusedLinkId?: number;
}>();

const emit = defineEmits<{ closeMenu: [] }>();

/** Hovering colours a link and slides an arrow in; a filled swatch per row would turn the panel into a grid of buttons. */
const textClasses = (link: NavLink) =>
  link.type === 'heading'
    ? 'u-eyebrow transition-colors group-hover:text-foreground'
    : 'text-sm font-bold text-foreground transition-colors group-hover:text-brand';

/** A linked heading keeps the rule of a plain one; a link with a description gets more room. */
const linkClasses = (link: NavLink) => {
  if (link.type === 'heading') {
    return 'mb-3 mt-6 border-b border-border/50 pb-3 first:mt-0';
  }
  return [link.description ? 'py-2.5' : 'py-1.5', 'focus-visible:text-brand'];
};

const isLinked = (link: NavLink) => Boolean(link.url) && link.url !== '#';

const rootElement = computed(() => (isUsedWithoutRoot ? 'div' : NavigationMenuContent));

/**
 * No gap and no width: the panel is as wide as the header (see NavigationMenuViewport), and its
 * columns are separated by a rule rather than by whitespace — the same hairline vocabulary the
 * rest of the surface uses. Each column owns its own padding, which is why there is none here.
 */
const ulClasses = computed(() => [
  'grid max-lg:max-h-[calc(100dvh-20rem)] lg:max-h-[calc(100vh-10rem)] w-full overflow-y-auto content-stretch',
  resolveCols(item.cols),
]);

const linkComponent = computed(() => (areLinksDisabled ? 'div' : markRaw(SmartLink)));

function renderableLinks(links: NavLink[]): NavLink[] {
  return links.filter((link) => link.type !== 'divider' && link.type !== 'heading');
}

/** A column of nothing but cards: they fill the cell edge to edge, so it adds no padding. */
function isMediaColumn(links: NavLink[]): boolean {
  const visible = links.filter((link) => link.type !== 'divider');

  return visible.length > 0 && visible.every((link) => link.type === 'card');
}

/**
 * More than two cards in a column means each is a row in a list, not a feature — so the copy
 * drops to one line and the CTA goes. A column has to hold five without the panel scrolling.
 */
function isCompactCard(links: NavLink[]): boolean {
  return renderableLinks(links).length > 2;
}

/**
 * A lone card grows to fill its column; a stack of them takes a fixed height so five fit. The
 * authored `tall` only applies to a lone card — it is the "this card carries the section" switch,
 * and honouring it in a stack is what made a five-card column overflow.
 */
function mediaCardSizeClass(links: NavLink[], link: NavLink): string {
  const count = renderableLinks(links).length;

  if (count === 1) {
    return link.image_height === 'tall' ? 'min-h-[20rem] flex-1' : 'min-h-[11rem] flex-1';
  }

  return isCompactCard(links) ? 'min-h-[5.5rem]' : 'min-h-[9rem] flex-1';
}

/** An editor's preview finds the edited link by its attribute; the faded ones around it are inactive. */
const previewAttrs = (link: NavLink) => {
  if (focusedLinkId === undefined) return {};
  return link.id === focusedLinkId ? { 'data-focused-link': true } : { 'aria-disabled': true };
};

const dimClass = (link: NavLink) =>
  focusedLinkId !== undefined && link.id !== focusedLinkId ? 'opacity-45' : undefined;

const handleCloseMenu = () => {
  emit('closeMenu');
};
</script>
