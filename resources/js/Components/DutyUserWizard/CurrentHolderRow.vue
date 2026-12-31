<template>
  <div class="space-y-2.5 px-3 py-2.5 sm:px-4" data-slot="wizard-holder" :data-user="user.id">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      <div class="flex min-w-0 items-start gap-3">
        <Checkbox
          v-if="selecting && !readOnly && !wizard.hasHolderChange(user.id)"
          class="mt-2"
          :model-value="selected"
          :aria-label="$t('Pažymėti: :name', { name: user.name })"
          @update:model-value="emit('update:selected', $event === true)"
        />
        <UserAvatar
          :user="{ ...user, profile_photo_path: term?.additional_photo || user.profile_photo_path }"
          :size="36"
          class="shrink-0"
        />
        <div class="min-w-0 text-xs text-muted-foreground">
          <p class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-semibold break-words text-foreground">{{ user.name }}</span>
            <span
              v-if="exOfficio"
              :class="chipClass"
              :title="$t('forms.fields.ex_officio_period_managed')"
              data-slot="holder-ex-officio"
            >
              {{ $t('forms.fields.ex_officio_badge') }}
            </span>
            <span v-else-if="readOnly" :class="chipClass" data-slot="holder-delegated">{{
              $t('Skirta kito padalinio')
            }}</span>
          </p>
          <p>
            <span
              v-if="period"
              :data-slot="isUpcoming ? 'holder-upcoming' : undefined"
              :class="removal && 'font-medium text-foreground'"
              >{{ period }}</span
            >
            <template v-if="scope"> · {{ scope }} </template>
            <span v-else-if="isCuratorDuty" data-testid="holder-no-programme">
              · {{ $t('Studijų programa nenurodyta') }}</span
            >
          </p>
          <p v-if="takesOver" class="text-foreground" data-testid="holder-takes-over">
            {{ $t('Perima iš: :name', { name: takenFrom }) }}
          </p>
          <p v-if="description" class="line-clamp-1" data-testid="holder-description">
            {{ description }}
          </p>
        </div>
      </div>

      <div
        v-if="!readOnly && !wizard.hasHolderChange(user.id) && !selecting"
        class="flex flex-wrap items-center gap-1 sm:shrink-0 sm:justify-end"
      >
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          class="u-touch"
          :aria-expanded="choosing"
          @click="choosing = !choosing"
        >
          <ArrowRightLeft class="size-4" />
          {{ $t('Perduoti') }}
        </Button>
        <Button
          type="button"
          variant="ghost"
          size="sm"
          voice="sentence"
          class="u-touch"
          @click="end"
        >
          <CalendarCheck class="size-4" />
          {{ $t('Užbaigti') }}
        </Button>
      </div>

      <div
        v-else-if="removal"
        class="flex flex-wrap items-center gap-x-3 gap-y-1 sm:shrink-0"
        data-testid="holder-ending"
      >
        <Label :for="`remove-end-${user.id}`" class="text-xs text-muted-foreground">{{
          $t('Paskutinė diena')
        }}</Label>
        <div class="flex items-center gap-1">
          <DatePicker
            :id="`remove-end-${user.id}`"
            class="w-40"
            size="sm"
            :model-value="removal.endDate"
            :locale
            @update:model-value="
              (date) => wizard.updateUserChange(user.id, { endDate: toIsoDay(date) ?? null })
            "
          />
          <Button
            v-if="!successor"
            type="button"
            variant="ghost"
            size="icon"
            class="size-9 shrink-0 u-touch"
            :aria-label="$t('Palikti pareigose')"
            :title="$t('Palikti pareigose')"
            @click="wizard.removeUserChange(user.id)"
          >
            <Undo2 class="size-4" />
          </Button>
        </div>
      </div>
    </div>

    <p v-if="withdraws" class="text-xs text-muted-foreground">
      {{ $t('Laikotarpis dar neprasidėjęs, todėl bus atšauktas.') }}
    </p>

    <div v-if="successor" class="u-inset border border-border" data-testid="holder-successor">
      <AddedPersonCard :key="successor.userId" :change="successor" :outgoing-id="user.id" />
    </div>

    <div
      v-else-if="choosing && !wizard.hasHolderChange(user.id)"
      class="u-inset border border-border p-3"
      data-testid="holder-handover"
    >
      <PersonPicker :label="$t('Kas perima?')" :taken-ids :added @pick="handOver" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ArrowRightLeft, CalendarCheck, Undo2 } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed, inject, ref } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { DatePicker } from '@/Components/ui/date-picker';
import { Label } from '@/Components/ui/label';
import type { TermNote, useDutyUserWizard, UserChange } from '@/Composables/useDutyUserWizard';
import { formatDate, todayIso, toIsoDay } from '@/Utils/dateTime';

import AddedPersonCard from './AddedPersonCard.vue';
import PersonPicker, { type PickedPerson } from './PersonPicker.vue';
import { studyDetailsSummary } from './studyDetailsSummary';
import { DUTY_WIZARD_CONTEXT } from './wizardContext';

const props = defineProps<{
  user: Pick<App.Entities.User, 'id' | 'name' | 'email' | 'profile_photo_path'>;
  selecting?: boolean;
  selected?: boolean;
}>();

const emit = defineEmits<{ 'update:selected': [value: boolean] }>();

const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const { isCuratorDuty, programs } = inject(DUTY_WIZARD_CONTEXT)!;

const page = usePage();
const locale = computed(() => page.props.app?.locale);
const chipClass =
  'rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium text-muted-foreground';
const choosing = ref(false);

const term = computed(() => wizard.holderTerm(props.user.id));
const facts = computed(() => wizard.holderFacts.value.get(props.user.id));
const exOfficio = computed(() => Boolean(facts.value?.exOfficioOnly));
const readOnly = computed(() => Boolean(facts.value?.readOnly));
const isUpcoming = computed(() =>
  Boolean(facts.value?.startDate && facts.value.startDate > todayIso()),
);

const changes = computed(() => wizard.state.userChanges);
const removal = computed(() =>
  changes.value.find((change) => change.userId === props.user.id && change.action === 'remove'),
);
const successor = computed(() =>
  (changes.value as UserChange[]).find((change) => change.replacesUserIds?.includes(props.user.id)),
);
/** Other kuratoriai may take the duties on too, unless they are leaving or not this user's to change. */
const takenIds = computed(() =>
  wizard.currentUsers.value
    .map((user) => user.id)
    .filter((id) => id === props.user.id || !wizard.canContinue(id)),
);
const takesOver = computed(() =>
  (changes.value as UserChange[]).find(
    (change) => change.userId === props.user.id && change.continues,
  ),
);
const takenFrom = computed(() =>
  wizard.currentUsers.value
    .filter((user) => takesOver.value?.replacesUserIds?.includes(user.id))
    .map((user) => user.name)
    .join(', '),
);
const added = computed(() =>
  (changes.value as UserChange[])
    .filter((change) => change.action === 'add' && !change.nextTerm)
    .map(
      (change) =>
        ({
          id: change.userId,
          name: change.userName,
          email: change.userEmail ?? '',
          profile_photo_path: change.userPhoto ?? null,
        }) as App.Entities.User,
    ),
);
const withdraws = computed(() =>
  Boolean(
    removal.value?.endDate &&
    term.value &&
    removal.value.endDate < term.value.start_date.slice(0, 10),
  ),
);

const period = computed(() => {
  if (!term.value?.start_date) return '';
  const lastDay = removal.value?.endDate ?? term.value.end_date;
  if (isUpcoming.value)
    return (
      $t('Pradės :date', { date: formatDate(term.value.start_date) }) +
      (lastDay ? ` – ${formatDate(lastDay)}` : '')
    );

  return `${formatDate(term.value.start_date)} – ${lastDay ? formatDate(lastDay) : $t('Be pabaigos datos')}`;
});
const scope = computed(() => {
  const terms = wizard.allowsConcurrentTerms.value
    ? wizard.holderTerms(props.user.id)
    : term.value
      ? [term.value]
      : [];
  const known = [...terms.flatMap((row) => row.study_programs ?? []), ...programs.value];

  return terms
    .map((row) => studyDetailsSummary(wizard.detailsOfTerm(row), known).join(' · '))
    .filter(Boolean)
    .join('; ');
});

const inLocale = (text?: TermNote | null) => {
  if (!text) return '';
  return getActiveLanguage() === 'en' ? text.en || text.lt : text.lt || text.en;
};
const description = computed(() => {
  const html = inLocale(term.value?.description);

  return html
    ? (new DOMParser().parseFromString(html, 'text/html').body.textContent ?? '').trim()
    : '';
});

const end = () => {
  choosing.value = false;
  wizard.addUserToRemove(props.user, todayIso());
};

const handOver = (person: PickedPerson) => {
  if (person.created) wizard.addNewUserToCreate(person.created);
  wizard.handOver(props.user.id, person.user, {
    isNewUser: Boolean(person.created),
    photo: person.photo,
  });
  choosing.value = false;
};
</script>
