<template>
  <div
    v-if="isLoadingStepData"
    class="flex flex-col items-center justify-center gap-3 py-12"
    role="status"
  >
    <Loader2 class="size-6 text-muted-foreground motion-safe:animate-spin" aria-hidden="true" />
    <p class="text-sm text-muted-foreground">
      {{ $t('Kraunami duomenys...') }}
    </p>
  </div>

  <div v-else class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="text-base font-semibold text-foreground">
          <InflectedDutyName v-if="wizard.state.duty" :name="wizard.state.duty.name" />
        </p>
        <p class="text-xs text-muted-foreground">
          {{ wizard.state.institution?.name }}
          <template v-if="wizard.state.duty?.places_to_occupy != null">
            · {{ $t('Vietų skaičius') }}:
            <span data-testid="wizard-seat-count">{{ wizard.state.duty.places_to_occupy }}</span>
          </template>
          <template v-if="wizard.quota.value">
            · {{ $t('forms.fields.tenant_quota') }}: {{ tenantQuota ?? '∞' }}
          </template>
        </p>
      </div>
      <Button
        v-if="canChangeDuty"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        class="u-touch"
        @click="goBack"
      >
        <PenLine class="size-4" />
        {{ $t('common.change') }}
      </Button>
    </div>

    <div
      class="@container/dates rounded-md border border-border px-3 py-2 sm:px-4"
      data-testid="wizard-shared-dates"
    >
      <div class="flex flex-wrap items-center justify-between gap-x-3">
        <p class="text-sm text-foreground">
          <span class="text-muted-foreground">{{ $t('Nauji nariai eis pareigas') }}:</span>
          {{ formatDate(wizard.state.sharedDates.startDate) }} –
          {{
            wizard.state.sharedDates.endDate
              ? formatDate(wizard.state.sharedDates.endDate)
              : $t('Be pabaigos datos')
          }}
        </p>
        <Button
          type="button"
          variant="ghost"
          size="sm"
          voice="sentence"
          class="u-touch"
          :aria-expanded="editingDates"
          @click="editingDates = !editingDates"
        >
          {{ editingDates ? $t('Gerai') : $t('Keisti datas') }}
        </Button>
      </div>
      <p v-if="startMeeting" class="pb-2 text-xs text-muted-foreground" data-testid="start-meeting">
        {{
          $t('cadences.begins_with', {
            meeting: startMeeting.title,
            date: wizard.state.sharedDates.startDate,
          })
        }}
      </p>
      <WizardDateFields
        v-if="editingDates"
        class="pt-1 pb-2"
        id-prefix="all"
        :start-date="wizard.state.sharedDates.startDate"
        :end-date="wizard.state.sharedDates.endDate"
        @update:start-date="(startDate) => wizard.setSharedDates({ startDate })"
        @update:end-date="(endDate) => wizard.setSharedDates({ endDate })"
      />
    </div>

    <section class="space-y-3" :aria-labelledby="`${uid}-current`">
      <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <h3
          :id="`${uid}-current`"
          class="flex items-center gap-2 text-sm font-semibold text-foreground"
        >
          {{ $t('Dabartiniai nariai') }}
          <span :class="countClass">{{ currentUsers.length }}</span>
        </h3>
        <SectionHeaderAction
          v-if="endable.length > 1"
          tone="muted"
          :icon="selecting ? X : ListChecks"
          @click="toggleSelecting"
        >
          {{ selecting ? $t('Baigti žymėjimą') : $t('Pažymėti kelis') }}
        </SectionHeaderAction>
      </div>

      <p
        v-if="isCuratorDuty && currentUsers.length && !wizard.quota.value && wizard.state.duty"
        class="text-xs text-muted-foreground"
      >
        {{ $t('Dabartinių narių programas ir pastabas keisk') }}
        <Link :href="route('duties.show', wizard.state.duty.id)" class="text-foreground u-link">
          {{ $t('pareigybės puslapyje') }} </Link
        >.
      </p>

      <div
        v-if="selecting"
        class="flex flex-wrap items-end gap-3 u-inset border border-border p-3"
        data-testid="wizard-bulk-end"
      >
        <Button
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          class="u-touch"
          @click="toggleAll"
        >
          {{ allSelected ? $t('Nuimti visus') : $t('Pažymėti visus') }}
        </Button>
        <div class="w-44 space-y-1">
          <Label :for="`${uid}-bulk-end`" class="text-xs text-muted-foreground">{{
            $t('Paskutinė diena')
          }}</Label>
          <DatePicker
            :id="`${uid}-bulk-end`"
            size="sm"
            :model-value="bulkEnd"
            :locale
            @update:model-value="(date) => (bulkEnd = toIsoDay(date) ?? bulkEnd)"
          />
        </div>
        <Button
          type="button"
          size="sm"
          voice="sentence"
          class="u-touch"
          :disabled="selectedIds.length === 0"
          @click="endSelected"
        >
          <CalendarCheck class="size-4" />
          {{ $t('Užbaigti pažymėtus (:count)', { count: String(selectedIds.length) }) }}
        </Button>
      </div>

      <SearchField
        v-if="currentUsers.length > FILTER_FROM"
        v-model="holderFilter"
        :placeholder="$t('Rasti sąraše')"
        data-testid="wizard-holder-filter"
      />

      <CollectionRowList
        v-if="shownHolders.length"
        :items="shownHolders"
        :item-key="(user) => user.id"
        :row-hover="() => false"
        frame="box"
      >
        <template #default="{ item: user }">
          <CurrentHolderRow
            :user
            :selecting
            :selected="selectedIds.includes(user.id)"
            @update:selected="(value) => setSelected(user.id, value)"
          />
        </template>
      </CollectionRowList>
      <EmptyState
        v-else
        compact
        :title="currentUsers.length ? $t('common.nothing_found') : $t('Ši pareigybė neturi narių')"
      />
    </section>

    <section class="space-y-3" :aria-label="$t('Nauji nariai')">
      <div
        v-if="quotaReached"
        role="status"
        class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-md border border-status-attention-border bg-status-attention-surface p-3 text-sm text-status-attention"
      >
        <p class="flex min-w-0 items-start gap-1.5">
          <TriangleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
          <span>
            {{ $t('Pasirinktomis datomis padalinio kvota užimta.') }}
            <template v-if="wizard.seatFreeFrom.value">
              {{ $t('Vieta atsilaisvina :date.', { date: formatDate(wizard.seatFreeFrom.value) }) }}
            </template>
          </span>
        </p>
        <Button
          v-if="wizard.seatFreeFrom.value"
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          class="u-touch"
          data-testid="wizard-use-free-date"
          @click="bookFromFreeDate"
        >
          <CalendarCheck class="size-4" />
          {{ $t('Skirti nuo šios dienos') }}
        </Button>
      </div>
      <p v-if="wizard.quotaExceeded.value" class="text-sm text-destructive" role="alert">
        {{ $t('dutiables.assign.quota_exceeded', { quota: String(tenantQuota) }) }}
      </p>

      <h3
        v-if="addedAlone.length"
        class="flex items-center gap-2 text-sm font-semibold text-foreground"
      >
        {{ $t('Nauji nariai') }}
        <span :class="countClass">{{ addedAlone.length }}</span>
      </h3>

      <CollectionRowList
        v-if="addedAlone.length"
        :items="addedAlone"
        :item-key="(change) => change.id ?? change.userId"
        :row-hover="() => false"
        frame="box"
      >
        <template #default="{ item: change }">
          <AddedPersonCard :change />
        </template>
      </CollectionRowList>

      <template v-if="!quotaReached">
        <div
          v-if="adding || !currentUsers.length"
          class="u-inset border border-border p-3"
          data-testid="wizard-add-person"
        >
          <PersonPicker :label="entityText('add', 'user')" :taken-ids @pick="addPerson" />
        </div>
        <FillActionButton
          v-else
          :icon="UserPlus"
          :label="entityText('add', 'user')"
          @click="adding = true"
        />
      </template>
    </section>

    <p v-if="wizard.hasChanges.value" class="text-sm text-muted-foreground" role="status">
      {{ $t('Narių po pakeitimų:') }}
      <strong class="text-foreground">{{ wizard.projectedUserCount.value }}</strong>
    </p>
  </div>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
  CalendarCheck,
  ListChecks,
  Loader2,
  PenLine,
  TriangleAlert,
  UserPlus,
  X,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, inject, ref, useId, watch } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import SectionHeaderAction from '@/Components/Patterns/SectionHeaderAction.vue';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Button } from '@/Components/ui/button';
import { DatePicker } from '@/Components/ui/date-picker';
import { Label } from '@/Components/ui/label';
import { cadenceStartFor, useDutyCadences } from '@/Composables/useDutyCadences';
import {
  emptyStudyDetails,
  type useDutyUserWizard,
  type UserChange,
} from '@/Composables/useDutyUserWizard';
import { formatDate, todayIso, toIsoDay } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

import AddedPersonCard from './AddedPersonCard.vue';
import CurrentHolderRow from './CurrentHolderRow.vue';
import PersonPicker, { type PickedPerson } from './PersonPicker.vue';
import { DUTY_WIZARD_CONTEXT } from './wizardContext';
import WizardDateFields from './WizardDateFields.vue';

const FILTER_FROM = 12;

const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const { isCuratorDuty, canChangeDuty, goBack } = inject(DUTY_WIZARD_CONTEXT)!;
const { currentUsers, quotaReached } = wizard;

const uid = useId();
const page = usePage();
const locale = computed(() => page.props.app?.locale);
const countClass =
  'rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium text-muted-foreground';

const { cadences, loading: isLoadingStepData } = useDutyCadences(
  () => wizard.state.duty?.id ?? null,
);

const currentCadence = computed(() => cadences.value.find((cadence) => cadence.is_current));
/** The meeting the suggested start comes from, until the dates are changed. */
const startMeeting = computed(() =>
  currentCadence.value?.start_date === wizard.state.sharedDates.startDate
    ? currentCadence.value.start_meeting
    : null,
);

watch(cadences, (list) => {
  if (!wizard.state.duty?.id) {
    return;
  }

  wizard.setCadences(list);
  const start = currentCadence.value && cadenceStartFor(currentCadence.value, todayIso());
  if (start && !wizard.state.sharedDates.startDateEdited) {
    wizard.setSharedDates({ startDate: start });
  }
});

const tenantQuota = computed(() => wizard.quota.value?.limit ?? null);
const usersToAdd = computed(() =>
  (wizard.state.userChanges as UserChange[]).filter((change) => change.action === 'add'),
);
const takenIds = computed(() =>
  wizard.allowsConcurrentTerms.value
    ? []
    : currentUsers.value.filter((user) => !wizard.canBookNextTerm(user.id)).map((user) => user.id),
);

/** A successor is shown with the person they replace. */
const addedAlone = computed(() =>
  usersToAdd.value.filter((change) => !change.replacesUserIds?.length),
);
const adding = ref(false);
const editingDates = ref(false);

const bookFromFreeDate = () => {
  if (!wizard.seatFreeFrom.value) return;
  wizard.setSharedDates({ startDate: wizard.seatFreeFrom.value });
  adding.value = true;
};

const holderFilter = ref('');
const shownHolders = computed(() => {
  const query = holderFilter.value.trim().toLocaleLowerCase('lt');

  return currentUsers.value
    .filter((user) => !query || user.name.toLocaleLowerCase('lt').includes(query))
    .sort((a, b) => a.name.localeCompare(b.name, 'lt'));
});

const selecting = ref(false);
const selectedIds = ref<string[]>([]);
const bulkEnd = ref(todayIso());
const isEndable = (userId: string) =>
  !wizard.holderFacts.value.get(userId)?.readOnly && !wizard.hasHolderChange(userId);
const endable = computed(() => shownHolders.value.filter((user) => isEndable(user.id)));
const allSelected = computed(
  () =>
    endable.value.length > 0 && endable.value.every((user) => selectedIds.value.includes(user.id)),
);

const setSelected = (userId: string, value: boolean) => {
  selectedIds.value = [
    ...selectedIds.value.filter((id) => id !== userId),
    ...(value ? [userId] : []),
  ];
};
const toggleSelecting = () => {
  selecting.value = !selecting.value;
  selectedIds.value = [];
};
const toggleAll = () => {
  selectedIds.value = allSelected.value ? [] : endable.value.map((user) => user.id);
};
const endSelected = () => {
  for (const user of currentUsers.value) {
    if (selectedIds.value.includes(user.id)) wizard.addUserToRemove(user, bulkEnd.value);
  }
  toggleSelecting();
};

const addPerson = (person: PickedPerson) => {
  if (
    !wizard.allowsConcurrentTerms.value &&
    usersToAdd.value.some((change) => change.userId === person.user.id)
  ) {
    adding.value = false;
    wizard.openPerson(person.user.id);
    return;
  }
  if (person.created) wizard.addNewUserToCreate(person.created);
  wizard.addUserToAdd(person.user, {
    isNewUser: Boolean(person.created),
    photo: person.photo,
    details:
      isCuratorDuty.value || wizard.allowsConcurrentTerms.value ? emptyStudyDetails() : undefined,
  });
  adding.value = false;
};
</script>
