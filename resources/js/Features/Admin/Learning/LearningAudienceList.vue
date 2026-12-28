<template>
  <FormSection
    id="step-audiences"
    :title="$t('learning_library.fields.audience')"
    :description="
      kind === 'knowledge' ? $t('learning_library.sections.path_description') : undefined
    "
    data-testid="step-audiences"
  >
    <p v-if="errors.audiences" class="text-sm text-destructive" role="alert">
      {{ errors.audiences }}
    </p>
    <ul v-if="audiences.length" :class="ROW_LIST_PANEL_CLASS">
      <li
        v-for="(audience, index) in audiences"
        :key="audience.id ?? index"
        :class="[ROW_PADDING_CLASS, 'flex items-center gap-2']"
        data-slot="audience-row"
      >
        <div class="min-w-0 flex-1">
          <p class="text-sm font-semibold break-words">
            {{ audience.label }}
          </p>
          <p class="text-xs text-muted-foreground">
            {{ $t(`learning.importance.${audience.importance}`) }}
            <template v-if="hasStage && audience.stage">
              · {{ $t(`learning.stages.${audience.stage}`) }}
            </template>
          </p>
          <p
            v-for="(error, key) in errorsFor(index)"
            :key
            class="text-sm text-destructive"
            role="alert"
          >
            {{ error }}
          </p>
        </div>
        <div class="flex gap-1">
          <Button
            v-if="!isSystem || hasStage"
            type="button"
            variant="ghost"
            size="icon"
            :aria-label="`${$t('common.edit')}: ${audience.label}`"
            @click="edit(index)"
          >
            <Pencil class="size-4" aria-hidden="true" />
          </Button>
          <Button
            v-if="!isSystem"
            type="button"
            variant="ghost"
            size="icon"
            :aria-label="`${$t('common.remove')}: ${audience.label}`"
            @click="audiences.splice(index, 1)"
          >
            <X class="size-4" aria-hidden="true" />
          </Button>
        </div>
      </li>
    </ul>
    <Button
      v-if="!isSystem"
      type="button"
      variant="outline"
      voice="sentence"
      data-testid="add-audience"
      @click="edit(null)"
    >
      <Plus class="size-4" aria-hidden="true" />{{ $t('learning_library.audiences.add') }}
    </Button>
  </FormSection>

  <LearningAudienceSheet
    v-model:open="sheetOpen"
    :audience="editing === null ? null : audiences[editing]"
    :kind
    :has-stage
    :is-system
    :audience-types
    :can-target-everywhere
    :tenants
    :institution-types
    :duty-types
    :responsibilities
    @save="save"
  />
</template>

<script setup lang="ts">
import { Pencil, Plus, X } from '@lucide/vue';
import { ref } from 'vue';

import { ROW_LIST_PANEL_CLASS, ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { FormSection } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import type { LearningStepKind } from '@/Types/enums';

import LearningAudienceSheet from './LearningAudienceSheet.vue';
import type { LearningAudienceDraft, LearningAudienceOptions } from './types';

const props = defineProps<
  LearningAudienceOptions & {
    kind: LearningStepKind | 'knowledge';
    hasStage?: boolean;
    isSystem?: boolean;
    errors: Partial<Record<string, string>>;
  }
>();
const audiences = defineModel<LearningAudienceDraft[]>({ required: true });

const sheetOpen = ref(false);
const editing = ref<number | null>(null);

function edit(index: number | null): void {
  editing.value = index;
  sheetOpen.value = true;
}

function save(audience: LearningAudienceDraft): void {
  if (editing.value === null) {
    audiences.value.push({
      ...audience,
      order: Math.max(-1, ...audiences.value.map((row) => row.order)) + 1,
    });
  } else {
    audiences.value[editing.value] = audience;
  }
}

function errorsFor(index: number): Record<string, string | undefined> {
  return Object.fromEntries(
    Object.entries(props.errors).filter(
      ([key]) => key === `audiences.${index}` || key.startsWith(`audiences.${index}.`),
    ),
  );
}
</script>
