<template>
  <li class="group relative" data-slot="meeting-row">
    <SmartLink
      :href
      class="absolute -inset-x-3 inset-y-0 z-0 transition-colors hover:bg-foreground/[0.05] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring sm:-inset-x-4"
    >
      <span class="sr-only">{{ title ? `${title}, ${dateLabel}` : dateLabel }}</span>
    </SmartLink>

    <!-- Clicks fall through to the stretched link; only the title link opts back in. -->
    <div class="pointer-events-none relative z-10 flex items-center gap-4 py-4 sm:gap-6 sm:py-5">
      <DatePlate :date />

      <div class="min-w-0 flex-1">
        <SmartLink
          v-if="title && titleHref"
          :href="titleHref"
          class="pointer-events-auto leading-snug font-bold text-pretty text-foreground transition-colors hover:text-brand hover:underline"
        >
          {{ title }}
        </SmartLink>
        <p
          v-else
          class="leading-snug font-bold text-pretty text-foreground transition-colors group-hover:text-brand"
          aria-hidden="true"
        >
          <template v-if="title">
            {{ title }}
          </template>
          <time v-else-if="isoDate" :datetime="isoDate">{{ dateLabel }}</time>
        </p>
        <p class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-sm text-muted-foreground">
          <time v-if="title && isoDate" :datetime="isoDate">{{ dateLabel }}</time>
          <span v-if="note">{{ note }}</span>
          <span v-if="questions > 0">{{
            $tChoice('search.questions_count', questions, { count: String(questions) })
          }}</span>
        </p>
        <p v-if="decided > 0" class="mt-1 text-sm text-foreground" data-slot="meeting-row-outcome">
          {{
            $tChoice('search.student_position_agreed', decided, {
              agreed: String(agreed),
              count: String(decided),
            })
          }}
        </p>
      </div>

      <IFluentArrowRight16Regular
        class="hidden size-5 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-1 group-hover:text-brand sm:block"
        aria-hidden="true"
      />
    </div>
  </li>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentArrowRight16Regular from '~icons/fluent/arrow-right-16-regular';

import DatePlate from '@/Components/Brand/DatePlate.vue';
import SmartLink from '@/Components/Public/SmartLink.vue';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { parseDate } from '@/Utils/dateTime';

const { formatDateWith } = useDateFormatter();

/** One meeting in a public list. Put it in a `HairlineList as="ul"`, which draws the lines between rows. */
const props = withDefaults(
  defineProps<{
    href: string;
    date: string | Date;
    /** The body that met. Left out on the body's own page, where the date names the row. */
    title?: string | null;
    titleHref?: string | null;
    /** A decision by email has a day but no hour. */
    dateOnly?: boolean;
    /** A short fact about the meeting, e.g. that it was decided by email. */
    note?: string | null;
    questions?: number;
    /** Questions decided the way the students argued. */
    agreed?: number;
    /** Decided questions on which the students had a position; 0 hides the sentence. */
    decided?: number;
  }>(),
  {
    title: null,
    titleHref: null,
    note: null,
    questions: 0,
    agreed: 0,
    decided: 0,
  },
);

const page = usePage();

const isoDate = computed(() => parseDate(props.date)?.toISOString());
const dateLabel = computed(() =>
  formatDateWith(
    props.date,
    {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      ...(props.dateOnly ? {} : { hour: '2-digit', minute: '2-digit' }),
    },
    { locale: page.props.app?.locale ?? 'lt' },
  ),
);
</script>
