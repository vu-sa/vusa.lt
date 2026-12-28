<template>
  <div
    id="duty-former-names"
    class="@container/names -mt-2 space-y-1"
    data-testid="duty-former-names"
  >
    <FieldHistoryDisclosure
      v-model:open="open"
      :label="$t('Ankstesni pavadinimai')"
      :count="rows.length"
    >
      <li class="px-3 py-2 text-xs text-muted-foreground">
        {{ $t('Seni laikotarpiai rodomi su tuo metu galiojusiu pavadinimu.') }}
      </li>
      <li v-for="(former, index) in rows" :key="index" data-testid="former-name-row">
        <div v-if="isRowOpen(index)" class="space-y-3 p-3" data-testid="former-name-editor">
          <div class="grid gap-2 @xl/names:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_10rem]">
            <div class="space-y-1">
              <Label
                :for="`former-name-lt-${index}`"
                class="flex items-center gap-2 text-xs text-muted-foreground"
              >
                LT
                <Badge v-if="former.auto" variant="outline">{{ $t('Naujas') }}</Badge>
              </Label>
              <Input
                :id="`former-name-lt-${index}`"
                v-model="former.name.lt"
                :disabled="former.auto"
              />
              <p
                v-if="rowFieldError(index, 'name.lt')"
                class="text-xs text-destructive"
                role="alert"
              >
                {{ rowFieldError(index, 'name.lt') }}
              </p>
            </div>
            <div class="space-y-1">
              <Label :for="`former-name-en-${index}`" class="text-xs text-muted-foreground"
                >EN</Label
              >
              <Input
                :id="`former-name-en-${index}`"
                v-model="former.name.en"
                :disabled="former.auto"
              />
              <p
                v-if="rowFieldError(index, 'name.en')"
                class="text-xs text-destructive"
                role="alert"
              >
                {{ rowFieldError(index, 'name.en') }}
              </p>
            </div>
            <div class="space-y-1">
              <Label class="text-xs text-muted-foreground">{{ $t('Naudotas iki') }}</Label>
              <DatePicker
                :model-value="former.used_until"
                :disabled="former.auto"
                @update:model-value="
                  (value?: Date) => (former.used_until = value ? formatDate(value) : '')
                "
              />
              <p
                v-if="rowFieldError(index, 'used_until')"
                class="text-xs text-destructive"
                role="alert"
              >
                {{ rowFieldError(index, 'used_until') }}
              </p>
            </div>
          </div>
          <div class="flex flex-wrap items-center justify-end gap-2">
            <Button
              v-if="!rowHasError(index)"
              type="button"
              variant="ghost"
              size="sm"
              voice="sentence"
              class="u-touch"
              data-testid="former-name-done"
              @click="editingIndex = null"
            >
              {{ $t('common.close') }}
            </Button>
            <Button
              type="button"
              variant="ghost"
              size="sm"
              voice="sentence"
              class="text-destructive u-touch"
              data-testid="former-name-remove"
              @click="removeRow(index)"
            >
              <Trash2 class="size-3.5" aria-hidden="true" />
              {{ $t('common.remove') }}
            </Button>
          </div>
        </div>

        <CollectionRow
          v-else
          :actions="rowActions(former)"
          class="px-3 py-2"
          data-testid="former-name-summary"
          @select="(key) => onRowAction(key, index)"
        >
          <div class="flex flex-wrap items-center gap-2 text-sm text-foreground">
            <span class="min-w-0 truncate">{{ summaryText(former) }}</span>
            <Badge v-if="former.auto" variant="outline">
              {{ $t('Naujas') }}
            </Badge>
          </div>
        </CollectionRow>
      </li>
      <li class="p-2">
        <Button
          type="button"
          variant="ghost"
          size="sm"
          voice="sentence"
          class="u-touch"
          data-testid="former-name-add"
          @click="addRow"
        >
          <Plus class="size-3.5" aria-hidden="true" />
          {{ $t('Pridėti ankstesnį pavadinimą') }}
        </Button>
      </li>
    </FieldHistoryDisclosure>
    <p v-if="topLevelError" class="text-xs text-destructive" role="alert">
      {{ topLevelError }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, watch } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import { FieldHistoryDisclosure } from '@/Components/Patterns';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { DatePicker } from '@/Components/ui/date-picker';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { formatDate } from '@/Utils/dateTime';

import type { FormerNameRow } from './dutyFormRows';

/** The names a duty went by before, so older terms show the name in force then. Compact rows open one at a time. */
const props = withDefaults(
  defineProps<{
    rows: FormerNameRow[];
    errors?: Record<string, string>;
    error?: string;
  }>(),
  {
    errors: () => ({}),
    error: undefined,
  },
);

const open = defineModel<boolean>('open', { default: false });

const emit = defineEmits<{
  add: [];
  remove: [index: number];
}>();

const editingIndex = ref<number | null>(null);

const rowFieldError = (index: number, field: string): string | undefined =>
  props.errors[`former_names.${index}.${field}`];

const rowHasError = (index: number): boolean =>
  Object.keys(props.errors).some(
    (key) => key === `former_names.${index}` || key.startsWith(`former_names.${index}.`),
  );

const isRowOpen = (index: number): boolean => editingIndex.value === index || rowHasError(index);

const topLevelError = computed(
  () =>
    props.errors.former_names ??
    (props.rows.some((_, index) => rowHasError(index)) ? undefined : props.error),
);

// Open a freshly added empty row automatically, and reveal any row carrying validation errors.
watch(
  () => props.rows.map((row) => `${row.name.lt}|${row.name.en}|${row.auto ? '1' : '0'}`).length,
  (nextLength, prevLength) => {
    if (prevLength !== undefined && nextLength > prevLength) {
      const added = props.rows[nextLength - 1];
      if (added && !added.auto && !added.name.lt && !added.name.en) {
        editingIndex.value = nextLength - 1;
      }
    } else if (editingIndex.value !== null && editingIndex.value >= nextLength) {
      editingIndex.value = null;
    }
  },
);

watch(
  () =>
    Object.keys(props.errors)
      .filter((key) => key.startsWith('former_names.'))
      .join(','),
  () => {
    const firstErrored = props.rows.findIndex((_, index) => rowHasError(index));
    if (firstErrored !== -1) {
      open.value = true;
      editingIndex.value = firstErrored;
    }
  },
  { immediate: true },
);

// Opening the section with a single blank row (e.g. from the fill-in button) edits it immediately.
if (
  props.rows.length === 1 &&
  !props.rows[0]?.auto &&
  !props.rows[0]?.name.lt &&
  !props.rows[0]?.name.en
) {
  editingIndex.value = 0;
}

const summaryText = (former: FormerNameRow): string =>
  [
    former.name.lt.trim() || null,
    former.name.en.trim() || null,
    former.used_until ? $t('forms.helpers.former_name_until', { date: former.used_until }) : null,
  ]
    .filter(Boolean)
    .join(' · ');

const rowActions = (former: FormerNameRow): CollectionRowAction[] => [
  ...(!former.auto
    ? [
        {
          key: 'edit',
          label: $t('common.edit'),
          icon: Pencil,
          role: 'edit' as const,
          menuOnly: true,
        },
      ]
    : []),
  { key: 'remove', label: $t('common.remove'), icon: Trash2, destructive: true, menuOnly: true },
];

const onRowAction = async (key: string, index: number) => {
  if (key === 'remove') {
    removeRow(index);
    return;
  }

  if (key === 'edit') {
    editingIndex.value = index;
    await nextTick();
    document.getElementById(`former-name-lt-${index}`)?.focus();
  }
};

const addRow = async () => {
  emit('add');
  await nextTick();
  editingIndex.value = props.rows.length - 1;
  await nextTick();
  document.getElementById(`former-name-lt-${props.rows.length - 1}`)?.focus();
};

const removeRow = (index: number) => {
  if (editingIndex.value === index) {
    editingIndex.value = null;
  } else if (editingIndex.value !== null && editingIndex.value > index) {
    editingIndex.value -= 1;
  }
  emit('remove', index);
};
</script>
