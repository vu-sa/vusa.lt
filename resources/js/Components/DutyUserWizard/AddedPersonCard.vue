<template>
  <div class="@container px-3 py-2.5 sm:px-4" data-slot="wizard-added" :data-user="change.userId">
    <div class="flex flex-wrap items-center gap-x-3 @min-[28rem]:flex-nowrap">
      <ArrowRight v-if="outgoingName" class="size-4 shrink-0 text-muted-foreground" :aria-label="$t('Perima iš: :name', { name: outgoingName })" role="img" data-testid="added-replaces" />
      <UserAvatar :user="{ name: change.userName, profile_photo_path: change.photo?.thumb ?? change.userPhoto, profile_photo_focal_point: change.photo?.focal_point }" :size="32" class="shrink-0" />
      <div class="min-w-0 flex-1 basis-32 text-xs text-muted-foreground">
        <p class="flex flex-wrap items-center gap-x-2">
          <span class="text-sm font-semibold break-words text-foreground">{{ change.userName }}</span>
          <span v-if="change.isNewUser">{{ $t('Naujas narys') }}</span>
        </p>
        <p data-testid="added-summary">
          {{ summary }}<template v-if="missingProgramme">
            · <span class="text-status-attention">{{ $t('Studijų programa nenurodyta') }}</span>
          </template>
        </p>
      </div>
      <Button type="button" variant="ghost" size="sm" voice="sentence" class="u-touch order-last shrink-0 @min-[28rem]:order-none" :aria-expanded="open" :aria-controls="`${uid}-details`" @click="open = !open">
        {{ open ? $t('Suskleisti') : $t('Patikslinti') }}
        <ChevronDown :class="['size-4 transition-transform', open && 'rotate-180']" aria-hidden="true" />
      </Button>
      <Button type="button" variant="ghost" size="icon" class="u-touch size-9 shrink-0" :aria-label="outgoingName ? $t('Atšaukti perdavimą') : $t('Atšaukti pridėjimą')" @click="wizard.removeUserChange(change.userId)">
        <X class="size-4" />
      </Button>
    </div>

    <p v-if="hasDateError" class="mt-1 flex items-center gap-1 text-xs text-destructive">
      <TriangleAlert class="size-3.5" aria-hidden="true" />
      {{ $t('Pabaigos data negali būti ankstesnė nei pradžios data') }}
    </p>

    <div v-if="open" :id="`${uid}-details`" class="space-y-4 pt-3 pb-1" data-testid="added-details">
      <StudyDetailsFields
        v-if="showsStudy"
        :details="change.details ?? emptyStudyDetails()"
        :held="heldPrograms"
        @change="patch => wizard.updateUserChange(change.userId, { details: { ...(change.details ?? emptyStudyDetails()), ...patch } })"
      />
      <WizardDateFields
        :id-prefix="change.userId"
        :start-date="change.startDate"
        :end-date="change.endDate"
        :invalid="hasDateError || !change.startDate"
        @update:start-date="startDate => wizard.updateUserChange(change.userId, { startDate })"
        @update:end-date="endDate => wizard.updateUserChange(change.userId, { endDate })"
      />
      <div v-if="outgoingRemoval" class="max-w-56 space-y-1">
        <Label :for="`${uid}-outgoing`" class="text-xs text-muted-foreground">{{ $t(':name paskutinė diena', { name: outgoingName ?? '' }) }}</Label>
        <DatePicker
          :id="`${uid}-outgoing`"
          size="sm"
          :model-value="outgoingRemoval.endDate"
          :locale
          @update:model-value="date => wizard.updateUserChange(outgoingRemoval!.userId, { endDate: date?.toISOString().slice(0, 10) ?? null })"
        />
      </div>
      <div class="max-w-56 space-y-1.5" data-testid="added-photo">
        <p class="text-sm leading-none font-medium">
          {{ $t('Nuotrauka') }}
        </p>
        <ImageUpload
          :image="change.photo ?? null"
          mode="media"
          cropper
          focal-point
          preview-aspect="4/3"
          full-width
          @update:image="photo => wizard.updateUserChange(change.userId, { photo })"
        />
        <p class="text-xs text-muted-foreground">
          {{ change.isNewUser
            ? $t('Taps nario profilio nuotrauka, matoma vusa.lt.')
            : $t('Rodoma vusa.lt prie šių pareigų vietoj profilio nuotraukos.') }}
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ArrowRight, ChevronDown, TriangleAlert, X } from '@lucide/vue';
import { computed, inject, ref, useId } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import { Button } from '@/Components/ui/button';
import { DatePicker } from '@/Components/ui/date-picker';
import { Label } from '@/Components/ui/label';
import { emptyStudyDetails, type useDutyUserWizard, type UserChange } from '@/Composables/useDutyUserWizard';
import { formatDate } from '@/Utils/dateTime';

import StudyDetailsFields from './StudyDetailsFields.vue';
import { studyDetailsSummary } from './studyDetailsSummary';
import { DUTY_WIZARD_CONTEXT } from './wizardContext';
import WizardDateFields from './WizardDateFields.vue';

const props = defineProps<{ change: UserChange }>();

const uid = useId();
const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const { isCuratorDuty, programs } = inject(DUTY_WIZARD_CONTEXT)!;

const outgoingName = computed(() => wizard.currentUsers.value.find(user => user.id === props.change.replacesUserId)?.name);
const outgoingRemoval = computed(() => (wizard.state.userChanges as UserChange[]).find(change => change.action === 'remove' && change.userId === props.change.replacesUserId));
const locale = computed(() => usePage().props.app?.locale);
const heldPrograms = computed(() => (props.change.replacesUserId ? wizard.holderTerm(props.change.replacesUserId)?.study_programs : undefined));
const hasScope = computed(() => Boolean(props.change.details?.studyProgramIds.length || props.change.details?.studyDegrees.length));
const showsStudy = computed(() => isCuratorDuty.value || hasScope.value);
const missingProgramme = computed(() => isCuratorDuty.value && !hasScope.value);
const hasDateError = computed(() => Boolean(props.change.startDate && props.change.endDate && props.change.endDate < props.change.startDate));

// A successor inherits everything; someone added on their own still needs a programme.
const open = ref(isCuratorDuty.value && !props.change.replacesUserId && !hasScope.value);

const summary = computed(() => [
  `${formatDate(props.change.startDate ?? '')} – ${props.change.endDate ? formatDate(props.change.endDate) : $t('Be pabaigos datos')}`,
  ...(props.change.details ? studyDetailsSummary(props.change.details, [...programs.value, ...(heldPrograms.value ?? [])]) : []),
].join(' · '));
</script>
