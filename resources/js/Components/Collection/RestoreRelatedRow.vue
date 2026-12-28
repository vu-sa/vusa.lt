<template>
  <li>
    <label
      :for="inputId"
      :class="[
        'flex items-start gap-3 py-2 text-sm pointer-coarse:min-h-11',
        disabled ? 'text-muted-foreground' : 'cursor-pointer',
      ]"
    >
      <Checkbox
        :id="inputId"
        class="mt-0.5"
        :model-value="checked"
        :disabled="disabled || item.required"
        @update:model-value="emit('toggle', relatedKey(item))"
      />
      <span class="min-w-0 flex-1">
        <span class="block break-words">{{ item.name || $t('Be pavadinimo') }}</span>
        <span class="block text-xs text-muted-foreground tabular-nums">{{ facts }}</span>
        <span v-if="item.gives_access" class="block text-xs text-status-attention">
          {{
            $t(
              item.collection === 'users'
                ? 'trash.returns_access'
                : 'trash.returns_responsibilities',
            )
          }}
        </span>
        <span v-if="item.required" class="block text-xs text-muted-foreground">{{
          $t('trash.related_required')
        }}</span>
      </span>
    </label>
    <ul v-if="item.children.length" class="mb-1 ml-2 border-l border-border pl-4">
      <RestoreRelatedRow
        v-for="child in item.children"
        :key="relatedKey(child)"
        :item="child"
        :ticked
        nested
        :disabled="disabled || !checked"
        @toggle="(key) => emit('toggle', key)"
      />
    </ul>
  </li>
</template>

<script setup lang="ts">
import { trans as $t, transChoice } from 'laravel-vue-i18n';
import { computed, useId } from 'vue';

import {
  RELATED_TRASH_ENTITIES,
  relatedKey,
  type RelatedTrashItem,
} from '@/Components/Collection/relatedTrash';
import { Checkbox } from '@/Components/ui/checkbox';
import { formatDate } from '@/Utils/dateTime';
import { capitalize } from '@/Utils/String';

const props = defineProps<{
  item: RelatedTrashItem;
  ticked: ReadonlySet<string>;
  /** Listed under another record, so it names its own kind; the group's heading does it otherwise. */
  nested?: boolean;
  /** The record it is listed under stays in the trash. */
  disabled?: boolean;
}>();

const emit = defineEmits<{ toggle: [key: string] }>();

const inputId = useId();
const checked = computed(
  () => !props.disabled && (props.item.required || props.ticked.has(relatedKey(props.item))),
);

const facts = computed(() =>
  [
    props.nested
      ? capitalize(
          transChoice(`entities.${RELATED_TRASH_ENTITIES[props.item.collection]}.model`, 1),
        )
      : null,
    props.item.context,
    props.item.start_date
      ? `${formatDate(props.item.start_date)} – ${props.item.end_date ? formatDate(props.item.end_date) : $t('trash.term_open')}`
      : null,
    props.item.deleted_at
      ? $t('trash.deleted_on', { date: formatDate(props.item.deleted_at) })
      : null,
  ]
    .filter(Boolean)
    .join(' · '),
);
</script>
