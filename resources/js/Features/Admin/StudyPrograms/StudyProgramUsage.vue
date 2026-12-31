<template>
  <FormSection :title="$t('Kur naudojama')" :description="summary">
    <div v-if="usage.terms.length > 0" class="space-y-3">
      <CadenceHistory :groups>
        <template #default="{ item: term }">
          <MemberTermRow
            :user="{
              ...term.person,
              id: term.person.id ?? '',
              name: term.person.name || $t('Ištrintas narys'),
              pivot: term.pivot,
            }"
            :can-manage="false"
            hide-contacts
            data-testid="study-program-term"
          >
            <template #detail>
              <p class="text-xs break-words text-muted-foreground">
                <component
                  :is="term.duty.id ? Link : 'span'"
                  :href="term.duty.id ? route('duties.show', term.duty.id) : undefined"
                  :class="term.duty.id && 'text-foreground u-link'"
                >
                  <InflectedDutyName
                    :name="term.duty.name"
                    :holder="term.person"
                    :use-original-duty-name="term.use_original_duty_name"
                  />
                </component>
                <template v-if="term.duty.institution"> · {{ term.duty.institution }} </template>
                <template v-if="!term.duty.id"> · {{ $t('ištrinta pareigybė') }} </template>
                <template v-if="!term.person.id && term.person.name">
                  · {{ $t('ištrintas narys') }}
                </template>
              </p>
            </template>
          </MemberTermRow>
        </template>
      </CadenceHistory>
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

import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import FormSection from '@/Components/Patterns/FormSection.vue';
import { Button } from '@/Components/ui/button';
import { CadenceHistory, MemberTermRow, groupTermsByCadence } from '@/Features/Admin/Occupancy';

import type { StudyProgramUsage } from './types';

const props = defineProps<{ usage: StudyProgramUsage }>();

const FIRST = 10;
const showAll = ref(false);
const shown = computed(() =>
  showAll.value ? props.usage.terms : props.usage.terms.slice(0, FIRST),
);

const groups = computed(() =>
  groupTermsByCadence(
    shown.value.map((term) => ({
      ...term,
      key: term.id,
      pivot: {
        start_date: term.start_date,
        end_date: term.end_date,
        study_program_note: term.study_program_note,
      },
    })),
    props.usage.cadences,
  ),
);

const summary = computed(() =>
  props.usage.terms.length + props.usage.hidden_count === 0
    ? $t('Ši programa niekam nepriskirta, todėl ją galima ištrinti.')
    : $t(
        'Kol programa priskirta, jos ištrinti negalima. Pakeisk ją nario pareigose arba sujunk su kita programa.',
      ),
);
</script>
