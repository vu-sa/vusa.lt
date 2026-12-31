<template>
  <div
    class="border-t border-border pt-2.5"
    :data-section-routing="sectionIndex"
    data-testid="section-routing"
  >
    <div class="flex flex-wrap items-start justify-between gap-2 text-xs text-muted-foreground">
      <div class="space-y-0.5">
        <p v-if="!coversEveryAnswer(section, typeMap)" data-testid="section-next-summary">
          {{ $t('surveys.flow.next_line', { destination: defaultSummary }) }}
        </p>
        <p
          v-for="line in branchSummaries"
          :key="line.code"
          class="text-foreground/80"
          data-testid="section-branch-summary"
        >
          {{ line.text }}
        </p>
      </div>

      <Button
        type="button"
        variant="ghost"
        size="sm"
        voice="sentence"
        data-testid="toggle-section-routing"
        @click="emit('toggle-open')"
      >
        {{ open ? $t('surveys.actions.done_editing') : $t('common.change') }}
      </Button>
    </div>

    <div
      v-if="open"
      class="@container/section-routing mt-3 space-y-4 u-inset rounded-lg border border-border px-4 py-4"
      data-testid="section-routing-panel"
    >
      <FormFieldWrapper
        :id="`survey-s-${sectionIndex}-next`"
        :label="$t('surveys.flow.default_destination')"
        :error="errors['next.key'] ?? errors['next.type'] ?? errors.next"
      >
        <NativeSelect
          :id="`survey-s-${sectionIndex}-next`"
          :model-value="encodeDestination(section.next)"
          :options="destinationOptions"
          :error="Boolean(errors['next.key'] ?? errors['next.type'] ?? errors.next)"
          data-testid="section-default-destination"
          @update:model-value="onDefaultChange"
        />
      </FormFieldWrapper>

      <div class="flex min-h-11 w-fit items-center gap-2.5 text-sm font-medium text-foreground">
        <Checkbox
          :id="`survey-s-${sectionIndex}-branching`"
          :model-value="branchingEnabled"
          data-testid="section-branching-checkbox"
          @update:model-value="onToggleBranching($event === true)"
        />
        <label :for="`survey-s-${sectionIndex}-branching`" class="cursor-pointer">
          {{ $t('surveys.flow.branch_by_answer') }}
        </label>
      </div>

      <div v-if="branchingEnabled" class="space-y-4">
        <div v-if="deciderCandidates.length === 0" class="space-y-1">
          <p class="text-xs text-muted-foreground">
            {{ $t('surveys.flow.no_decidable_questions') }}
          </p>
          <p v-if="errors.decides_by" class="text-xs text-destructive">
            {{ errors.decides_by }}
          </p>
        </div>

        <template v-else>
          <FormFieldWrapper
            :id="`survey-s-${sectionIndex}-decider`"
            :label="$t('surveys.flow.deciding_question')"
            :error="errors.decides_by"
          >
            <NativeSelect
              :id="`survey-s-${sectionIndex}-decider`"
              :model-value="section.decidesByKey ?? ''"
              :options="deciderOptions"
              :placeholder="$t('surveys.flow.select_question')"
              :error="Boolean(errors.decides_by)"
              data-testid="section-decider-select"
              @update:model-value="onDeciderChange"
            />
          </FormFieldWrapper>

          <RecordAlert
            v-if="selectedDecider && !selectedDecider.is_required"
            tone="attention"
            data-testid="decider-make-required-notice"
          >
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
              <span>{{ $t('surveys.flow.decider_must_be_required') }}</span>
              <Button
                type="button"
                variant="outline"
                size="sm"
                voice="sentence"
                data-testid="make-decider-required"
                @click="selectedDecider.is_required = true"
              >
                {{ $t('surveys.actions.make_required') }}
              </Button>
            </div>
          </RecordAlert>

          <div v-if="selectedDecider" class="divide-y divide-border border-y border-border">
            <div
              v-for="choice in deciderChoices"
              :key="choice.code"
              class="space-y-1.5 py-2.5"
              data-testid="section-branch-row"
            >
              <div class="grid items-center gap-2 @md/section-routing:grid-cols-12">
                <span class="text-sm text-foreground @md/section-routing:col-span-5">
                  {{ choice.label }}
                </span>
                <div class="@md/section-routing:col-span-7">
                  <NativeSelect
                    :id="`survey-s-${sectionIndex}-branch-${choice.code}`"
                    :model-value="branchValueFor(choice.code)"
                    :options="destinationOptions"
                    :placeholder="$t('surveys.flow.as_default')"
                    placeholder-selectable
                    placeholder-value=""
                    :error="Boolean(branchErrorFor(choice.code))"
                    :aria-label="choice.label"
                    :data-testid="`branch-destination-${choice.code}`"
                    @update:model-value="onBranchChange(choice.code, $event)"
                  />
                </div>
              </div>
              <p v-if="branchErrorFor(choice.code)" class="text-xs text-destructive">
                {{ branchErrorFor(choice.code) }}
              </p>
            </div>
          </div>

          <p v-if="errors.branches" class="text-xs text-destructive">
            {{ errors.branches }}
          </p>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { NativeSelect } from '@/Components/ui/native-select';

import {
  coversEveryAnswer,
  answerChoicesForQuestion,
  sectionDisplayTitle,
  summarizeDestination,
} from './surveyFlow';
import type { EditorDestination, EditorSection, QuestionTypeOption, SurveyLocale } from './types';

const section = defineModel<EditorSection>('section', { required: true });

const props = defineProps<{
  sectionIndex: number;
  sections: EditorSection[];
  typeMap: Record<string, QuestionTypeOption>;
  locale: SurveyLocale;
  open: boolean;
  errors: Record<string, string>;
}>();

const emit = defineEmits<{
  'toggle-open': [];
}>();

const branchingEnabled = ref(
  Boolean(section.value.decidesByKey || props.errors.decides_by || props.errors.branches),
);

watch(
  () => section.value.decidesByKey,
  (val) => {
    if (val) {
      branchingEnabled.value = true;
    }
  },
);

watch(
  () => props.errors,
  (errs) => {
    if (
      errs.decides_by ||
      errs.branches ||
      Object.keys(errs).some((key) => key.startsWith('branches.'))
    ) {
      branchingEnabled.value = true;
    }
  },
  { deep: true },
);

const defaultSummary = computed(() =>
  summarizeDestination(section.value.next, props.sections, props.locale, $t),
);

const selectedDecider = computed(() =>
  section.value.decidesByKey
    ? (section.value.questions.find((q) => q.localKey === section.value.decidesByKey) ?? null)
    : null,
);

const deciderChoices = computed(() =>
  selectedDecider.value
    ? answerChoicesForQuestion(selectedDecider.value, props.locale, props.typeMap, $t)
    : [],
);

const branchSummaries = computed(() => {
  if (!selectedDecider.value || section.value.branches.length === 0) {
    return [];
  }
  const choiceLabel = new Map(deciderChoices.value.map((c) => [c.code, c.label]));
  return section.value.branches.map((branch) => ({
    code: branch.code,
    text: $t('surveys.flow.branch_line', {
      answer: choiceLabel.get(branch.code) ?? branch.code,
      destination: summarizeDestination(branch.to, props.sections, props.locale, $t),
    }),
  }));
});

const destinationOptions = computed(() => [
  { value: 'next', label: $t('surveys.flow.next_section_option') },
  ...props.sections.slice(props.sectionIndex + 1).map((target, offset) => ({
    value: `section:${target.localKey}`,
    label: `${props.sectionIndex + offset + 2}. ${sectionDisplayTitle(target, props.locale, $t)}`,
  })),
  { value: 'end', label: $t('surveys.flow.survey_end_option') },
]);

const deciderCandidates = computed(() =>
  section.value.questions.filter((question) => props.typeMap[question.type]?.canDecide),
);

const deciderOptions = computed(() =>
  deciderCandidates.value.map((question) => {
    const text = question.question[props.locale].trim() || question.question.lt.trim();
    const short = text.length > 42 ? `${text.slice(0, 41)}…` : text;
    const base = short ? `${question.title} – ${short}` : question.title;
    const hasCondition = Boolean(question.visible_if && question.visible_if.rules.length > 0);

    if (hasCondition) {
      return {
        value: question.localKey,
        label: `${base} (${$t('surveys.flow.ineligible_conditional')})`,
        disabled: true,
      };
    }
    if (!question.is_required) {
      return {
        value: question.localKey,
        label: `${base} (${$t('surveys.flow.ineligible_optional')})`,
      };
    }
    return { value: question.localKey, label: base };
  }),
);

function encodeDestination(dest: EditorDestination): string {
  if (dest.type === 'section' && dest.sectionKey) {
    return `section:${dest.sectionKey}`;
  }
  return dest.type === 'end' ? 'end' : 'next';
}

function decodeDestination(value: string): EditorDestination {
  if (value === 'end') {
    return { type: 'end', sectionKey: null };
  }
  if (value.startsWith('section:')) {
    return { type: 'section', sectionKey: value.slice('section:'.length) };
  }
  return { type: 'next', sectionKey: null };
}

function onDefaultChange(value: string | number | null | undefined): void {
  section.value.next = decodeDestination(String(value ?? 'next'));
}

function onToggleBranching(enabled: boolean): void {
  branchingEnabled.value = enabled;
  if (!enabled) {
    section.value.decidesByKey = null;
    section.value.branches = [];
  }
}

function onDeciderChange(value: string | number | null | undefined): void {
  const key = value ? String(value) : null;
  if (section.value.decidesByKey !== key) {
    section.value.decidesByKey = key;
    section.value.branches = [];
  }
}

function branchValueFor(code: string): string {
  const branch = section.value.branches.find((item) => item.code === code);
  return branch ? encodeDestination(branch.to) : '';
}

function onBranchChange(code: string, value: string | number | null | undefined): void {
  const encoded = String(value ?? '');
  const idx = section.value.branches.findIndex((item) => item.code === code);
  if (!encoded) {
    if (idx !== -1) {
      section.value.branches.splice(idx, 1);
    }
    return;
  }
  const dest = decodeDestination(encoded);
  if (idx !== -1) {
    section.value.branches[idx]!.to = dest;
  } else {
    section.value.branches.push({ code, to: dest });
  }
}

function branchErrorFor(code: string): string | undefined {
  const idx = section.value.branches.findIndex((item) => item.code === code);
  if (idx === -1) {
    return undefined;
  }
  return (
    props.errors[`branches.${idx}.code`] ??
    props.errors[`branches.${idx}.to.key`] ??
    props.errors[`branches.${idx}.to.type`] ??
    props.errors[`branches.${idx}.to`]
  );
}
</script>
