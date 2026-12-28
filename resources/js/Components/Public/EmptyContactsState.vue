<template>
  <div
    class="border border-border bg-card p-8 text-center sm:p-12"
    data-slot="empty-contacts-state"
  >
    <div
      class="mx-auto flex size-12 items-center justify-center border border-border bg-secondary text-muted-foreground"
    >
      <IFluentPeople24Regular class="size-6" />
    </div>

    <h3 class="mt-4 text-base font-bold text-foreground sm:text-lg">
      {{ $t('Šiuo metu kontaktų nėra') }}
    </h3>

    <p class="mx-auto mt-2 max-w-sm text-sm text-muted-foreground">
      {{ $t('Ši institucija šiuo metu neturi viešai skelbiamų kontaktų.') }}
    </p>

    <!-- Registration CTA -->
    <div v-if="studentRepFormInfo" class="mt-6">
      <SmartLink
        :href="registrationUrl"
        :class="[
          'inline-flex h-10 items-center justify-center gap-2 border border-border bg-background px-4',
          'text-xs font-bold tracking-wider text-foreground uppercase transition-colors hover:border-brand hover:text-brand',
        ]"
      >
        <IFluentPersonAdd20Regular class="size-4 text-brand" />
        <span>{{ $t('Tapk studentų(-čių) atstovu(-e)!') }}</span>
      </SmartLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentPeople24Regular from '~icons/fluent/people-24-regular';
import IFluentPersonAdd20Regular from '~icons/fluent/person-add-20-regular';

import SmartLink from '@/Components/Public/SmartLink.vue';

interface StudentRepFormInfo {
  formPath: string;
  institutionId: string;
  institutionName: string;
}

const props = defineProps<{
  studentRepFormInfo?: StudentRepFormInfo | null;
}>();

const registrationUrl = computed(() => {
  if (!props.studentRepFormInfo) return '';
  return `${props.studentRepFormInfo.formPath}?institution=${props.studentRepFormInfo.institutionId}`;
});
</script>
