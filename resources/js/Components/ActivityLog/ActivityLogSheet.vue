<template>
  <Sheet v-model:open="open">
    <SheetTrigger v-if="!hideTrigger" as-child>
      <Button
        size="icon"
        variant="outline"
        :title="$t('activity.title')"
        :aria-label="$t('activity.title')"
      >
        <History class="size-4" />
      </Button>
    </SheetTrigger>
    <SheetContent
      data-slot="activity-log-sheet"
      :side
      :class="['flex flex-col gap-0 p-0', sizeClasses]"
    >
      <SheetHeader class="border-b border-border px-6 py-4">
        <SheetTitle class="text-xl font-semibold tracking-tight text-foreground">
          {{ $t('activity.title') }}
        </SheetTitle>
      </SheetHeader>

      <div
        v-if="activityLog.hasRelated.value"
        class="flex flex-wrap items-center gap-2 border-b border-border px-6 py-3"
      >
        <Button
          size="sm"
          voice="sentence"
          :variant="scope === 'tree' ? 'secondary' : 'ghost'"
          @click="setScope('tree')"
        >
          {{ $t('activity.filter.scope_tree') }}
        </Button>
        <Button
          size="sm"
          voice="sentence"
          :variant="scope === 'self' ? 'secondary' : 'ghost'"
          @click="setScope('self')"
        >
          {{ $t('activity.filter.scope_self') }}
        </Button>

        <!-- Only once the feed has mixed subject types (useActivityLog's knownSubjectTypes). -->
        <NativeSelect
          v-if="availableSubjectTypeOptions.length > 1"
          size="sm"
          class="ml-auto w-auto min-w-32"
          :aria-label="$t('activity.filter.subject_type')"
          :model-value="subjectTypeFilter"
          :options="[
            { value: 'all', label: $t('activity.filter.all_types') },
            ...availableSubjectTypeOptions,
          ]"
          @update:model-value="(value) => setSubjectType(String(value))"
        />
      </div>

      <ScrollArea class="min-h-0 flex-1 px-6">
        <div class="py-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
          <ActivityLogFeed
            :entries="activityLog.entries.value"
            :loading="activityLog.loading.value"
            :loading-more="activityLog.loadingMore.value"
            :has-more="activityLog.hasMore.value"
            @load-more="activityLog.loadMore"
          />
        </div>
      </ScrollArea>
    </SheetContent>
  </Sheet>
</template>

<script setup lang="ts">
import { History } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import { NativeSelect } from '@/Components/ui/native-select';
import { ScrollArea } from '@/Components/ui/scroll-area';
import { Sheet, SheetContent, SheetHeader, SheetTitle, SheetTrigger } from '@/Components/ui/sheet';
import { useActivityLog } from '@/Composables/useActivityLog';
import { useSheetSide } from '@/Composables/useSheetSide';

import ActivityLogFeed from './ActivityLogFeed.vue';

const props = defineProps<{
  subjectType: string;
  subjectId: string;
  /** Opened from elsewhere (a record's ⋯ menu) through `v-model:open`. */
  hideTrigger?: boolean;
}>();

const open = defineModel<boolean>('open', { default: false });

const { side, sizeClasses } = useSheetSide();
const activityLog = useActivityLog(props.subjectType, props.subjectId);

const scope = computed(() => activityLog.filters.value.scope ?? 'tree');
const subjectTypeFilter = computed(() => activityLog.filters.value.subject_type ?? 'all');

const availableSubjectTypeOptions = computed(() =>
  activityLog.availableSubjectTypes.value
    .map((type) => ({ value: type, label: subjectTypeLabel(type) }))
    .sort((a, b) => a.label.localeCompare(b.label)),
);

/** Types are aliases from App\Support\Auditables, some snake_case, while entities.php keys are camelCase. */
function subjectTypeLabel(type: string): string {
  const key = `entities.${type.replace(/_([a-z])/g, (_, letter: string) => letter.toUpperCase())}.model`;
  const translated = $tChoice(key, 1);
  const label = translated === key ? type.replace(/([a-z0-9])([A-Z])/g, '$1 $2') : translated;

  return label.charAt(0).toUpperCase() + label.slice(1);
}

function setScope(next: 'tree' | 'self'): void {
  activityLog.setFilters({ ...activityLog.filters.value, scope: next });
}

function setSubjectType(value: string): void {
  activityLog.setFilters({
    ...activityLog.filters.value,
    subject_type: value === 'all' ? undefined : value,
  });
}

watch(open, (isOpen) => {
  if (!isOpen) return;

  if (!activityLog.hasLoadedOnce.value) {
    void activityLog.load();
  }
});
</script>
