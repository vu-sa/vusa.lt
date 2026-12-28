<template>
  <ConfirmDialog
    v-if="question"
    :open="true"
    :title="
      question.name
        ? $t('trash.restore_named', { name: question.name })
        : $t('trash.restore_selected', { count: String(question.count) })
    "
    :description="$t('trash.related_hint')"
    :confirm-label="`${$t('common.restore')} (${question.count + chosen.size})`"
    @confirm="confirm"
    @update:open="(open) => !open && close()"
  >
    <div
      class="-mx-2 max-h-[50dvh] space-y-4 overflow-y-auto px-2"
      tabindex="0"
      role="group"
      :aria-label="$t('trash.related_hint')"
      data-slot="restore-related"
    >
      <section v-for="group in groups" :key="group.collection">
        <h3 class="text-xs font-medium text-muted-foreground">
          {{ group.label }}
        </h3>
        <ul class="mt-1 divide-y divide-border">
          <RestoreRelatedRow
            v-for="item in group.items"
            :key="item.id"
            :item
            :ticked
            @toggle="toggle"
          />
        </ul>
      </section>
      <p v-if="question.omitted > 0" class="text-xs text-muted-foreground">
        {{ $t('trash.related_omitted', { count: String(question.omitted) }) }}
      </p>
    </div>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { trans as $t, transChoice } from 'laravel-vue-i18n';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

import {
  chosenRecords,
  initiallyTicked,
  RELATED_TRASH_ENTITIES,
  type RelatedTrashItem,
} from '@/Components/Collection/relatedTrash';
import RestoreRelatedRow from '@/Components/Collection/RestoreRelatedRow.vue';
import { useRestoreWithRelated } from '@/Components/Collection/useRestoreWithRelated';
import { ConfirmDialog } from '@/Components/Patterns';
import { capitalize } from '@/Utils/String';

/** Asks what else leaves the trash together with a restored record. One per page that restores. */
const { question } = useRestoreWithRelated();

const ticked = ref(new Set<string>());
watch(question, (asked) => (ticked.value = initiallyTicked(asked?.items ?? [])), {
  immediate: true,
});

const chosen = computed(() => chosenRecords(question.value?.items ?? [], ticked.value));

const groups = computed(() => {
  const items = question.value?.items ?? [];

  return [...new Set(items.map((item) => item.collection))].map((collection) => {
    const members = items.filter((item) => item.collection === collection);
    return {
      collection,
      items: members,
      label: capitalize(
        transChoice(`entities.${RELATED_TRASH_ENTITIES[collection]}.model`, members.length),
      ),
    };
  });
});

function toggle(key: string): void {
  const next = new Set(ticked.value);
  if (!next.delete(key)) next.add(key);
  ticked.value = next;
}

function close(): void {
  question.value = null;
}

function confirm(): void {
  const related = [...chosen.value.values()].map(({ collection, id }: RelatedTrashItem) => ({
    collection,
    id,
  }));
  question.value?.restore(related);
}

// The question is shared, so it must not outlive the page that asked it.
onBeforeUnmount(close);
</script>
