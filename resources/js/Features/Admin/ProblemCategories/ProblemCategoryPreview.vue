<template>
  <PreviewPane :eyebrow="$t('Kategorija')" :title>
    <template #mark>
      <CategoryIcon class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
    </template>

    <template v-if="$slots.actions" #actions>
      <slot name="actions" />
    </template>

    <p v-if="description" class="text-sm text-muted-foreground" data-testid="category-preview-description">
      {{ description }}
    </p>

    <PreviewSection
      :title="$t('Problemos')"
      :count="totalCount"
      :loading="isLoading"
      :empty="!error && problems.length === 0"
      :empty-message="$t(category.problems_count > 0 ? 'problems.categories.preview_trashed' : 'problems.categories.preview_empty')"
    >
      <div
        v-if="error"
        role="alert"
        class="flex flex-wrap items-center justify-between gap-3 rounded-sm border border-status-danger-border bg-status-danger-surface px-3 py-2.5 text-sm text-status-danger"
        data-testid="category-preview-error"
      >
        <span>{{ error }}</span>
        <Button type="button" variant="outline" voice="sentence" size="sm" @click="loadProblems">
          {{ $t('Bandyti dar kartą') }}
        </Button>
      </div>

      <template v-else>
        <ProblemSummaryList :problems frame="box" />

        <div v-if="hasMore" class="mt-3" data-testid="category-preview-show-all">
          <Link
            :href="route('problems.index', { category: category.id })"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-brand underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring pointer-coarse:min-h-11"
          >
            {{ $t('problems.categories.preview_show_all', { count: String(totalCount) }) }}
            <ArrowRight class="size-4 shrink-0" aria-hidden="true" />
          </Link>
        </div>
      </template>
    </PreviewSection>
  </PreviewPane>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ArrowRight } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

import { CategoryIcon } from '@/Components/icons';
import { PreviewPane, PreviewSection } from '@/Components/Patterns';
import ProblemSummaryList from '@/Components/Problems/ProblemSummaryList.vue';
import type { ProblemSummary } from '@/Components/Problems/ProblemSummaryList.vue';
import { Button } from '@/Components/ui/button';
import { apiRequest } from '@/Composables/useApi';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';

export interface ProblemCategoryPreviewItem {
  id: number;
  name: { lt: string; en: string };
  description: { lt: string; en: string } | null;
  /** Trashed ones included. */
  problems_count: number;
  visible_problems_count: number;
}

interface CategoryProblemsPayload {
  items: ProblemSummary[];
  total: number;
}

const props = defineProps<{
  category: ProblemCategoryPreviewItem;
}>();

const title = computed(() => getTranslatedValue(props.category.name, undefined, '—'));
const description = computed(() => getTranslatedValue(props.category.description));

const problems = ref<ProblemSummary[]>([]);
const loadedTotal = ref<number | null>(null);
const isLoading = ref(false);
const error = ref<string | null>(null);

const totalCount = computed(() => loadedTotal.value ?? props.category.visible_problems_count);
const hasMore = computed(() => totalCount.value > problems.value.length);

// Monotonic counter + abort guard so a slow response for a prior category can never overwrite the active one.
let latestRequest = 0;
let controller: AbortController | null = null;

async function loadProblems(): Promise<void> {
  controller?.abort();
  controller = new AbortController();
  const current = ++latestRequest;

  isLoading.value = true;
  error.value = null;
  problems.value = [];
  loadedTotal.value = null;

  try {
    const result = await apiRequest<CategoryProblemsPayload>(
      route('api.v1.admin.problemCategories.problems', { problemCategory: props.category.id }),
      { signal: controller.signal },
    );

    if (current !== latestRequest) {
      return;
    }

    if (!result.ok || !result.data) {
      error.value = $t('problems.categories.preview_error');
      return;
    }

    problems.value = result.data.items;
    loadedTotal.value = result.data.total;
  }
  catch (cause) {
    if (cause instanceof DOMException && cause.name === 'AbortError') {
      return;
    }
    if (current !== latestRequest) {
      return;
    }

    error.value = $t('problems.categories.preview_error');
  }
  finally {
    if (current === latestRequest) {
      isLoading.value = false;
    }
  }
}

watch(() => props.category.id, () => {
  void loadProblems();
}, { immediate: true });

onBeforeUnmount(() => {
  latestRequest++;
  controller?.abort();
});
</script>
