<template>
  <RecordPage
    v-model:section="currentSection"
    section-query-key="tab"
    :history-subject="{ type: 'duty', id: duty.id }"
    :title="dutyTitle"
    :entity-type="ModelEnum.DUTY"
    :status="dutyStatus"
    :status-detail="archivedOn"
    facts-density="compact"
    :facts="recordFacts"
    :sections="tabs"
    :primary-action
    :fill-actions
    :overflow-actions
    @action="handleRecordAction"
  >
    <template v-if="can?.unarchive" #alert>
      <ArchivedRecordAlert entity="duties" :record-id="duty.id" />
    </template>

    <template #fact-institution>
      <div v-if="duty.institution" class="flex min-w-0 items-center gap-2">
        <Landmark class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        <div class="flex min-w-0 flex-wrap items-center gap-1.5">
          <InstitutionName
            :name="duty.institution.name ?? '—'"
            :archived="duty.institution.is_active === false || duty.institution.is_active === 0"
            :href="route('institutions.show', duty.institution.id)"
            class="text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand"
          />
        </div>
      </div>
    </template>

    <template #title>
      <InflectedDutyName :name="dutyTitle" />
    </template>

    <template #fact-email>
      <span class="flex min-w-0 items-center gap-2">
        <Mail class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        <a
          v-if="duty.email"
          :href="`mailto:${duty.email}`"
          class="underline underline-offset-4 pointer-coarse:flex pointer-coarse:min-h-11 pointer-coarse:items-center"
        >
          {{ duty.email }}
        </a>
        <span v-else>—</span>
      </span>
    </template>

    <template #primary-action="{ action }">
      <SpotlightPopover
        :title="$t('Priskirk ir buvusius narius')"
        :description="
          $t(
            'Pasirink ankstesnę kadenciją — datos užsipildys pačios, o el. paštas naujam nariui nebūtinas.',
          )
        "
        :is-dismissed="assignSpotlight.isDismissed.value"
        @dismiss="assignSpotlight.dismiss()"
      >
        <RecordPageAction :action primary @select="handleRecordAction" />
      </SpotlightPopover>
    </template>

    <template #members>
      <div class="flex min-w-0 flex-col gap-10">
        <OverviewSection
          v-if="isActive || currentHolders.length > 0"
          variant="home"
          :title="$t('Dabartiniai nariai')"
          :icon="Users"
          :count="currentHolders.length"
        >
          <div v-if="currentHolders.length === 0" class="space-y-2">
            <EmptyState compact :title="$t('Šiuo metu nėra priskirtų narių.')" />
            <LastDutyMembers v-if="lastMembers.length" :members="lastMembers" />
          </div>
          <CollectionRowList
            v-else
            frame="panel"
            :items="currentHolders"
            :item-key="(user) => `${user.id}-${user.pivot?.id}`"
            :row-hover="() => false"
          >
            <template #default="{ item: user }">
              <MemberTermRow
                :user
                :can-manage="canAssignMembers"
                :quota-tenant-name="user.pivot?.tenant?.shortname"
                :cadence-ordinal="
                  user.cadences?.find((cadence) => cadence.id === currentCadenceId)?.ordinal
                "
                :nested-marks="duty.nested_marks?.[user.id]"
                @edit="openAssignSheet(user.pivot, user)"
                @end="endTenureTarget = user"
              />
            </template>
          </CollectionRowList>
        </OverviewSection>

        <OverviewSection
          v-if="upcomingHolders.length > 0"
          variant="home"
          :title="$t('Būsimi nariai')"
          :icon="CalendarClock"
          :count="upcomingHolders.length"
        >
          <CollectionRowList
            frame="panel"
            :items="upcomingHolders"
            :item-key="(user) => `${user.id}-${user.pivot?.id}`"
            :row-hover="() => false"
          >
            <template #default="{ item: user }">
              <MemberTermRow
                :user
                :can-manage="canAssignMembers"
                :quota-tenant-name="user.pivot?.tenant?.shortname"
                @edit="openAssignSheet(user.pivot, user)"
              />
            </template>
          </CollectionRowList>
        </OverviewSection>

        <Deferred :data="['cadences', 'lineage']">
          <template #fallback>
            <CollectionSkeleton v-if="historicalHolders.length > 0" :rows="3" />
          </template>

          <OverviewSection
            v-if="formerTimelineGroups.length > 0"
            variant="home"
            :title="$t('Laikotarpių istorija')"
            :icon="History"
            :count="formerTimelineCount"
          >
            <ol class="space-y-6" data-slot="former-members-timeline">
              <li
                v-for="group in formerTimelineGroups"
                :key="group.key"
                class="group/cadence relative grid grid-cols-1 gap-2 md:grid-cols-[8rem_minmax(0,1fr)] md:gap-10"
                :data-cadence-group="group.key"
              >
                <!-- One line through every cadence, with a dot at each; the gap between groups is bridged. -->
                <span
                  class="absolute top-0 -bottom-6 left-[9.25rem] hidden w-px bg-border group-last/cadence:bottom-0 md:block"
                  aria-hidden="true"
                />
                <span
                  class="absolute top-5 left-[9.25rem] hidden size-2 -translate-x-1/2 rounded-xl bg-muted-foreground md:block"
                  aria-hidden="true"
                />
                <div class="min-w-0 md:pt-3">
                  <p class="text-sm font-semibold text-foreground tabular-nums">
                    {{ group.cadence ? group.cadence.label : $t('dutiables.other_dates') }}
                  </p>
                  <p v-if="group.cadence" class="text-xs text-muted-foreground tabular-nums">
                    {{ group.cadence.start_date.slice(0, 7) }} –
                    {{ group.cadence.end_date.slice(0, 7) }}
                  </p>
                </div>
                <div class="min-w-0">
                  <CollectionRowList
                    frame="panel"
                    :items="group.items"
                    :item-key="(entry) => entry.rowKey"
                    :row-hover="() => false"
                    :row-muted="() => true"
                  >
                    <template #default="{ item: entry }">
                      <MemberTermRow
                        :user="entry.user"
                        :can-manage="entry.canManage"
                        :quota-tenant-name="entry.quotaTenantName"
                        :duty-name="entry.dutyName"
                        :cadence-ordinal="entry.cadenceOrdinal"
                        hide-contacts
                        :data-testid="entry.isPredecessor ? 'predecessor-term' : undefined"
                        @edit="entry.holder && openAssignSheet(entry.holder.pivot, entry.holder)"
                      />
                    </template>
                  </CollectionRowList>
                </div>
              </li>
            </ol>
          </OverviewSection>
        </Deferred>
      </div>
    </template>

    <template #about>
      <div
        class="grid grid-cols-[minmax(0,1fr)] gap-10 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] xl:gap-16"
      >
        <OverviewSection variant="home" :title="$t('Aprašymas')" :icon="FileText">
          <!-- v-html: sanitized on write (Duty::sanitizedHtmlTranslations) -->
          <div
            v-if="dutyDescriptionHtml"
            class="prose prose-sm dark:prose-invert max-w-none"
            v-html="dutyDescriptionHtml"
          />
          <p v-else class="text-sm text-muted-foreground">
            {{ $t('Ši pareigybė neturi aprašymo.') }}
          </p>
        </OverviewSection>

        <Deferred data="otherDuties">
          <template #fallback>
            <div class="space-y-2" data-testid="other-duties-skeleton">
              <Skeleton class="h-5 w-56" />
              <Skeleton v-for="n in 2" :key="n" class="h-12" />
            </div>
          </template>

          <OverviewSection
            v-if="otherDuties.length > 0"
            variant="home"
            :title="$t('Kitos pareigybės šioje institucijoje')"
            :icon="Briefcase"
          >
            <div class="-mx-2">
              <Link
                v-for="sibling in otherDuties"
                :key="sibling.id"
                :href="route('duties.show', sibling.id)"
                class="flex min-h-11 items-center justify-between gap-3 px-2 py-2 transition-colors hover:bg-accent"
              >
                <div class="min-w-0">
                  <p class="truncate text-sm font-medium text-foreground">
                    <InflectedDutyName :name="sibling.name ?? ''" />
                  </p>
                  <LastDutyMembers
                    v-if="sibling.last_members.length"
                    :members="sibling.last_members"
                  />
                  <p v-else class="text-xs text-muted-foreground">
                    {{
                      $tChoice('dutiables.members_count', sibling.current_users.length, {
                        count: String(sibling.current_users.length),
                      })
                    }}
                  </p>
                </div>
                <ChevronRight class="size-4 shrink-0 text-muted-foreground" />
              </Link>
            </div>
          </OverviewSection>
        </Deferred>

        <Deferred data="lineage">
          <template #fallback>
            <Skeleton class="h-12" data-testid="lineage-skeleton" />
          </template>

          <OverviewSection
            v-if="hasLineage || canManageDuty"
            variant="home"
            :title="$t('Pareigybės istorija')"
            :icon="GitBranch"
            data-testid="duty-lineage"
          >
            <template v-if="canManageDuty" #actions>
              <SectionHeaderAction
                v-if="splitSuggestion"
                :icon="Split"
                :label="$t('dutiables.split.action')"
                @click="splitSheetOpen = true"
              />
              <SectionHeaderAction
                :icon="Plus"
                :label="$t('dutiables.lineage.link')"
                @click="predecessorSheetOpen = true"
              />
            </template>

            <p v-if="!hasLineage" class="text-sm text-muted-foreground">
              {{ $t('dutiables.lineage.link_hint') }}
            </p>
            <DutyLineageTimeline
              v-else
              :events="lineage?.events ?? []"
              :can-manage="canManageDuty"
              @unlink="unlinkPredecessor"
              @fold="foldTarget = $event"
            />
          </OverviewSection>
        </Deferred>
      </div>
    </template>

    <template #responsibilities>
      <Deferred data="responsibilities">
        <template #fallback>
          <div class="max-w-4xl space-y-2" data-testid="responsibilities-skeleton">
            <Skeleton class="h-5 w-40" />
            <Skeleton v-for="n in 3" :key="n" class="h-12" />
          </div>
        </template>

        <DutyResponsibilitiesSection
          :duty-id="duty.id"
          :tenant-id="duty.institution?.tenant_id ?? null"
          :items="responsibilities?.items ?? []"
          :can-update="canManageDuty"
          :options="responsibilityOptions"
        />
      </Deferred>
    </template>

    <template #files>
      <FileableFilesPanel
        :fileable="{ id: duty.id, type: 'Duty' }"
        :files
        :can-upload="canManageDuty && !!duty.sharepointPath"
        :folder-url="duty.sharepointFolderUrl"
        :can-delete="canManageDuty"
      />
    </template>

    <template v-if="showComments" #activity>
      <RecordActivity
        commentable-type="duty"
        :commentable-id="duty.id"
        @cancel-empty="hideComments"
      />
    </template>
  </RecordPage>

  <AssignDutyUserSheet
    v-model:open="assignSheetOpen"
    :duty
    :dutiable="selectedDutiable"
    :user="selectedUserForSheet"
    :study-programs="studyPrograms ?? []"
    :existing-terms
    :delegated-seat-tenants
    :quota-tenants="quotaTenants ?? []"
    :can-assign-quota="can?.assignQuota ?? false"
  />

  <DutyPredecessorDialogs
    v-model:open="predecessorSheetOpen"
    v-model:fold-target="foldTarget"
    :duty-id="duty.id"
    :suggested-link-date="lineage?.suggestedLinkDate"
  />

  <SplitDutyHistorySheet
    v-if="canManageDuty && duty.institution"
    v-model:open="splitSheetOpen"
    :duty-id="duty.id"
    :institution-id="duty.institution.id"
    :suggestion="splitSuggestion ?? null"
    :terms="duty.users.map((user) => user.pivot)"
  />

  <ExOfficioReviewSheet
    v-if="exOfficioReviewOpen"
    v-model:open="exOfficioReviewOpen"
    :duty-id="duty.id"
  />

  <DutiableTimelineDialog v-model:open="timelineOpen" scope-type="duty" :scope-id="duty.id" />

  <ConfirmDialog
    :open="endTenureTarget !== null"
    :title="$t('Užbaigti pareigas šiandien?')"
    :description="
      endTenureTarget
        ? $t('dutiables.assign.still_active_today', { name: endTenureTarget.name })
        : undefined
    "
    :confirm-label="$t('Užbaigti pareigas')"
    @update:open="!$event && (endTenureTarget = null)"
    @confirm="endTenure"
  />

  <DeleteOrArchiveDialog
    v-model:open="deleteDutyOpen"
    entity="duties"
    :record-id="duty.id"
    :name="dutyTitle"
    @delete="deleteDuty"
  />

  <ArchiveRecordDialog
    v-if="canManageDuty"
    v-model:open="archiveOpen"
    entity="duties"
    :record-id="duty.id"
    :name="dutyTitle"
  />

  <AccessChangeWarningDialog
    :open="accessWarningOpen"
    :report="accessWarningReport"
    @update:open="accessWarningOpen = $event"
    @confirm="accessWarningConfirm"
    @cancel="accessWarningCancel"
  />
</template>

<script setup lang="ts">
import { Deferred, Link, router } from '@inertiajs/vue3';
import {
  Archive,
  Briefcase,
  CalendarClock,
  CalendarRange,
  ListChecks,
  ChevronRight,
  Edit3,
  FileText,
  GitBranch,
  History,
  Landmark,
  Mail,
  MessageSquare,
  Plus,
  Split,
  Tags,
  Trash2,
  UserPlus,
  Users,
  UserX,
  Vote,
} from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, onMounted, ref, watch } from 'vue';

import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import AccessChangeWarningDialog from '@/Components/AdminForms/AccessChangeWarningDialog.vue';
import {
  ArchivedRecordAlert,
  ArchiveRecordDialog,
  DeleteOrArchiveDialog,
} from '@/Components/Archive';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import DutyLineageTimeline, {
  type LineageLinkedDuty,
} from '@/Components/Duties/DutyLineageTimeline.vue';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import LastDutyMembers from '@/Components/Duties/LastDutyMembers.vue';
import { FileableFilesPanel } from '@/Components/Files';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import RecordPage, {
  type RecordFact,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import RecordPageAction from '@/Components/Layouts/RecordPageAction.vue';
import { ConfirmDialog, OverviewSection, SectionHeaderAction } from '@/Components/Patterns';
import type { RecordNextAction } from '@/Components/Patterns';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import CollectionSkeleton from '@/Components/Patterns/Skeletons/CollectionSkeleton.vue';
import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import { Skeleton } from '@/Components/ui/skeleton';
import { useAccessChangeGuard } from '@/Composables/useAccessChangeGuard';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import { useRevealedComments } from '@/Composables/useRevealedComments';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { archivedStatus, type StatusPresentation } from '@/Constants/statusIcons';
import { DutiableTimelineDialog } from '@/Features/Admin/DutiableTimeline';
import ExOfficioReviewSheet from '@/Features/Admin/DutiableTimeline/ExOfficioReviewSheet.vue';
import {
  AssignDutyUserSheet,
  DutyPredecessorDialogs,
  MemberTermRow,
  SplitDutyHistorySheet,
  type DutySplitSuggestion,
  dutyNameOn,
  groupByTerm,
  groupFormerTermsByCadence,
  type DutyCadence,
  type ServedCadence,
  type QuotaTenant,
} from '@/Features/Admin/Occupancy';
import DutyResponsibilitiesSection from '@/Features/Admin/Responsibilities/DutyResponsibilitiesSection.vue';
import type {
  DutyResponsibilitiesPayload,
  DutyResponsibilityOptions,
} from '@/Features/Admin/Responsibilities/types';
import type { AdminRecordAction as ActionDescriptor } from '@/Types/AdminRecordAction';
import type { LastDutyMember } from '@/Types/DutyAssignment';
import type { TenantType } from '@/Types/enums';
import { ModelEnum } from '@/Types/enums';
import { todayIso } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

interface DutyTerm {
  duty_id: string;
  dutiable_id: string;
  dutiable_type: string;
  id: string;
  via_dutiable_id: string | null;
  tenant_id: number | null;
  start_date: string;
  end_date: string | null;
  additional_photo: string | null;
  additional_photo_focal_point: string | null;
  additional_email: string | null;
  use_original_duty_name: boolean;
  description: string | null;
  study_program_note: string | null;
  created_at: string;
  updated_at: string;
  tenant: { id: number; shortname: string } | null;
  study_programs: { id: string; name: string; degree: string; languages: string[] | null }[];
  study_degrees: string[];
}

interface DutyHolder {
  cadences?: ServedCadence[];
  id: string;
  email: string | null;
  phone: string | null;
  name: string;
  pronouns: string | null;
  show_pronouns: boolean;
  updated_at: string;
  created_at: string;
  profile_photo_path: string | null;
  profile_photo_focal_point: string | null;
  deleted_at: string | null;
  pivot: DutyTerm;
}

interface DutyTenant {
  id: number;
  type: TenantType | null;
  fullname: string;
  shortname: string;
  alias: string;
  phone: string | null;
  email: string | null;
  address: string | null;
  shortname_vu: string | null;
  primary_institution_id: string | null;
  goals_enabled: boolean;
  created_at: string | null;
  updated_at: string | null;
}

interface DutyInstitutionAttributes {
  id: string;
  name: string | null;
  short_name: string | null;
  alias: string;
  description: string | null;
  address: string | null;
  phone: string | null;
  email: string | null;
  working_hours: string | null;
  website: string | null;
  logo_url: string | null;
  facebook_url: string | null;
  instagram_url: string | null;
  tenant_id: number | null;
  is_active: boolean | number;
  meeting_periodicity_days: number;
  created_at: string;
  updated_at: string;
  deleted_at: string | null;
  tenant: DutyTenant | null;
}

interface DutyInstitutionType {
  id: number;
  parent_id: number | null;
  title: string | null;
  description: string | null;
  slug: string | null;
  extra_attributes: Record<string, unknown> | null;
  created_at: string | null;
  updated_at: string | null;
  deleted_at: string | null;
  pivot: { institution_id: string; institution_type_id: number };
}

type DutyInstitution =
  | DutyInstitutionAttributes
  | (DutyInstitutionAttributes & {
      types: DutyInstitutionType[];
    });

interface DutyType {
  id: number;
  parent_id: number | null;
  title: string | null;
  description: string | null;
  created_at: string | null;
  updated_at: string | null;
  deleted_at: string | null;
  extra_attributes: Record<string, unknown> | null;
  pivot: { duty_id: string; duty_type_id: number };
}

interface DutyFormerName {
  id: string;
  duty_id: string;
  name: string;
  used_until: string;
  created_at: string | null;
  updated_at: string | null;
}

interface DutyRecordAttributes {
  archived_at: string | null;
  id: string;
  name: string | null;
  description: string | null;
  institution_id: string;
  order: number;
  email: string | null;
  contacts_grouping: string;
  places_to_occupy: number | null;
  is_active: boolean;
  created_at: string;
  updated_at: string;
  deleted_at: string | null;
  institution: DutyInstitution | null;
  users: DutyHolder[];
  base_duty?: { id: string; name: string; can_view: boolean } | null;
  nested_marks?: Record<
    string,
    {
      duty_id: string;
      name: string;
      use_original_duty_name: boolean;
      duty_pronouns: { lt: string; en: string };
    }[]
  >;
  types: DutyType[];
  former_names: DutyFormerName[];
  sharepointPath: string | null;
  sharepointFolderUrl: string | null;
}

type DutyRecord =
  | DutyRecordAttributes
  | (DutyRecordAttributes & {
      tenants: (DutyTenant & { laravel_through_key: string })[];
    });

interface DutySibling {
  id: string;
  name: string | null;
  institution_id: string;
  order: number;
  current_users: {
    id: string;
    name: string;
    profile_photo_path: string | null;
  }[];
  last_members: LastDutyMember[];
}

interface DutyStudyProgram {
  id: string;
  name: string;
  degree: string;
  tenant_id: number;
  created_at: string;
  updated_at: string;
  deleted_at: string | null;
}

interface DutyFile {
  id: string;
  fileable_type: string;
  fileable_id: string;
  sharepoint_id: string;
  sharepoint_path: string | null;
  name: string;
  file_type: string | null;
  mime_type: string | null;
  size_bytes: number | null;
  file_date: string | null;
  description: string | null;
  public_link: string | null;
  public_link_expires_at: string | null;
  last_synced_at: string | null;
  deleted_externally_at: string | null;
  created_at: string | null;
  updated_at: string | null;
  formatted_size: string | null;
}

interface PredecessorTerm {
  cadences?: ServedCadence[];
  id: string;
  name: string;
  profile_photo_path: string | null;
  profile_photo_focal_point: string | null;
  pivot: Pick<
    DutyTerm,
    'id' | 'start_date' | 'end_date' | 'additional_photo' | 'additional_photo_focal_point'
  >;
  duty_name: string | null;
  via_duty_id: string;
}

type DutyLineageEvent =
  | { kind: 'rename'; date: string; name: string | null }
  | {
      kind: 'took_over';
      date: string;
      duties: (LineageLinkedDuty & { can_fold: boolean; fold_blocked_reason: string | null })[];
    }
  | {
      kind: 'handed_over';
      date: string;
      duties: Omit<LineageLinkedDuty, 'can_fold' | 'fold_blocked_reason'>[];
    };

interface DutyLineage {
  events: DutyLineageEvent[];
  predecessorTerms: PredecessorTerm[];
  predecessorCadences?: DutyCadence[];
  suggestedLinkDate: string;
}

const props = defineProps<{
  duty: DutyRecord;
  commentsCount?: number;
  can: {
    update: boolean;
    unarchive: boolean;
    managePeople: boolean;
    assignQuota: boolean;
    reviewExOfficio: boolean;
  };
  otherDuties?: DutySibling[];
  studyPrograms?: DutyStudyProgram[];
  lineage?: DutyLineage;
  splitSuggestion?: DutySplitSuggestion | null;
  cadences?: DutyCadence[];
  quotaTenants?: QuotaTenant[];
  delegatedSeatTenants?: Record<string, number> | null;
  responsibilities?: DutyResponsibilitiesPayload;
  responsibilityOptions?: DutyResponsibilityOptions;
  files?: DutyFile[];
}>();

const currentSection = ref('members');
const assignSheetOpen = ref(false);
const timelineOpen = ref(false);
const exOfficioReviewOpen = ref(false);
const deleteDutyOpen = ref(false);
const archiveOpen = ref(false);
const endTenureTarget = ref<DutyHolder | null>(null);
const selectedDutiable = ref<DutyTerm | null>(null);
const selectedUserForSheet = ref<DutyHolder | null>(null);

const {
  report: accessWarningReport,
  open: accessWarningOpen,
  guardedSubmit,
  confirm: accessWarningConfirm,
  cancel: accessWarningCancel,
} = useAccessChangeGuard();

const canAssignMembers = computed(() => props.can?.managePeople ?? false);
const canManageDuty = computed(() => props.can?.update ?? false);

// Current and upcoming keep the server's order, the same as on the public contacts page.
const holderGroups = computed(() =>
  groupByTerm((props.duty.users ?? []).filter((user) => !!user.pivot)),
);
const currentHolders = computed(() => holderGroups.value.current);
const upcomingHolders = computed(() => holderGroups.value.upcoming);
const historicalHolders = computed(() => holderGroups.value.ended);
const lastMembers = computed<LastDutyMember[]>(() => {
  const lastDay = historicalHolders.value
    .map((user) => user.pivot.end_date ?? '')
    .sort()
    .at(-1);

  return historicalHolders.value
    .filter((user) => user.pivot.end_date === lastDay)
    .map((user) => ({
      id: user.id,
      name: user.name,
      profile_photo_path: user.profile_photo_path ?? null,
      profile_photo_focal_point: user.profile_photo_focal_point ?? null,
      end_date: lastDay ?? '',
    }));
});
const isActive = computed(() => props.duty.is_active !== false);
// An inactive duty is expected to be empty; only a staffed one can be vacant.
const isVacant = computed(() => isActive.value && currentHolders.value.length === 0);

const existingTerms = computed(() =>
  (props.duty.users ?? [])
    .filter((user: DutyHolder) => !!user.pivot)
    .map((user: DutyHolder) => ({
      user_id: String(user.id),
      start_date: user.pivot?.start_date ?? null,
      end_date: user.pivot?.end_date ?? null,
      tenant_id: user.pivot?.tenant_id ?? null,
      via_dutiable_id: user.pivot?.via_dutiable_id ?? null,
    })),
);

const predecessorTerms = computed(() => props.lineage?.predecessorTerms ?? []);
const lineage = computed(() => props.lineage);
const hasLineage = computed(() => (props.lineage?.events.length ?? 0) > 0);

/** The name an ended term ran under, when the duty has been renamed since. */
const formerNameDuring = (term?: { start_date?: string | null } | null) => {
  const current = getTranslatedValue(props.duty.name);
  const then = dutyNameOn(current, props.duty.former_names, term?.start_date);

  return then === current ? null : then;
};

interface FormerTimelineEntry {
  cadences?: ServedCadence[];
  current?: boolean;
  key: string;
  user: DutyHolder | PredecessorTerm;
  holder?: DutyHolder;
  pivot: { start_date?: string | null; end_date?: string | null };
  canManage: boolean;
  quotaTenantName?: string | null;
  dutyName?: string | null;
  isPredecessor: boolean;
}

const formerTimelineGroups = computed(() => {
  const entries: FormerTimelineEntry[] = [
    ...historicalHolders.value.concat(currentHolders.value).map((user) => ({
      key: user.pivot.id,
      cadences: user.cadences,
      current: currentHolders.value.includes(user),
      user,
      holder: user,
      pivot: user.pivot,
      canManage: canAssignMembers.value,
      quotaTenantName: user.pivot?.tenant?.shortname,
      dutyName: formerNameDuring(user.pivot),
      isPredecessor: false,
    })),
    ...predecessorTerms.value.map((term) => ({
      key: term.pivot.id,
      cadences: term.cadences,
      user: term,
      pivot: term.pivot,
      canManage: false,
      dutyName: term.duty_name,
      isPredecessor: true,
    })),
  ];

  const cadences = new Map(
    [...(props.lineage?.predecessorCadences ?? []), ...(props.cadences ?? [])].map((cadence) => [
      cadence.id,
      cadence,
    ]),
  );

  return groupFormerTermsByCadence(entries, [...cadences.values()], todayIso());
});

const formerTimelineCount = computed(
  () =>
    new Set(formerTimelineGroups.value.flatMap((group) => group.items.map((term) => term.key)))
      .size,
);
const currentCadenceId = computed(
  () =>
    props.cadences?.find(
      (cadence) => cadence.start_date <= todayIso() && cadence.end_date >= todayIso(),
    )?.id,
);

const dutyTitle = computed(() => getTranslatedValue(props.duty.name));

// The healthy state (occupied) gets no badge — only what needs attention is painted.
const dutyStatus = computed<StatusPresentation | undefined>(() => {
  if (!isActive.value) {
    return archivedStatus;
  }

  return isVacant.value ? { label: $t('Neužimta'), role: 'attention', icon: UserX } : undefined;
});

const { formatDate } = useDateFormatter();
const archivedOn = computed(() =>
  props.duty.archived_at
    ? $t('archive.archived_on', { date: formatDate(props.duty.archived_at, { format: 'full' }) })
    : null,
);

const otherDuties = computed(() => props.otherDuties ?? []);
const hasFiles = computed(() => !!props.duty.sharepointPath);

const dutyDescriptionHtml = computed(() => props.duty.description);

const { showComments, revealComments, hideComments } = useRevealedComments(
  () => props.commentsCount ?? 0,
);

watch(
  () => props.duty.id,
  () => {
    hideComments();
  },
);

const fillActions = computed<RecordNextAction[]>(() =>
  isActive.value && !showComments.value
    ? [
        {
          key: 'comment',
          label: entityText('add', 'comment'),
          icon: getEntityTypeDefinition(ModelEnum.COMMENT)?.icon ?? MessageSquare,
          run: revealComments,
        },
      ]
    : [],
);

const recordFacts = computed<RecordFact[]>(() => {
  const facts: RecordFact[] = [];

  if (props.duty.places_to_occupy != null) {
    facts.push({
      key: 'places',
      icon: Users,
      size: 'short',
      label: $t('Vietų skaičius'),
      value: props.duty.places_to_occupy,
    });
  }

  if (props.duty.institution?.tenant?.shortname) {
    facts.push({
      key: 'tenant',
      icon: Briefcase,
      size: 'short',
      label: $t('forms.fields.tenant'),
      value: props.duty.institution.tenant.shortname,
    });
  }

  if (props.duty.base_duty) {
    facts.push({
      key: 'base_duty',
      icon: Vote,
      size: 'long',
      label: $t('dutiables.nesting.chosen_from'),
      detail: `${$t('dutiables.nesting.chosen_from')}: ${props.duty.base_duty.name}`,
      detailLink: props.duty.base_duty.can_view
        ? { text: props.duty.base_duty.name, href: route('duties.show', props.duty.base_duty.id) }
        : null,
    });
  }

  facts.push({ key: 'email', label: $t('El. paštas'), value: props.duty.email ?? '—' });

  if (props.duty.types && props.duty.types.length > 0) {
    facts.push({
      key: 'types',
      icon: Tags,
      size: 'long',
      label: $t('Kategorijos'),
      value: props.duty.types.map((t) => t.title).join(', '),
    });
  }

  if (props.duty.institution) {
    facts.push({
      key: 'institution',
      size: 'long',
      label: $t('Institucija'),
      value: props.duty.institution.name ?? '',
    });
  }

  return facts;
});

const tabs = computed<RecordPageSection[]>(() => {
  const sections: RecordPageSection[] = [
    { value: 'members', label: $t('Nariai'), count: currentHolders.value.length },
    { value: 'about', label: $t('Apie pareigybę') },
    {
      value: 'responsibilities',
      label: $t('responsibilities.duty.title'),
      count: props.responsibilities?.items.length,
    },
  ];

  if (hasFiles.value) {
    sections.push({ value: 'files', label: $t('Failai') });
  }

  return sections;
});

const primaryAction = computed<ActionDescriptor | undefined>(() => {
  if (canAssignMembers.value) {
    return { key: 'assign', label: $t('Priskirti'), icon: UserPlus };
  }

  return undefined;
});

const overflowActions = computed<ActionDescriptor[]>(() => {
  const actions: ActionDescriptor[] = [
    {
      key: 'timeline',
      group: 'view' as const,
      label: $t('dutiables.timeline.open'),
      icon: CalendarRange,
    },
  ];

  if (canAssignMembers.value && props.can?.reviewExOfficio) {
    actions.push({
      key: 'ex-officio-review',
      group: 'work',
      label: $t('dutiables.ex_officio_review.title'),
      icon: ListChecks,
    });
  }

  if (canManageDuty.value) {
    actions.push({ key: 'edit', group: 'edit', label: entityText('edit', 'duty'), icon: Edit3 });
    actions.push({ key: 'archive', group: 'change', label: $t('archive.archive'), icon: Archive });
    actions.push({
      key: 'delete',
      group: 'delete',
      role: 'delete',
      label: entityText('delete', 'duty'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

const handleRecordAction = (actionKey: string) => {
  switch (actionKey) {
    case 'assign':
      openAssignSheet();
      break;
    case 'ex-officio-review':
      exOfficioReviewOpen.value = true;
      break;
    case 'timeline':
      timelineOpen.value = true;
      break;
    case 'edit':
      router.get(route('duties.edit', props.duty.id));
      break;
    case 'archive':
      archiveOpen.value = true;
      break;
    case 'delete':
      deleteDutyOpen.value = true;
      break;
  }
};

const assignSpotlight = useFeatureSpotlight('assign-past-terms-v1');

const openAssignSheet = (dutiable?: DutyTerm | null, user?: DutyHolder | null) => {
  assignSpotlight.dismiss();
  selectedDutiable.value = dutiable ?? null;
  selectedUserForSheet.value = user ?? null;
  assignSheetOpen.value = true;
};

/** `dutiables.edit` redirects here with `?dutiable=`: open that term in the sheet, then drop the parameter. */
onMounted(() => {
  const params = new URLSearchParams(window.location.search);
  const dutiableId = params.get('dutiable');

  if (!dutiableId) {
    return;
  }

  const holder = (props.duty.users ?? []).find(
    (user: DutyHolder) => String(user.pivot?.id) === dutiableId,
  );

  if (holder?.pivot && props.can?.managePeople) {
    openAssignSheet(holder.pivot, holder);
  }

  params.delete('dutiable');
  const query = params.toString();
  window.history.replaceState(
    window.history.state,
    '',
    `${window.location.pathname}${query ? `?${query}` : ''}`,
  );
});

const predecessorSheetOpen = ref(false);
const splitSheetOpen = ref(false);
const foldTarget = ref<LineageLinkedDuty | null>(null);

const unlinkPredecessor = (linked: LineageLinkedDuty) => {
  router.delete(route('duties.predecessors.destroy', [props.duty.id, linked.link_id]), {
    preserveScroll: true,
  });
};

const deleteDuty = () => {
  router.delete(route('duties.destroy', props.duty.id));
};

const endTenure = () => {
  const dutiable = endTenureTarget.value?.pivot;
  endTenureTarget.value = null;

  if (!dutiable) {
    return;
  }

  // The redirect back re-renders this page, so no manual reload is needed.
  guardedSubmit((acknowledge) => {
    router.patch(
      route('dutiables.update', dutiable.id),
      {
        end_date: todayIso(),
        acknowledge_access_change: acknowledge,
      },
      { preserveScroll: true },
    );
  });
};
</script>
