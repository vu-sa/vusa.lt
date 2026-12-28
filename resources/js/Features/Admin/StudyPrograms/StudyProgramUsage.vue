<template>
  <FormSection :title="$t('Kur naudojama')" :description="summary">
    <div v-if="usage.terms.length > 0" class="space-y-3">
      <CollectionRowList
        :items="shown"
        :item-key="(term) => term.id"
        :row-hover="() => false"
        frame="box"
      >
        <template #default="{ item: term }">
          <div
            :class="[
              ROW_PADDING_CLASS,
              'flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between sm:gap-4',
            ]"
            data-testid="study-program-term"
          >
            <div class="min-w-0 space-y-0.5">
              <p class="text-sm font-medium break-words">
                <component
                  :is="hrefFor(term.person) ? Link : 'span'"
                  :href="hrefFor(term.person)"
                  :class="hrefFor(term.person) && 'hover:underline'"
                >
                  {{ term.person.name || $t('Ištrintas narys') }}
                </component>
                <span
                  v-if="!term.person.id && term.person.name"
                  class="text-xs font-normal text-muted-foreground"
                >
                  · {{ $t('ištrintas narys') }}</span
                >
              </p>
              <p class="text-xs break-words text-muted-foreground">
                <component
                  :is="term.duty.id ? Link : 'span'"
                  :href="term.duty.id ? route('duties.show', term.duty.id) : undefined"
                  :class="term.duty.id && 'text-foreground underline underline-offset-2'"
                >
                  <InflectedDutyName
                    :name="term.duty.name"
                    :holder="term.person"
                    :use-original-duty-name="term.use_original_duty_name"
                  />
                </component>
                <template v-if="term.duty.institution"> · {{ term.duty.institution }} </template>
                <template v-if="!term.duty.id"> · {{ $t('ištrinta pareigybė') }} </template>
              </p>
            </div>
            <p class="shrink-0 text-xs text-muted-foreground tabular-nums">
              {{ tenure(term) }}
            </p>
          </div>
        </template>
      </CollectionRowList>
      <Button
        v-if="usage.terms.length > shown.length"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        class="u-touch"
        @click="showAll = true"
      >
        {{ $t('Rodyti visus (:count)', { count: String(usage.terms.length) }) }}
      </Button>
    </div>
    <p v-if="usage.terms.some((term) => !term.person.id)" class="text-xs text-muted-foreground">
      {{
        $t(
          'Ištrintų narių pareigybės puslapyje nematyti. Kad programą būtų galima ištrinti, sujunk ją su kita arba atkurk narį.',
        )
      }}
    </p>
    <p
      v-if="usage.hidden_count > 0"
      class="text-xs text-muted-foreground"
      data-testid="study-program-hidden-terms"
    >
      {{
        $t('Dar priskirta pareigose, kurių negali peržiūrėti: :count.', {
          count: String(usage.hidden_count),
        })
      }}
    </p>
  </FormSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { useUserLink } from '@/Components/Avatars/useUserLink';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import FormSection from '@/Components/Patterns/FormSection.vue';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';

import type { StudyProgramTerm, StudyProgramUsage } from './types';

const { formatDateWith } = useDateFormatter();

const props = defineProps<{ usage: StudyProgramUsage }>();

const FIRST = 10;
const showAll = ref(false);
const shown = computed(() =>
  showAll.value ? props.usage.terms : props.usage.terms.slice(0, FIRST),
);

const { hrefFor } = useUserLink();

const summary = computed(() =>
  props.usage.terms.length + props.usage.hidden_count === 0
    ? $t('Ši programa niekam nepriskirta, todėl ją galima ištrinti.')
    : $t(
        'Kol programa priskirta, jos ištrinti negalima. Pakeisk ją nario pareigose arba sujunk su kita programa.',
      ),
);

const label = (value: string) => formatDateWith(value, { year: 'numeric', month: 'short' });
const tenure = (term: StudyProgramTerm) =>
  `${label(term.start_date)} – ${term.end_date ? label(term.end_date) : $t('dabar')}`;
</script>
