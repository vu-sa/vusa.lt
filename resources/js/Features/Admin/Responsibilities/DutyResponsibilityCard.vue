<template>
  <Collapsible v-model:open="open" :class="PANEL_CLASS" data-testid="responsibility-row">
    <div
      :class="[
        'relative flex items-start gap-3',
        ROW_PADDING_CLASS,
        item.description && 'transition-colors hover:bg-foreground/[0.05]',
        item.exempt && ROW_MUTED_CLASS,
      ]"
    >
      <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
          <Link
            :href="route('responsibilities.show', item.role_id)"
            class="relative z-10 font-semibold text-foreground hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          >
            {{ item.title }}
          </Link>
          <Badge v-if="item.exempt" variant="outline">{{
            $t('responsibilities.duty.not_applied')
          }}</Badge>
          <PurposeChip v-else-if="item.purpose_label" :label="item.purpose_label" />
        </div>
        <p v-if="facts.length" class="mt-0.5 text-xs text-muted-foreground">
          <template v-for="(fact, index) in facts" :key="fact.key">
            <span v-if="index > 0" aria-hidden="true"> · </span>
            <span :data-testid="`responsibility-${fact.key}`">{{ fact.text }}</span>
          </template>
        </p>
        <p
          v-if="item.missing_permissions.length"
          class="mt-1 flex items-start gap-1.5 text-xs text-status-attention"
          data-testid="responsibility-gap"
        >
          <TriangleAlert class="mt-px size-3.5 shrink-0" aria-hidden="true" />
          {{
            $t('responsibilities.grants.missing', {
              permissions: item.missing_permissions.map(permissionLabel).join(', '),
            })
          }}
        </p>
      </div>
      <div class="relative z-10 shrink-0 empty:hidden">
        <slot name="actions" />
      </div>
      <!-- ::after stretches the toggle over the head; the link and the action stay above it. -->
      <CollapsibleTrigger v-if="item.description" as-child>
        <button
          type="button"
          :aria-label="$t('responsibilities.duty.toggle', { name: item.title })"
          class="-my-1.5 -mr-1.5 inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-sm text-muted-foreground transition-colors after:absolute after:inset-0 after:content-[''] hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          data-testid="responsibility-toggle"
        >
          <ChevronDown
            :class="['size-4 transition-transform duration-200', open && 'rotate-180']"
            aria-hidden="true"
          />
        </button>
      </CollapsibleTrigger>
    </div>
    <CollapsibleContent v-if="item.description">
      <p
        class="px-3 pt-1 pb-4 text-sm whitespace-pre-line text-muted-foreground sm:px-4"
        data-testid="responsibility-description"
      >
        {{ item.description }}
      </p>
    </CollapsibleContent>
  </Collapsible>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown, TriangleAlert } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { ROW_MUTED_CLASS, ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { Badge } from '@/Components/ui/badge';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { permissionLabel } from '@/Features/Admin/PermissionMatrix/permissionLabels';

import PurposeChip from './PurposeChip.vue';
import type { DutyResponsibilityItem } from './types';

const props = defineProps<{ item: DutyResponsibilityItem; defaultOpen?: boolean }>();

defineSlots<{ actions?: () => unknown }>();

const open = ref(Boolean(props.defaultOpen));

const facts = computed(() => {
  const { source, source_name, scope_type, scope_name } = props.item;

  return [
    ...(source === 'duty'
      ? []
      : [
          {
            key: 'source',
            text: $t(`responsibilities.duty.via_${source}`, { name: source_name ?? '' }),
          },
        ]),
    ...(scope_type
      ? [
          {
            key: 'scope',
            text: [$t(`responsibilities.scopes.${scope_type}`), scope_name]
              .filter(Boolean)
              .join(' · '),
          },
        ]
      : []),
  ];
});
</script>
