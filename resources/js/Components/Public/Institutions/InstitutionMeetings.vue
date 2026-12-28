<template>
  <section :class="BAND_GROUND_CLASS.tint" data-slot="institution-meetings">
    <div class="mx-auto max-w-7xl px-5 py-10 sm:px-6 sm:py-14 lg:px-8">
      <SectionHeading :title="$t('Posėdžiai')" :count="meetings.length">
        <template v-if="hasOutcomes" #trailing>
          <button
            type="button"
            class="inline-flex min-h-11 items-center gap-1.5 font-bold text-brand transition-colors hover:text-foreground sm:min-h-0"
            @click="showExplainer = true"
          >
            <IFluentQuestionCircle16Regular class="size-4" aria-hidden="true" />
            {{ $t('Ką reiškia rezultatai?') }}
          </button>
        </template>
      </SectionHeading>

      <div v-if="expanded" class="space-y-10">
        <div v-for="group in years" :key="group.year">
          <h3 class="pt-6 text-sm font-bold text-muted-foreground">
            {{ $t('search.academic_year', { year: group.year }) }}
          </h3>
          <HairlineList as="ul" class="mt-3">
            <MeetingRow
              v-for="meeting in group.meetings"
              :key="meeting.id"
              v-bind="rowProps(meeting)"
            />
          </HairlineList>
        </div>
      </div>
      <HairlineList v-else as="ul" class="border-t-0">
        <MeetingRow v-for="meeting in latest" :key="meeting.id" v-bind="rowProps(meeting)" />
      </HairlineList>

      <Button
        v-if="isLong"
        class="mt-6"
        voice="brand"
        variant="outline"
        :aria-expanded="expanded"
        @click="expanded = !expanded"
      >
        {{
          expanded
            ? $t('common.show_less')
            : $t('Rodyti visus (:count)', { count: String(meetings.length) })
        }}
      </Button>
    </div>

    <PublicVotingExplainerModal v-model:open="showExplainer" />
  </section>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';
import IFluentQuestionCircle16Regular from '~icons/fluent/question-circle-16-regular';

import { HairlineList, SectionHeading } from '@/Components/Public/Base';
import MeetingRow from '@/Components/Public/Meetings/MeetingRow.vue';
import PublicVotingExplainerModal from '@/Components/Public/PublicVotingExplainerModal.vue';
import { BAND_GROUND_CLASS } from '@/Components/RichContent/sectionClasses';
import { Button } from '@/Components/ui/button';
import { MeetingType, type MeetingTypeValue } from '@/Types/MeetingType';

interface MeetingListRow {
  id: string;
  type: MeetingTypeValue;
  start_time: string;
  questions: number;
  agreed: number;
  decided: number;
}

/** `AgendaItemPresenter::publicMeetingYears()`, newest first. */
export interface MeetingYear {
  year: string;
  meetings: MeetingListRow[];
}

const LATEST = 5;

const props = defineProps<{
  years: MeetingYear[];
}>();

const page = usePage();
const expanded = ref(false);
const showExplainer = ref(false);

const meetings = computed(() => props.years.flatMap((group) => group.meetings));
// One more than the limit is simply shown: a button that reveals a single row is not worth pressing.
const isLong = computed(() => meetings.value.length > LATEST + 1);
const latest = computed(() => (isLong.value ? meetings.value.slice(0, LATEST) : meetings.value));
const hasOutcomes = computed(() => meetings.value.some((meeting) => meeting.decided > 0));

const routeContext = computed(() => ({
  lang: page.props.app?.locale,
  subdomain: page.props.tenant?.subdomain ?? 'www',
}));

const rowProps = (meeting: MeetingListRow) => ({
  href: route('publicMeetings.show', { meeting: meeting.id, ...routeContext.value }),
  date: meeting.start_time,
  dateOnly: meeting.type === MeetingType.Email,
  note: meeting.type === MeetingType.Email ? $t('Sprendimas el. paštu') : null,
  questions: meeting.questions,
  agreed: meeting.agreed,
  decided: meeting.decided,
});
</script>
