<template>
  <FormPanel :title="$t('Peržiūra')" :icon="Eye" flush data-testid="navigation-item-preview">
    <template #action>
      <Badge v-if="!item.is_active" variant="secondary">
        {{ $t('navigation.form.preview_hidden') }}
      </Badge>
    </template>

    <div
      v-if="!footer || canMove"
      class="flex flex-wrap items-center justify-between gap-2 border-b border-border px-4 py-3"
    >
      <SegmentedToggle
        v-if="!footer"
        v-model="device"
        voice="sentence"
        :options="deviceOptions"
        :label="$t('Peržiūra')"
      />
      <div v-if="canMove" class="ml-auto flex items-center gap-1">
        <span
          class="mr-1 text-xs text-muted-foreground tabular-nums"
          aria-live="polite"
          data-testid="navigation-position"
          >{{ position + 1 }} / {{ links.length }}</span
        >
        <Button
          type="button"
          variant="ghost"
          size="icon-sm"
          :disabled="position === 0"
          :aria-label="$t('Kelti aukštyn')"
          @click="moveTo(position - 1)"
        >
          <ArrowUp class="size-4" aria-hidden="true" />
        </Button>
        <Button
          type="button"
          variant="ghost"
          size="icon-sm"
          :disabled="position === links.length - 1"
          :aria-label="$t('Nuleisti žemyn')"
          @click="moveTo(position + 1)"
        >
          <ArrowDown class="size-4" aria-hidden="true" />
        </Button>
      </div>
    </div>

    <!-- Hidden from assistive technology: the form and the arrows above say the same. -->
    <div
      ref="surface"
      aria-hidden="true"
      data-surface="public"
      :class="[
        'max-h-[60vh] overflow-y-auto rounded-b-lg bg-popover text-popover-foreground',
        canMove && 'select-none [&_[data-focused-link]]:cursor-grab',
      ]"
    >
      <div v-if="footer" class="p-6">
        <p
          v-if="root"
          :aria-disabled="root.id !== itemId || undefined"
          :class="['u-eyebrow mb-4 border-b border-border pb-2', dim(root.id)]"
        >
          {{ root.name || '…' }}
        </p>
        <div data-preview-list>
          <p
            v-for="link in links"
            :key="link.id"
            :data-focused-link="link.id === itemId || undefined"
            :aria-disabled="link.id !== itemId || undefined"
            :class="['mb-2.5 text-sm text-muted-foreground', dim(link.id)]"
          >
            {{ link.name || '…' }}
          </p>
        </div>
      </div>
      <div v-else-if="device === 'phone'" data-preview-list class="mx-auto max-w-sm">
        <div
          v-for="link in links"
          :key="link.id"
          :data-focused-link="link.id === itemId || undefined"
          :class="dim(link.id)"
        >
          <!-- Inert: the row is a real link, which must neither open nor take the focus. -->
          <div inert>
            <MobileNavLinkRow :link />
          </div>
        </div>
      </div>
      <MainNavigationMenuContent
        v-else
        :item="menu"
        :focused-link-id="itemId"
        is-used-without-root
        are-links-disabled
      />
    </div>
  </FormPanel>
</template>

<script setup lang="ts">
import { ArrowDown, ArrowUp, Eye, Monitor, Smartphone } from '@lucide/vue';
import { insertNodeAt, removeNode } from '@vueuse/integrations/useSortable';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue';

import FormPanel from '@/Components/Patterns/FormPanel.vue';
import MainNavigationMenuContent from '@/Components/Public/Nav/MainNavigationMenuContent.vue';
import MobileNavLinkRow from '@/Components/Public/Nav/Mobile/MobileNavLinkRow.vue';
import type { NavItem } from '@/Components/Public/Nav/types';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { useMotionAwareSortable } from '@/Composables/useMotionAwareSortable';

import { toPreviewLink } from './toPreviewItem';
import type { AdminNavigationLink, NavigationDraft } from './types';

/** The edited item, saved or not, among the links that share its menu column. */
const props = defineProps<{
  item: NavigationDraft;
  menuItems: AdminNavigationLink[];
  footer?: boolean;
}>();

const emit = defineEmits<{
  /** The item to follow: 0 is first, null is back where it was saved. */
  move: [afterId: number | null];
}>();

const device = ref<'desktop' | 'phone'>('desktop');

const deviceOptions = computed(() => [
  { value: 'desktop' as const, label: $t('Kompiuteris'), icon: Monitor },
  { value: 'phone' as const, label: $t('Telefonas'), icon: Smartphone },
]);

/** A new item has no id yet, and it is added at the end of its column. */
const NEW_ITEM_ID = 0;
const itemId = computed(() => props.item.id ?? NEW_ITEM_ID);

const columnOf = (link: Pick<AdminNavigationLink, 'extra_attributes'>) =>
  Number(link.extra_attributes?.column ?? 1);

const current = computed(() => ({ ...props.item, id: itemId.value }) as AdminNavigationLink);
const others = computed(() =>
  props.menuItems.filter((link) => link.id !== itemId.value && link.is_active),
);
const rootId = computed(() =>
  props.footer && !props.item.parent_id ? itemId.value : props.item.parent_id,
);
const isRoot = computed(() => rootId.value === itemId.value);

const siblings = computed(() =>
  others.value
    .filter(
      (link) =>
        link.parent_id === rootId.value &&
        (props.footer || columnOf(link) === columnOf(current.value)),
    )
    .sort((a, b) => a.order - b.order),
);

/** Read from the menu, which is refreshed by each save; the form keeps the order it was opened with. */
const savedPosition = computed(() => {
  const order =
    props.menuItems.find((link) => link.id === itemId.value)?.order ??
    props.item.order ??
    Number.MAX_SAFE_INTEGER;
  const next = siblings.value.findIndex((link) => link.order > order);
  return next === -1 ? siblings.value.length : next;
});

const position = computed(() => {
  const afterId = props.item.after_id;
  if (afterId === 0) return 0;
  const previous = afterId ? siblings.value.findIndex((link) => link.id === afterId) : -1;
  return previous === -1 ? savedPosition.value : previous + 1;
});

const toRow = (link: AdminNavigationLink) => ({ ...toPreviewLink(link), id: link.id });

const root = computed(() => {
  const found = isRoot.value
    ? current.value
    : others.value.find((link) => link.id === rootId.value);
  return props.footer && found ? toRow(found) : undefined;
});

const links = computed(() =>
  (isRoot.value
    ? siblings.value
    : [
        ...siblings.value.slice(0, position.value),
        current.value,
        ...siblings.value.slice(position.value),
      ]
  ).map(toRow),
);

const canMove = computed(() => !isRoot.value && links.value.length > 1);

function moveTo(index: number): void {
  emit('move', index === savedPosition.value ? null : (siblings.value[index - 1]?.id ?? 0));
}

const menu = computed<NavItem>(() => ({
  id: String(props.item.parent_id),
  name: '',
  cols: 1,
  links: [links.value.map((link) => ({ ...link, name: link.name || '…' }))],
}));

const dim = (id: number) => (id === itemId.value ? undefined : 'opacity-45');

const surface = useTemplateRef<HTMLElement>('surface');
const listEl = shallowRef<HTMLElement | null>(null);

function findList(): void {
  listEl.value = surface.value?.querySelector<HTMLElement>('[data-preview-list], li') ?? null;
}
onMounted(findList);
watch([device, () => props.footer], findList, { flush: 'post' });

const sortableOptions = {
  watchElement: true,
  animation: 150,
  // Every row makes room, but only the edited one can be picked up.
  handle: '[data-focused-link]',
  // A short press on touch, so swiping over the preview still scrolls it.
  delay: 150,
  delayOnTouchOnly: true,
  onUpdate: () => {},
  onEnd: ({
    item,
    from,
    oldIndex,
    newIndex,
  }: {
    item: HTMLElement;
    from: HTMLElement;
    oldIndex?: number;
    newIndex?: number;
  }) => {
    if (oldIndex == null || newIndex == null || oldIndex === newIndex) return;
    // Put the node back, so Vue alone decides the order.
    removeNode(item);
    insertNodeAt(from, item, oldIndex);
    moveTo(newIndex);
  },
};
useMotionAwareSortable(listEl, links, sortableOptions);
</script>
