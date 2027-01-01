<template>
  <section
    :class="[
      'space-y-3',
      !isLightSingle && 'border-t border-border pt-5 first:border-t-0 first:pt-0',
    ]"
    :data-section-index="sectionIndex"
    data-testid="survey-section-band"
  >
    <div class="space-y-2.5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div
          class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-2xs u-caps text-muted-foreground"
        >
          <span data-testid="section-eyebrow">{{
            $t('surveys.editor.section_eyebrow', { number: String(sectionIndex + 1) })
          }}</span>
          <span aria-hidden="true">·</span>
          <span>{{
            $tChoice('surveys.template.question_count', section.questions.length, {
              count: String(section.questions.length),
            })
          }}</span>
          <template v-if="sectionTemplateMeta">
            <span aria-hidden="true">·</span>
            <span
              class="font-normal tracking-normal normal-case"
              data-testid="section-template-meta"
            >
              {{ sectionTemplateMeta }}
            </span>
          </template>
          <template v-if="sectionMissing > 0">
            <span aria-hidden="true">·</span>
            <span
              class="tracking-normal text-status-attention normal-case"
              data-testid="section-header-missing"
            >
              {{ $t('surveys.editor.missing_fields', { count: String(sectionMissing) }) }}
            </span>
          </template>
          <template v-if="unreachable">
            <span aria-hidden="true">·</span>
            <span
              class="tracking-normal text-status-attention normal-case"
              data-testid="section-unreachable-badge"
            >
              {{ $t('surveys.flow.unreachable_section') }}
            </span>
          </template>
        </div>

        <DropdownMenu v-if="allowSectionActions && sections.length > 1">
          <DropdownMenuTrigger as-child>
            <Button
              type="button"
              variant="ghost"
              size="icon-lg"
              :aria-label="$t('surveys.actions.section_menu')"
              data-testid="section-overflow-trigger"
            >
              <MoreHorizontal class="size-4" aria-hidden="true" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end">
            <DropdownMenuItem
              :disabled="!canMoveUp.allowed"
              data-testid="section-move-up"
              @select="emit('move-section', -1)"
            >
              <ArrowUp class="size-4" aria-hidden="true" />
              {{ $t('common.move_up') }}
            </DropdownMenuItem>
            <DropdownMenuItem
              :disabled="!canMoveDown.allowed"
              data-testid="section-move-down"
              @select="emit('move-section', 1)"
            >
              <ArrowDown class="size-4" aria-hidden="true" />
              {{ $t('common.move_down') }}
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem
              variant="destructive"
              data-testid="section-remove"
              @select="emit('remove-section')"
            >
              <Trash2 class="size-4" aria-hidden="true" />
              {{ $t('surveys.actions.remove_section') }}
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>

      <div v-if="sectionTemplateError" :data-section-template-error="sectionIndex">
        <SurveyTemplateLinkError
          :message="sectionTemplateError"
          :can-unlink="section.id === null"
          @unlink="emit('unlink-section-template')"
        />
      </div>

      <FormFieldWrapper
        :id="`survey-s-${sectionIndex}-title`"
        :label="$t('surveys.fields.section_title')"
        :error="titleError"
        v-slot="{ controlAttrs }"
      >
        <Input
          v-bind="controlAttrs"
          :model-value="section.title[locale]"
          @update:model-value="section.title[locale] = String($event)"
          :class="['font-medium', isLightSingle && 'text-sm']"
          data-testid="section-title-input"
        />
        <OtherLocaleText :value="section.title" :locale />
      </FormFieldWrapper>

      <FormFieldWrapper
        v-if="showIntro"
        :id="`survey-s-${sectionIndex}-intro`"
        :label="$t('surveys.fields.section_intro')"
        :error="introError"
        v-slot="{ controlAttrs }"
      >
        <Textarea
          v-bind="controlAttrs"
          :model-value="section.intro[locale]"
          @update:model-value="section.intro[locale] = String($event)"
          rows="2"
          data-testid="section-intro-input"
        />
        <OtherLocaleText :value="section.intro" :locale />
      </FormFieldWrapper>
      <div v-else>
        <Button
          type="button"
          variant="ghost"
          size="sm"
          voice="sentence"
          class="-ml-2 text-muted-foreground hover:text-foreground"
          data-testid="add-section-intro"
          @click="introRevealed = true"
        >
          <Plus aria-hidden="true" />
          {{ $t('surveys.actions.add_intro') }}
        </Button>
      </div>
    </div>

    <ol
      v-if="section.questions.length > 0"
      class="divide-y divide-border border-y border-border"
      data-testid="questions-edit-list"
    >
      <SurveyQuestionRow
        v-for="(question, questionIndex) in section.questions"
        :key="question.localKey"
        :question
        :section-index
        :question-index
        :expanded="expandedKey === question.localKey"
        :locale
        :question-types
        :scales
        :sections
        :earlier-groups="
          expandedKey === question.localKey
            ? earlierQuestionsFor(sections, sectionIndex, questionIndex, locale, $t)
            : []
        "
        :is-decider="section.decidesByKey === question.localKey"
        :visibility-summary="
          summarizeVisibility(question.visible_if, sections, locale, typeMap, $t)
        "
        :errors="errorsForQuestion(sectionIndex, questionIndex)"
        :missing="questionMissing[questionIndex] ?? 0"
        :has-text="Boolean(question.question[locale].trim() || question.question.lt.trim())"
        :display-text="
          question.question[locale].trim() ||
          question.question.lt.trim() ||
          $t('surveys.editor.untitled_question')
        "
        :type-label="typeLabel(question.type)"
      />
    </ol>
    <p
      v-else
      class="border-y border-border py-4 text-xs text-muted-foreground"
      data-testid="section-empty-notice"
    >
      {{ $t('surveys.editor.section_empty') }}
    </p>

    <div class="flex flex-wrap items-center gap-2">
      <Button
        type="button"
        variant="ghost"
        size="sm"
        voice="sentence"
        class="-ml-2 text-muted-foreground hover:text-foreground"
        data-testid="add-question"
        @click="emit('add-question')"
      >
        <Plus aria-hidden="true" />
        {{ $t('surveys.actions.add_question') }}
      </Button>

      <Button
        v-if="allowTemplates"
        type="button"
        variant="ghost"
        size="sm"
        voice="sentence"
        class="text-muted-foreground hover:text-foreground"
        data-testid="open-template-picker"
        @click="emit('open-template-picker')"
      >
        <Library aria-hidden="true" />
        {{ $t('surveys.actions.from_templates') }}
      </Button>
    </div>

    <SurveySectionRouting
      v-if="hasRouting"
      v-model:section="section"
      :section-index
      :sections
      :type-map
      :locale
      :open="routingOpen"
      :errors="sectionErrors"
      @toggle-open="emit('toggle-routing')"
    />
    <p
      v-else-if="sections.length >= 2"
      class="border-t border-border pt-2.5 text-xs text-muted-foreground"
      data-testid="last-section-end"
    >
      {{ $t('surveys.flow.next_line', { destination: $t('surveys.flow.survey_end') }) }}
    </p>
  </section>
</template>

<script setup lang="ts">
import { ArrowDown, ArrowUp, Library, MoreHorizontal, Plus, Trash2 } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';

import OtherLocaleText from './OtherLocaleText.vue';
import { canMoveSection, earlierQuestionsFor, summarizeVisibility } from './surveyFlow';
import SurveyQuestionRow from './SurveyQuestionRow.vue';
import SurveySectionRouting from './SurveySectionRouting.vue';
import SurveyTemplateLinkError from './SurveyTemplateLinkError.vue';
import { formatTemplateLink } from './surveyTree';
import type { EditorSection, QuestionTypeOption, SurveyLocale, SurveyScaleOptions } from './types';

const section = defineModel<EditorSection>('section', { required: true });

const props = withDefaults(
  defineProps<{
    sectionIndex: number;
    sections: EditorSection[];
    expandedKey: string | null;
    routingOpen: boolean;
    locale: SurveyLocale;
    questionTypes: QuestionTypeOption[];
    typeMap: Record<string, QuestionTypeOption>;
    scales: SurveyScaleOptions;
    allowTemplates?: boolean;
    allowSectionActions?: boolean;
    allowSingleSectionRouting?: boolean;
    unreachable: boolean;
    sectionMissing: number;
    questionMissing: number[];
    sectionErrors: Record<string, string>;
    errorsForQuestion: (si: number, qi: number) => Record<string, string>;
    typeLabel: (type: string) => string;
  }>(),
  {
    allowTemplates: true,
    allowSectionActions: true,
    allowSingleSectionRouting: false,
  },
);

const emit = defineEmits<{
  'add-question': [];
  'open-template-picker': [];
  'remove-section': [];
  'move-section': [delta: -1 | 1];
  'unlink-section-template': [];
  'toggle-routing': [];
}>();

const introRevealed = ref(false);

const isLightSingle = computed(
  () => props.sections.length === 1 && section.value.title.lt.trim() === 'Klausimai',
);

const sectionTemplateMeta = computed(() => formatTemplateLink(section.value.template, $t));

const sectionTemplateError = computed(
  () =>
    props.sectionErrors.template ??
    props.sectionErrors['template.version_id'] ??
    props.sectionErrors['template.key'],
);

const titleError = computed(
  () => props.sectionErrors[`title.${props.locale}`] ?? props.sectionErrors.title,
);

const introError = computed(
  () => props.sectionErrors[`intro.${props.locale}`] ?? props.sectionErrors.intro,
);

const showIntro = computed(
  () =>
    introRevealed.value ||
    Boolean(section.value.intro.lt.trim() || section.value.intro.en.trim()) ||
    Boolean(
      props.sectionErrors.intro ||
      props.sectionErrors['intro.lt'] ||
      props.sectionErrors['intro.en'],
    ),
);

/** A section moved to the end keeps showing a path set earlier, or it would hide there until a section follows it. */
const hasRouting = computed(
  () =>
    props.allowSingleSectionRouting ||
    (props.sections.length >= 2 &&
      (props.sectionIndex < props.sections.length - 1 ||
        section.value.next.type === 'end' ||
        section.value.branches.length > 0)),
);

const canMoveUp = computed(() => canMoveSection(props.sections, props.sectionIndex, -1, $t));
const canMoveDown = computed(() => canMoveSection(props.sections, props.sectionIndex, 1, $t));
</script>
