<template>
  <WikiLinkPreview :pages data-slot="wiki-prose">
    <!-- v-html: sanitized on write (KnowledgeItem, LearningStep::sanitizedHtmlTranslations; summary via inlineHtmlTranslations) -->
    <div
      ref="root"
      :class="[
        'rc-prose wiki-prose [&_:is(h2,h3)]:scroll-mt-[calc(var(--shell-chrome-height,0px)+1rem)]',
        proseClass,
      ]"
      v-html="html"
    />
  </WikiLinkPreview>
</template>

<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue';

import type { WikiPageSummary } from '@/Types/learning';

import { assignHeadingIds } from './articleHeadings';
import WikiLinkPreview from './WikiLinkPreview.vue';

const props = withDefaults(
  defineProps<{
    html: string;
    /** Articles the body links to; a link to anything missing (deleted, hidden) reads as plain text. */
    pages?: Record<string, WikiPageSummary>;
    proseClass?: string;
  }>(),
  { pages: () => ({}), proseClass: '' },
);

const root = ref<HTMLElement | null>(null);

function decorate(): void {
  if (root.value) assignHeadingIds(root.value);
  root.value?.querySelectorAll<HTMLAnchorElement>('a[data-knowledge-id]').forEach((link) => {
    const page = props.pages[link.dataset.knowledgeId ?? ''];
    if (!page) {
      link.replaceWith(document.createTextNode(link.textContent ?? ''));
      return;
    }
    link.href = page.url;
    link.removeAttribute('target');
    link.removeAttribute('rel');
    link.setAttribute('aria-haspopup', 'dialog');
    link.className = 'wiki-link';
  });
}

onMounted(decorate);
watch(
  () => [props.html, props.pages],
  () => nextTick(decorate),
);
</script>
