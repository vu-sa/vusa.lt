<template>
  <FormPanel :title="$t('Peržiūra')" :icon="Eye" flush data-testid="navigation-item-preview">
    <template #action>
      <Badge v-if="!item.is_active" variant="secondary" size="tiny">
        {{ $t('navigation.form.preview_hidden') }}
      </Badge>
    </template>

    <div v-if="!footer" class="border-b border-border px-4 py-3">
      <SegmentedToggle v-model="device" voice="sentence" :options="deviceOptions" :label="$t('Peržiūra')" />
    </div>

    <!-- Inert: a preview's links must neither open nor take the focus. -->
    <div inert data-surface="public" class="max-h-[60vh] overflow-y-auto rounded-b-lg bg-popover text-popover-foreground">
      <div v-if="footer" class="p-6">
        <template v-for="link in column" :key="link.id">
          <p v-if="link.isRoot" :class="['u-eyebrow mb-4 border-b border-border pb-2', dim(link.id)]">
            {{ link.name || '…' }}
          </p>
          <p v-else :class="['mb-2.5 text-sm text-muted-foreground', dim(link.id)]">
            {{ link.name || '…' }}
          </p>
        </template>
      </div>
      <div v-else-if="device === 'phone'" class="mx-auto max-w-sm">
        <div v-for="link in column" :key="link.id" :class="dim(link.id)">
          <MobileNavLinkRow :link />
        </div>
      </div>
      <MainNavigationMenuContent v-else :item="menu" :focused-link-id="itemId" is-used-without-root are-links-disabled />
    </div>
  </FormPanel>
</template>

<script setup lang="ts">
import { Eye, Monitor, Smartphone } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormPanel from '@/Components/Patterns/FormPanel.vue';
import MainNavigationMenuContent from '@/Components/Public/Nav/MainNavigationMenuContent.vue';
import MobileNavLinkRow from '@/Components/Public/Nav/Mobile/MobileNavLinkRow.vue';
import type { NavItem } from '@/Components/Public/Nav/types';
import { Badge } from '@/Components/ui/badge';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';

import { toPreviewLink } from './toPreviewItem';
import type { AdminNavigationLink, NavigationDraft } from './types';

/** The edited item, saved or not, among the links that share its menu column. */
const props = defineProps<{
  item: NavigationDraft;
  menuItems: AdminNavigationLink[];
  footer?: boolean;
}>();

const device = ref<'desktop' | 'phone'>('desktop');

const deviceOptions = computed(() => [
  { value: 'desktop' as const, label: $t('Kompiuteris'), icon: Monitor },
  { value: 'phone' as const, label: $t('Telefonas'), icon: Smartphone },
]);

/** A new item has no id yet, and it is added at the end of its column. */
const NEW_ITEM_ID = 0;
const itemId = computed(() => props.item.id ?? NEW_ITEM_ID);

const columnOf = (link: Pick<AdminNavigationLink, 'extra_attributes'>) => Number(link.extra_attributes?.column ?? 1);

const column = computed(() => {
  const current = { ...props.item, id: itemId.value, order: props.item.order ?? Number.MAX_SAFE_INTEGER } as AdminNavigationLink;
  const others = props.menuItems.filter(link => link.id !== current.id && link.is_active);
  const rootId = props.footer && !current.parent_id ? current.id : current.parent_id;

  const links = [...others.filter(link => link.parent_id === rootId), ...(current.id === rootId ? [] : [current])]
    .filter(link => props.footer || columnOf(link) === columnOf(current))
    .sort((a, b) => a.order - b.order);
  const root = props.footer ? [current, ...others].find(link => link.id === rootId) : undefined;

  return [...(root ? [root] : []), ...links].map(link => ({ ...toPreviewLink(link), id: link.id, isRoot: link === root }));
});

const menu = computed<NavItem>(() => ({
  id: String(props.item.parent_id),
  name: '',
  cols: 1,
  links: [column.value.map(link => ({ ...link, name: link.name || '…' }))],
}));

const dim = (id: number) => (id === itemId.value ? undefined : 'opacity-45');
</script>
