<template>
  <div
    ref="card"
    class="@container/dates px-3 py-2.5 sm:px-4"
    data-slot="wizard-added"
    :data-user="change.userId"
  >
    <div class="flex flex-wrap items-center gap-x-3 @min-[28rem]:flex-nowrap">
      <ArrowRight
        v-if="outgoingName"
        class="size-4 shrink-0 text-muted-foreground"
        :aria-label="$t('Perima iš: :name', { name: outgoingName })"
        role="img"
        data-testid="added-replaces"
      />
      <UserAvatar
        :user="{
          name: change.userName,
          profile_photo_path: change.photo?.thumb ?? change.userPhoto,
          profile_photo_focal_point: change.photo?.focal_point,
        }"
        :size="32"
        class="shrink-0"
      />
      <div class="min-w-0 flex-1 basis-32 text-xs text-muted-foreground">
        <p class="flex flex-wrap items-center gap-x-2">
          <span class="text-sm font-semibold break-words text-foreground">{{
            change.userName
          }}</span>
          <span v-if="change.isNewUser">{{ entityText('new', 'user') }}</span>
          <span v-else-if="change.nextTerm">{{ $t('Kitas laikotarpis') }}</span>
        </p>
        <p v-if="othersReplaced" data-testid="added-also">
          {{ $t('Perima ir: :names', { names: othersReplaced }) }}
        </p>
        <p v-if="isMain" data-testid="added-summary">
          {{ summary
          }}<template v-if="missingProgramme">
            · <span class="text-status-attention">{{ $t('Studijų programa nenurodyta') }}</span>
          </template>
        </p>
      </div>
      <Button
        v-if="isMain"
        type="button"
        variant="ghost"
        size="sm"
        voice="sentence"
        class="order-last shrink-0 u-touch @min-[28rem]:order-none"
        :aria-expanded="open"
        :aria-controls="`${uid}-details`"
        @click="open = !open"
      >
        {{ open ? $t('Suskleisti') : $t('Patikslinti') }}
        <ChevronDown
          :class="['size-4 transition-transform', open && 'rotate-180']"
          aria-hidden="true"
        />
      </Button>
      <Button
        type="button"
        variant="ghost"
        size="icon"
        class="size-9 shrink-0 u-touch"
        :aria-label="outgoingName ? $t('Atšaukti perdavimą') : $t('Atšaukti pridėjimą')"
        @click="undo"
      >
        <X class="size-4" />
      </Button>
    </div>

    <p v-if="hasDateError && isMain" class="mt-1 flex items-center gap-1 text-xs text-destructive">
      <TriangleAlert class="size-3.5" aria-hidden="true" />
      {{ $t('Pabaigos data negali būti ankstesnė nei pradžios data') }}
    </p>
    <p
      v-if="hasDuplicateScope && isMain"
      class="mt-1 flex items-center gap-1 text-xs text-destructive"
      data-testid="added-duplicate-scope"
    >
      <TriangleAlert class="size-3.5 shrink-0" aria-hidden="true" />
      {{ $t('dutiables.assign.duplicate_scope') }}
    </p>

    <div
      v-if="open && isMain"
      :id="`${uid}-details`"
      class="space-y-4 pt-3 pb-1"
      data-testid="added-details"
    >
      <StudyDetailsFields
        v-if="showsStudy"
        :details="change.details ?? emptyStudyDetails()"
        :held="heldPrograms"
        :locked="wizard.takenOver(change)"
        @change="
          (patch) =>
            wizard.updateUserChange(changeKey, {
              details: { ...(change.details ?? emptyStudyDetails()), ...patch },
            })
        "
      />
      <WizardDateFields
        v-if="!change.continues"
        :id-prefix="changeKey"
        :start-date="change.startDate"
        :end-date="change.endDate"
        :invalid="hasDateError || !change.startDate"
        @update:start-date="(startDate) => wizard.updateUserChange(changeKey, { startDate })"
        @update:end-date="(endDate) => wizard.updateUserChange(changeKey, { endDate })"
      />
      <div v-if="!change.continues" class="max-w-56 space-y-1.5" data-testid="added-photo">
        <p class="text-sm leading-none font-medium">
          {{ $t('Nuotrauka') }}
        </p>
        <PersonPhotoField
          :image="change.photo ?? null"
          :user-id="change.isNewUser ? null : change.userId"
          :clear-label="change.isNewUser ? undefined : $t('person_photos.use_profile')"
          @update:image="(photo) => wizard.updateUserChange(changeKey, { photo })"
        />
        <p class="text-xs text-muted-foreground">
          {{
            change.isNewUser
              ? $t('Taps nario profilio nuotrauka, matoma vusa.lt.')
              : $t('Rodoma vusa.lt prie šių pareigų vietoj profilio nuotraukos.')
          }}
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ArrowRight, ChevronDown, TriangleAlert, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, inject, ref, useId, useTemplateRef, watch } from 'vue';

import PersonPhotoField from '@/Components/AdminForms/PersonPhotoField.vue';
import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { Button } from '@/Components/ui/button';
import {
  emptyStudyDetails,
  type useDutyUserWizard,
  type UserChange,
} from '@/Composables/useDutyUserWizard';
import { formatDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

import StudyDetailsFields from './StudyDetailsFields.vue';
import { studyDetailsSummary } from './studyDetailsSummary';
import { DUTY_WIZARD_CONTEXT } from './wizardContext';
import WizardDateFields from './WizardDateFields.vue';

const props = defineProps<{
  change: UserChange;
  /** The holder under whom this is shown; none for someone added on their own. */
  outgoingId?: string;
}>();

const uid = useId();
const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const { isCuratorDuty, programs } = inject(DUTY_WIZARD_CONTEXT)!;

const nameOf = (userId?: string) =>
  wizard.currentUsers.value.find((user) => user.id === userId)?.name;
const replaced = computed(() => props.change.replacesUserIds ?? []);
const outgoingName = computed(() => nameOf(props.outgoingId));
const othersReplaced = computed(() =>
  replaced.value
    .filter((id) => id !== props.outgoingId)
    .map(nameOf)
    .join(', '),
);
/** One term is edited in one place: under the first person they replace. */
const isMain = computed(() => !props.outgoingId || replaced.value[0] === props.outgoingId);
const heldPrograms = computed(() =>
  [...(props.change.continues ? [props.change.userId] : []), ...replaced.value].flatMap(
    (id) => wizard.holderTerm(id)?.study_programs ?? [],
  ),
);
const changeKey = computed(() => props.change.id ?? props.change.userId);
const undo = () =>
  props.outgoingId
    ? wizard.undoHandover(props.outgoingId)
    : wizard.removeUserChange(changeKey.value);
const hasScope = computed(() =>
  Boolean(
    props.change.details?.studyProgramIds.length || props.change.details?.studyDegrees.length,
  ),
);
const showsStudy = computed(
  () => isCuratorDuty.value || wizard.allowsConcurrentTerms.value || hasScope.value,
);
const missingProgramme = computed(() => isCuratorDuty.value && !hasScope.value);
const hasDuplicateScope = computed(() => wizard.duplicateScopeIds.value.has(changeKey.value));
const hasDateError = computed(() =>
  Boolean(
    props.change.startDate && props.change.endDate && props.change.endDate < props.change.startDate,
  ),
);

// Opens by itself while a programme or distinct note is still to be chosen.
const open = ref(missingProgramme.value || Boolean(props.change.concurrent));
const card = useTemplateRef<HTMLElement>('card');
watch(wizard.openedPerson, (opened) => {
  if (
    (opened?.userId !== changeKey.value && opened?.userId !== props.change.userId) ||
    !isMain.value
  )
    return;
  open.value = true;
  card.value?.scrollIntoView?.({ block: 'center', behavior: 'smooth' });
});

const summary = computed(() =>
  [
    props.change.continues
      ? $t('Papildomas dabartinis laikotarpis')
      : `${formatDate(props.change.startDate ?? '')} – ${props.change.endDate ? formatDate(props.change.endDate) : $t('Be pabaigos datos')}`,
    ...(props.change.details
      ? studyDetailsSummary(props.change.details, [...programs.value, ...heldPrograms.value])
      : []),
  ].join(' · '),
);
</script>
