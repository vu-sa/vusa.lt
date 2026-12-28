<template>
  <!-- Desktop sidebar rail. The mobile floating-button + Sheet variant was removed
       entirely (see script docblock) — this is now desktop-only, matching its one
       remaining caller (ContentPage.vue's `.rc-aside`, already `hidden lg:block`).

       No card: the surface separates things with a hairline and whitespace, and a rail
       whose active row is marked by a brand rule *is* the design's signature device, so
       the ToC needs no panel of its own to sit in. -->
  <nav class="hidden lg:block" :aria-label="$t('Turinys')">
    <p class="u-eyebrow mb-4 flex items-center gap-2">
      <IFluentTextBulletListLtr24Regular class="size-3.5" />
      <span>{{ $t('Turinys') }}</span>
    </p>

    <ul class="border-l border-border">
      <li v-for="link in links" :key="link.href">
        <a
          :href="link.href"
          class="-ml-px block border-l-2 py-2 pl-4 text-sm transition-colors"
          :class="linkStateClass(link.href)"
          :aria-current="isActive(link.href) ? 'location' : undefined"
          @click="handleClick(link.href)"
        >
          <span class="line-clamp-2">{{ link.title }}</span>
        </a>

        <ul v-if="link.children?.length">
          <li v-for="child in link.children" :key="child.href">
            <a
              :href="child.href"
              class="-ml-px block border-l-2 py-1.5 pl-7 text-xs transition-colors"
              :class="linkStateClass(child.href)"
              :aria-current="isActive(child.href) ? 'location' : undefined"
              @click="handleClick(child.href)"
            >
              <span class="line-clamp-2">{{ child.title }}</span>
            </a>
          </li>
        </ul>
      </li>
    </ul>
  </nav>
</template>

<script setup lang="ts">
import { useEventListener, useThrottleFn } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
/**
 * Desktop only: a contents list adds little on a phone, where a page is read top to bottom.
 */
import { ref, computed, onMounted } from 'vue';
import IFluentTextBulletListLtr24Regular from '~icons/fluent/text-bullet-list-ltr-24-regular';

import { preferredScrollBehavior } from '@/Composables/useAccessibilityPreferences';

interface AnchorLink {
  title: string;
  href: string;
  children?: { title: string; href: string }[];
}

const props = withDefaults(
  defineProps<{
    links: AnchorLink[];
    offset?: number;
  }>(),
  {
    offset: 160,
  },
);

const activeId = ref<string>('');

const isActive = (href: string) => activeId.value === href.slice(1);

const linkStateClass = (href: string) =>
  isActive(href)
    ? 'border-brand font-bold text-foreground'
    : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground';

// Flatten all links for active tracking
const flatLinks = computed(() => {
  const flat: string[] = [];
  for (const link of props.links) {
    flat.push(link.href.slice(1));
    if (link.children) {
      for (const child of link.children) {
        flat.push(child.href.slice(1));
      }
    }
  }
  return flat;
});

const handleClick = (href: string) => {
  const id = href.slice(1);
  const element = document.getElementById(id);
  if (element) {
    const top = element.getBoundingClientRect().top + window.scrollY - props.offset;
    window.scrollTo({ top, behavior: preferredScrollBehavior() });
  }
};

const updateActiveId = () => {
  const headingIds = flatLinks.value;

  // Find the heading that's currently in view
  let currentActiveId = '';

  for (const id of headingIds) {
    const element = document.getElementById(id);
    if (element) {
      const rect = element.getBoundingClientRect();
      if (rect.top <= props.offset + 150) {
        currentActiveId = id;
      }
    }
  }

  activeId.value = currentActiveId;
};

useEventListener('scroll', useThrottleFn(updateActiveId, 100), { passive: true });

onMounted(() => {
  updateActiveId();
});
</script>
