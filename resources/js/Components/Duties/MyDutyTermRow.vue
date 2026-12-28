<template>
  <component
    :is="hasRoles ? Collapsible : 'div'"
    v-bind="collapsibleProps"
    class="min-w-0"
    data-slot="my-duty-term"
  >
    <div
      :class="[
        'relative flex items-start gap-3 sm:items-center',
        ROW_PADDING_CLASS,
        hasRoles && 'min-h-11 transition-colors hover:bg-foreground/[0.05]',
      ]"
      data-slot="my-duty-term-head"
    >
      <div
        class="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
      >
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <Link
              v-if="term.dutyHref"
              :href="term.dutyHref"
              class="relative z-10 font-semibold text-foreground hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
            >
              <InflectedDutyName
                :name="term.dutyName"
                :holder
                :use-original-duty-name="term.useOriginalDutyName"
              />
            </Link>
            <span v-else class="font-semibold text-foreground">
              <InflectedDutyName
                :name="term.dutyName"
                :holder
                :use-original-duty-name="term.useOriginalDutyName"
              />
            </span>

            <Badge v-if="term.isExOfficio" variant="outline">
              {{ $t('access.term.ex_officio') }}
            </Badge>
          </div>

          <p v-if="hasSubline" class="mt-0.5 text-xs text-muted-foreground">
            <InstitutionName
              v-if="term.institutionName"
              :name="term.institutionName"
              :archived="term.institutionIsActive === false"
              :href="term.institutionHref ?? undefined"
              class="relative z-10 underline-offset-4 hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
            />
            <template v-if="term.tenant">
              <span v-if="term.institutionName" aria-hidden="true"> · </span>{{ term.tenant }}
            </template>
            <template v-if="term.representsTenant">
              <span v-if="term.institutionName || term.tenant" aria-hidden="true"> · </span
              >{{ $t('access.term.represents', { tenant: term.representsTenant }) }}
            </template>
          </p>
        </div>

        <span class="shrink-0 text-xs text-muted-foreground tabular-nums">
          {{ term.startDate }} – {{ term.endDate ?? $t('access.term.until_now') }}
        </span>
      </div>

      <!-- ::after stretches the toggle over the row head while keeping sibling links outside the button. -->
      <CollapsibleTrigger v-if="hasRoles" as-child>
        <button
          type="button"
          :aria-label="toggleLabel"
          class="-my-1.5 -mr-1.5 inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-sm text-muted-foreground transition-colors after:absolute after:inset-0 after:content-[''] hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
          data-testid="term-toggle"
        >
          <ChevronDown
            :class="['size-4 transition-transform duration-200', isOpen && 'rotate-180']"
            aria-hidden="true"
          />
        </button>
      </CollapsibleTrigger>
    </div>

    <CollapsibleContent v-if="hasRoles">
      <div class="px-3 pt-3 pb-4 sm:px-4" data-slot="my-duty-term-responsibilities">
        <p class="text-2xs font-semibold tracking-wider text-muted-foreground uppercase">
          {{ $t('access.term.responsibilities') }}
        </p>
        <ul class="mt-2 space-y-3 border-l-2 border-border pl-4">
          <li
            v-for="role in term.roles"
            :key="role.title"
            class="text-sm"
            data-testid="term-responsibility"
          >
            <p class="font-medium text-foreground">
              {{ $t(role.title) }}
            </p>
            <p
              v-if="role.description"
              class="mt-0.5 text-sm whitespace-pre-line text-muted-foreground"
              data-testid="term-responsibility-description"
            >
              {{ role.description }}
            </p>
          </li>
        </ul>
      </div>
    </CollapsibleContent>
  </component>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import { Badge } from '@/Components/ui/badge';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { changeDutyNameEndings } from '@/Utils/String';

import InflectedDutyName from './InflectedDutyName.vue';

export interface MyDutyTerm {
  id: string | number;
  dutyName: string;
  useOriginalDutyName?: boolean;
  dutyHref: string | null;
  institutionName: string | null;
  institutionIsActive?: boolean | null;
  institutionHref: string | null;
  tenant: string | null;
  representsTenant: string | null;
  startDate: string;
  endDate: string | null;
  isExOfficio: boolean;
  roles: { title: string; description: string | null }[];
}

const props = defineProps<{
  term: MyDutyTerm;
  defaultOpen?: boolean;
}>();

const page = usePage();
const holder = computed(() => page.props.auth?.user ?? {});
const hasRoles = computed(() => props.term.roles.length > 0);
const hasSubline = computed(() =>
  Boolean(props.term.institutionName || props.term.tenant || props.term.representsTenant),
);

const isOpen = ref(Boolean(props.defaultOpen));
watch(
  () => props.defaultOpen,
  (value) => {
    isOpen.value = Boolean(value);
  },
);

const collapsibleProps = computed(() =>
  hasRoles.value
    ? {
        open: isOpen.value,
        'onUpdate:open': (value: boolean) => {
          isOpen.value = value;
        },
      }
    : {},
);

const toggleLabel = computed(() => {
  const duty = changeDutyNameEndings(
    page.props.auth?.user,
    props.term.dutyName,
    page.props.app.locale,
    page.props.auth?.user?.pronouns,
    props.term.useOriginalDutyName,
  );

  return $t('access.term.toggle_responsibilities', { duty });
});
</script>
