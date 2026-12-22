<template>
  <div class="space-y-6">
    <dl class="grid gap-x-6 gap-y-3 rounded-md border border-border p-3 sm:grid-cols-3 sm:p-4">
      <div class="min-w-0">
        <dt class="text-xs text-muted-foreground">
          {{ $t('Institucija') }}
        </dt>
        <dd class="text-sm font-semibold text-foreground">
          {{ wizard.state.institution?.name }}
        </dd>
      </div>
      <div class="min-w-0">
        <dt class="text-xs text-muted-foreground">
          {{ $t('Pareigybė') }}
        </dt>
        <dd class="text-sm font-semibold text-foreground">
          <InflectedDutyName v-if="wizard.state.duty" :name="wizard.state.duty.name" />
        </dd>
      </div>
      <div>
        <dt class="text-xs text-muted-foreground">
          {{ $t('Nariai') }}
        </dt>
        <dd class="text-sm font-semibold text-foreground">
          {{ currentCount }} <ArrowRight class="mx-0.5 inline size-3" aria-hidden="true" /> {{ wizard.projectedUserCount.value }}
        </dd>
      </div>
    </dl>

    <section v-for="group in groups" :key="group.key" class="space-y-2" :data-testid="`review-${group.key}`">
      <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
        <component :is="group.icon" class="size-4 text-muted-foreground" aria-hidden="true" />
        {{ group.title }}
        <span class="border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium text-muted-foreground">{{ group.changes.length }}</span>
      </h3>
      <CollectionRowList :items="group.changes" :item-key="change => change.userId" :row-hover="() => false" frame="box">
        <template #default="{ item: change }">
          <div class="flex items-start gap-3 px-3 py-3 sm:px-4">
            <UserAvatar :user="{ name: change.userName, profile_photo_path: change.photo?.thumb ?? change.userPhoto, profile_photo_focal_point: change.photo?.focal_point }" :size="40" class="shrink-0" />
            <div class="min-w-0 space-y-0.5 text-xs text-muted-foreground">
              <p class="text-sm font-semibold break-words text-foreground">
                <template v-if="group.key === 'handovers'">
                  {{ nameOf(change.replacesUserId) }}
                  <ArrowRight class="mx-0.5 inline size-3.5" aria-hidden="true" />
                </template>
                {{ change.userName }}
                <span v-if="change.isNewUser" class="ml-1 border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium text-muted-foreground">{{ $t('Naujas narys') }}</span>
              </p>
              <p v-if="group.key === 'handovers' && endOf(change.replacesUserId)">
                {{ $t(':name baigia :date', { name: nameOf(change.replacesUserId), date: formatDateForDisplay(endOf(change.replacesUserId)!) }) }}
              </p>
              <p v-if="change.action === 'add'">
                {{ formatDateForDisplay(change.startDate ?? '') }} – {{ change.endDate ? formatDateForDisplay(change.endDate) : $t('Be pabaigos datos') }}
              </p>
              <p v-else-if="change.action === 'remove'">
                {{ $t('Paskutinė diena') }}: {{ formatDateForDisplay(change.endDate ?? '') }}
              </p>
              <template v-if="change.details && change.action !== 'remove'">
                <p v-if="scopeOf(change)" class="text-foreground">
                  {{ scopeOf(change) }}
                </p>
                <p v-else class="text-status-attention">
                  {{ $t('Studijų programa nenurodyta') }}
                </p>
                <p>{{ $t('Kuravimo kalba') }}: {{ studyLanguagesLabel(change.details.languages ?? inheritedLanguages(programsOf(change))) }}</p>
                <p v-if="change.details.note.lt || change.details.note.en">
                  {{ $t('Studijų programos pastaba') }}: {{ [change.details.note.lt, change.details.note.en].filter(Boolean).join(' / ') }}
                </p>
              </template>
            </div>
          </div>
        </template>
      </CollectionRowList>
    </section>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ArrowRight, ArrowRightLeft, PenLine, UserMinus, UserPlus } from '@lucide/vue';
import { computed, inject } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import { formatDateForDisplay, type useDutyUserWizard, type UserChange } from '@/Composables/useDutyUserWizard';
import { inheritedLanguages, studyLanguagesLabel } from '@/Utils/studyLanguages';
import { studyScopeLabel } from '@/Utils/studyLevels';

import { DUTY_WIZARD_CONTEXT } from './wizardContext';

const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const context = inject(DUTY_WIZARD_CONTEXT, undefined);

const changes = computed(() => wizard.state.userChanges as UserChange[]);
const currentCount = computed(() => new Set((wizard.state.duty?.current_or_upcoming_users ?? []).map(user => user.id)).size);

// A handover says both halves in one row, so its outgoing side is not listed again.
const handedOver = computed(() => new Set(changes.value.map(change => change.replacesUserId).filter(Boolean)));
const groups = computed(() => [
  { key: 'handovers', title: $t('Perduodama'), icon: ArrowRightLeft, changes: changes.value.filter(change => change.replacesUserId) },
  { key: 'added', title: $t('Pridedami nariai'), icon: UserPlus, changes: changes.value.filter(change => change.action === 'add' && !change.replacesUserId) },
  { key: 'edited', title: $t('Pakeista informacija'), icon: PenLine, changes: changes.value.filter(change => change.action === 'edit') },
  { key: 'ended', title: $t('Baigia pareigas'), icon: UserMinus, changes: changes.value.filter(change => change.action === 'remove' && !handedOver.value.has(change.userId)) },
].filter(group => group.changes.length > 0));

const nameOf = (userId?: string) => wizard.currentUsers.value.find(user => user.id === userId)?.name ?? '';
const endOf = (userId?: string) => changes.value.find(change => change.userId === userId && change.action === 'remove')?.endDate;

const knownPrograms = computed(() => [
  ...(context?.programs.value ?? []),
  ...wizard.currentUsers.value.flatMap(user => wizard.holderTerm(user.id)?.study_programs ?? []),
]);
const programsOf = (change: UserChange) => (change.details?.studyProgramIds ?? [])
  .map(id => knownPrograms.value.find(program => program.id === id))
  .filter(program => program !== undefined);
const scopeOf = (change: UserChange) => studyScopeLabel({ study_degrees: change.details?.studyDegrees, study_programs: programsOf(change) });
</script>
