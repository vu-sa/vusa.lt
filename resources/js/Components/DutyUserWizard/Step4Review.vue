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
          {{ wizard.currentUserCount.value }}
          <ArrowRight class="mx-0.5 inline size-3" aria-hidden="true" />
          {{ wizard.projectedUserCount.value }}
        </dd>
      </div>
    </dl>

    <section
      v-for="group in groups"
      :key="group.key"
      class="space-y-2"
      :data-testid="`review-${group.key}`"
    >
      <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
        <component :is="group.icon" class="size-4 text-muted-foreground" aria-hidden="true" />
        {{ group.title }}
        <Badge variant="secondary" class="tabular-nums">
          {{ group.changes.length }}
        </Badge>
      </h3>
      <CollectionRowList
        :items="group.changes"
        :item-key="(change) => change.id ?? change.userId"
        :row-hover="() => false"
        frame="box"
      >
        <template #default="{ item: change }">
          <div class="flex items-start gap-3 px-3 py-3 sm:px-4">
            <UserAvatar
              :user="{
                name: change.userName,
                profile_photo_path: change.photo?.thumb ?? change.userPhoto,
                profile_photo_focal_point: change.photo?.focal_point,
              }"
              :size="40"
              class="shrink-0"
            />
            <div class="min-w-0 space-y-0.5 text-xs text-muted-foreground">
              <p class="text-sm font-semibold break-words text-foreground">
                <template v-if="group.key === 'handovers'">
                  {{ change.replacesUserIds?.map(nameOf).join(', ') }}
                  <ArrowRight class="mx-0.5 inline size-3.5" aria-hidden="true" />
                </template>
                {{ change.userName }}
                <Badge v-if="change.isNewUser" variant="outline" class="ml-1">
                  {{ entityText('new', 'user') }}
                </Badge>
                <Badge v-else-if="change.nextTerm" variant="outline" class="ml-1">
                  {{ $t('Kitas laikotarpis') }}
                </Badge>
              </p>
              <p v-for="outgoing in endingWith(change)" :key="outgoing.userId">
                {{
                  $t(':name baigia :date', {
                    name: outgoing.userName,
                    date: formatDateForDisplay(outgoing.endDate ?? ''),
                  })
                }}
              </p>
              <p v-if="change.continues">
                {{ $t('Papildomas dabartinis laikotarpis') }}
              </p>
              <p v-else-if="change.action === 'add'">
                {{ formatDateForDisplay(change.startDate ?? '') }} –
                {{
                  change.endDate ? formatDateForDisplay(change.endDate) : $t('Be pabaigos datos')
                }}
              </p>
              <p v-else-if="change.action === 'remove'">
                {{ $t('Paskutinė diena') }}: {{ formatDateForDisplay(change.endDate ?? '') }}
              </p>
              <p v-if="change.details && change.action === 'add'">
                {{ studyDetailsSummary(change.details, knownPrograms).join(' · ') }}
                <span v-if="!hasScope(change)" class="block text-status-attention">{{
                  $t('Studijų programa nenurodyta')
                }}</span>
              </p>
            </div>
          </div>
        </template>
      </CollectionRowList>
    </section>
  </div>
</template>

<script setup lang="ts">
import { ArrowRight, ArrowRightLeft, UserMinus, UserPlus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, inject } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import { Badge } from '@/Components/ui/badge';
import {
  formatDateForDisplay,
  type useDutyUserWizard,
  type UserChange,
} from '@/Composables/useDutyUserWizard';
import { entityText } from '@/Utils/entityText';

import { studyDetailsSummary } from './studyDetailsSummary';
import { DUTY_WIZARD_CONTEXT } from './wizardContext';

const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const context = inject(DUTY_WIZARD_CONTEXT, undefined);

const changes = computed(() => wizard.state.userChanges as UserChange[]);

// A handover says both halves in one row, so its outgoing side is not listed again.
const handedOver = computed(
  () => new Set(changes.value.flatMap((change) => change.replacesUserIds ?? [])),
);
const groups = computed(() =>
  [
    {
      key: 'handovers',
      title: $t('Perduodama'),
      icon: ArrowRightLeft,
      changes: changes.value.filter((change) => change.replacesUserIds?.length),
    },
    {
      key: 'added',
      title: $t('Pridedami nariai'),
      icon: UserPlus,
      changes: changes.value.filter(
        (change) => change.action === 'add' && !change.replacesUserIds?.length,
      ),
    },
    {
      key: 'ended',
      title: $t('Baigia pareigas'),
      icon: UserMinus,
      changes: changes.value.filter(
        (change) => change.action === 'remove' && !handedOver.value.has(change.userId),
      ),
    },
  ].filter((group) => group.changes.length > 0),
);

const nameOf = (userId?: string) =>
  wizard.currentUsers.value.find((user) => user.id === userId)?.name ?? '';
const endingWith = (change: UserChange) =>
  changes.value.filter(
    (other) => other.action === 'remove' && change.replacesUserIds?.includes(other.userId),
  );

const knownPrograms = computed(() => [
  ...(context?.programs.value ?? []),
  ...wizard.currentUsers.value.flatMap((user) => wizard.holderTerm(user.id)?.study_programs ?? []),
]);
const hasScope = (change: UserChange) =>
  Boolean(change.details?.studyProgramIds.length || change.details?.studyDegrees.length);
</script>
