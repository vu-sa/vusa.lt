<template>
  <div class="@container space-y-4 px-3 py-3 sm:px-4" data-slot="wizard-added" :data-user="change.userId">
    <div class="flex items-start gap-3">
      <UserAvatar :user="{ name: change.userName, profile_photo_path: change.photo?.thumb ?? change.userPhoto, profile_photo_focal_point: change.photo?.focal_point }" :size="40" class="shrink-0" />
      <div class="min-w-0 flex-1 text-xs text-muted-foreground">
        <p class="flex flex-wrap items-center gap-2">
          <span class="text-sm font-semibold break-words text-foreground">{{ change.userName }}</span>
          <span v-if="change.isNewUser" class="border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium">{{ $t('Naujas narys') }}</span>
        </p>
        <p v-if="change.userEmail" class="break-all">
          {{ change.userEmail }}
        </p>
        <p v-if="outgoingName" class="mt-0.5 inline-flex items-center gap-1 text-foreground" data-testid="added-replaces">
          <ArrowRightLeft class="size-3.5 shrink-0" aria-hidden="true" />
          {{ $t('Perima iš: :name', { name: outgoingName }) }}
        </p>
      </div>
      <Button type="button" variant="ghost" size="icon" class="u-touch size-9 shrink-0" :aria-label="$t('Atšaukti pridėjimą')" @click="wizard.removeUserChange(change.userId)">
        <X class="size-4" />
      </Button>
    </div>

    <WizardDateFields
      :id-prefix="change.userId"
      :start-date="change.startDate"
      :end-date="change.endDate"
      :invalid="hasDateError || !change.startDate"
      @update:start-date="startDate => wizard.updateUserChange(change.userId, { startDate })"
      @update:end-date="endDate => wizard.updateUserChange(change.userId, { endDate })"
    />
    <p v-if="hasDateError" class="flex items-center gap-1 text-xs text-destructive">
      <TriangleAlert class="size-3.5" aria-hidden="true" />
      {{ $t('Pabaigos data negali būti ankstesnė nei pradžios data') }}
    </p>

    <StudyDetailsFields
      v-if="isCuratorDuty || change.details"
      :details="change.details ?? emptyStudyDetails()"
      :held="heldPrograms"
      @change="patch => wizard.updateUserChange(change.userId, { details: { ...(change.details ?? emptyStudyDetails()), ...patch } })"
    />

    <div v-if="photoOpen" class="max-w-56 space-y-1.5" data-testid="added-photo">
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
    <Button v-else type="button" variant="outline" size="sm" voice="sentence" class="u-touch" @click="photoOpen = true">
      <ImagePlus class="size-4" />
      {{ change.photo ? $t('Keisti nuotrauką') : $t('Pridėti nuotrauką') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ArrowRightLeft, ImagePlus, TriangleAlert, X } from '@lucide/vue';
import { computed, inject, ref } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import { Button } from '@/Components/ui/button';
import { emptyStudyDetails, type useDutyUserWizard, type UserChange } from '@/Composables/useDutyUserWizard';

import StudyDetailsFields from './StudyDetailsFields.vue';
import { DUTY_WIZARD_CONTEXT } from './wizardContext';
import WizardDateFields from './WizardDateFields.vue';

const props = defineProps<{ change: UserChange }>();

const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const { isCuratorDuty } = inject(DUTY_WIZARD_CONTEXT)!;

const photoOpen = ref(false);
const outgoingName = computed(() => wizard.currentUsers.value.find(user => user.id === props.change.replacesUserId)?.name);
const heldPrograms = computed(() => (props.change.replacesUserId ? wizard.holderTerm(props.change.replacesUserId)?.study_programs : undefined));
const hasDateError = computed(() => Boolean(props.change.startDate && props.change.endDate && props.change.endDate < props.change.startDate));
</script>
