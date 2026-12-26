<template>
  <RecordPage
    v-model:section="currentSection"
    section-query-key="tab"
    :history-subject="{ type: 'duty', id: duty.id }"
    :title="dutyTitle"
    :entity-type="ModelEnum.DUTY"
    :status="dutyStatus"
    facts-density="compact"
    :facts="recordFacts"
    :sections="tabs"
    :primary-action
    :overflow-actions
    @action="handleRecordAction"
  >
    <template v-if="vacancyHint" #status>
      <div class="flex items-center gap-2">
        <UserX class="size-4 shrink-0 text-status-attention" aria-hidden="true" />
        <span class="font-semibold text-status-attention">{{ $t('Neužimta') }}</span>
        <Popover :open="vacancyHelpOpen" @update:open="vacancyHelp.onOpenChange">
          <PopoverTrigger as-child>
            <Button
              type="button"
              variant="ghost"
              size="icon-sm"
              voice="sentence"
              class="-my-1.5 pointer-coarse:min-h-11 pointer-coarse:min-w-11"
              :aria-label="$t('Būsena')"
              data-testid="duty-vacancy-help"
              v-on="vacancyHelp.triggerListeners"
            >
              <CircleHelp class="size-4" aria-hidden="true" />
            </Button>
          </PopoverTrigger>
          <PopoverContent class="w-72 max-w-[calc(100vw-2rem)] text-sm" align="start" v-on="vacancyHelp.contentListeners">
            {{ vacancyHint }}
          </PopoverContent>
        </Popover>
      </div>
    </template>

    <template #fact-institution>
      <div v-if="duty.institution" class="flex min-w-0 items-center gap-2">
        <Landmark class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        <div class="flex min-w-0 flex-wrap items-center gap-1.5">
          <Link
            :href="route('institutions.show', duty.institution.id)"
            class="min-w-0 text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand"
          >
            {{ duty.institution.name }}
          </Link>
          <InactiveInstitutionBadge :active="duty.institution?.is_active" class="shrink-0" />
        </div>
      </div>
    </template>

    <template #title>
      <InflectedDutyName :name="dutyTitle" />
    </template>

    <template #fact-email>
      <span class="flex min-w-0 items-center gap-2">
        <Mail class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        <a v-if="duty.email" :href="`mailto:${duty.email}`" class="underline underline-offset-4 pointer-coarse:flex pointer-coarse:min-h-11 pointer-coarse:items-center">
          {{ duty.email }}
        </a>
        <span v-else>—</span>
      </span>
    </template>

    <template #primary-action="{ action }">
      <SpotlightPopover
        :title="$t('Priskirk ir buvusius narius')"
        :description="$t('Pasirink ankstesnę kadenciją — datos užsipildys pačios, o el. paštas naujam nariui nebūtinas.')"
        :is-dismissed="assignSpotlight.isDismissed.value"
        @dismiss="assignSpotlight.dismiss()"
      >
        <RecordPageAction :action primary @select="handleRecordAction" />
      </SpotlightPopover>
    </template>

    <template #members>
      <div class="grid gap-10 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] xl:gap-16">
        <div class="flex min-w-0 flex-col gap-10">
          <OverviewSection variant="home" :title="$t('Dabartiniai nariai')" :icon="Users" :count="currentHolders.length">
            <p v-if="currentHolders.length === 0" class="text-sm text-muted-foreground">
              {{ $t('Šiuo metu nėra priskirtų narių.') }}
            </p>
            <div v-else>
              <MemberTermRow
                v-for="user in currentHolders"
                :key="`${user.id}-${user.pivot?.id}`"
                :user
                :can-manage="canAssignMembers"
                :quota-tenant-name="user.pivot?.tenant?.shortname"
                @edit="openAssignSheet(user.pivot, user)"
                @end="endTenureTarget = user"
              />
            </div>
          </OverviewSection>

          <OverviewSection
            v-if="upcomingHolders.length > 0"
            variant="home"
            :title="$t('Būsimi nariai')"
            :icon="CalendarClock"
            :count="upcomingHolders.length"
          >
            <div>
              <MemberTermRow
                v-for="user in upcomingHolders"
                :key="`${user.id}-${user.pivot?.id}`"
                :user
                :can-manage="canAssignMembers"
                :quota-tenant-name="user.pivot?.tenant?.shortname"
                @edit="openAssignSheet(user.pivot, user)"
              />
            </div>
          </OverviewSection>
        </div>

        <OverviewSection
          v-if="historicalHolders.length + predecessorTerms.length > 0"
          variant="home"
          :title="$t('Laikotarpių istorija')"
          :icon="History"
          :count="historicalHolders.length + predecessorTerms.length"
        >
          <div>
            <MemberTermRow
              v-for="user in historicalHolders"
              :key="`${user.id}-${user.pivot?.id}`"
              :user
              :can-manage="canAssignMembers"
              :quota-tenant-name="user.pivot?.tenant?.shortname"
              :duty-name="formerNameDuring(user.pivot)"
              @edit="openAssignSheet(user.pivot, user)"
            />
            <MemberTermRow
              v-for="term in predecessorTerms"
              :key="`predecessor-${term.id}-${term.pivot?.id}`"
              :user="term"
              :can-manage="false"
              :duty-name="term.duty_name"
              data-testid="predecessor-term"
            />
          </div>
        </OverviewSection>
      </div>
    </template>

    <template #about>
      <div class="grid gap-10 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] xl:gap-16">
        <OverviewSection variant="home" :title="$t('Aprašymas')" :icon="FileText">
          <!-- v-html: sanitized on write (Duty::sanitizedHtmlTranslations) -->
          <div v-if="dutyDescriptionHtml" class="prose prose-sm dark:prose-invert max-w-none" v-html="dutyDescriptionHtml" />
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
                  <p class="text-xs text-muted-foreground">
                    {{ sibling.current_users?.length ?? 0 }} {{ $t('narių') }}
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
              <Button size="sm" variant="outline" voice="sentence" class="u-touch" @click="predecessorSheetOpen = true">
                <Plus class="size-4" />
                {{ $t('Susieti ankstesnę pareigybę') }}
              </Button>
            </template>

            <p v-if="!hasLineage" class="text-sm text-muted-foreground">
              {{ $t('Jei šios pareigybės darbą anksčiau dirbo kita pareigybė (pvz., ji buvo padalinta), susiek ją — jos nariai bus rodomi istorijoje.') }}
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

    <template #activity>
      <RecordActivity commentable-type="duty" :commentable-id="duty.id" />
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

  <SheetForm
    :open="predecessorSheetOpen"
    :title="$t('Susieti ankstesnę pareigybę')"
    :description="$t('Pasirink pareigybę, kurios darbą perėmė ši. Jos nariai bus rodomi šios pareigybės istorijoje.')"
    :save-label="$t('Susieti')"
    :processing="predecessorForm.processing"
    :dirty="!!predecessorChoice"
    @update:open="predecessorSheetOpen = $event"
    @submit="linkPredecessor"
  >
    <DutySearchField v-model="predecessorChoice" include-inactive :error="predecessorForm.errors.predecessor_id" />
    <FormFieldWrapper
      id="predecessor-effective-on"
      :label="$t('Nuo')"
      required
      :hint="$t('Diena, nuo kurios ši pareigybė perėmė darbą. Pasiūlyta pagal pirmąjį laikotarpį arba kadenciją.')"
      :error="predecessorForm.errors.effective_on"
    >
      <DatePicker
        :model-value="predecessorForm.effective_on"
        @update:model-value="(value?: Date) => predecessorForm.effective_on = value ? formatDate(value) : ''"
      />
    </FormFieldWrapper>
  </SheetForm>

  <ConfirmDialog
    :open="foldTarget !== null"
    :title="$t('Paversti pervadinimu?')"
    :description="$t('„:name“ laikotarpiai bus perkelti į šią pareigybę, jos pavadinimas išsaugotas kaip ankstesnis, o pati pareigybė ištrinta.', { name: foldTarget?.name ?? '' })"
    :confirm-label="$t('Paversti pervadinimu')"
    destructive
    @update:open="!$event && (foldTarget = null)"
    @confirm="foldIntoRename"
  />

  <ExOfficioReviewSheet v-if="exOfficioReviewOpen" v-model:open="exOfficioReviewOpen" :duty-id="duty.id" />

  <DutiableTimelineDialog
    v-model:open="timelineOpen"
    scope-type="duty"
    :scope-id="duty.id"
  />

  <ConfirmDialog
    :open="endTenureTarget !== null"
    :title="$t('Užbaigti pareigas šiandien?')"
    :description="endTenureTarget ? $t('dutiables.assign.still_active_today', { name: endTenureTarget.name }) : undefined"
    :confirm-label="$t('Užbaigti pareigas')"
    @update:open="!$event && (endTenureTarget = null)"
    @confirm="endTenure"
  />

  <ConfirmDialog
    v-model:open="deleteDutyOpen"
    :title="$t('Ištrinti pareigybę?')"
    :description="$t('Pareigybė bus pašalinta iš sistemos.')"
    :confirm-label="$t('common.delete')"
    destructive
    @confirm="deleteDuty"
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
import { computed, onMounted, ref, watch } from 'vue';
import { Deferred, Link, router, useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import {
  Briefcase,
  CalendarClock,
  CalendarRange,
  ListChecks,
  ChevronRight,
  CircleHelp,
  Edit3,
  FileText,
  GitBranch,
  History,
  Landmark,
  Mail,
  Plus,
  Tags,
  Trash2,
  UserPlus,
  Users,
  UserX,
} from '@lucide/vue';

import { useHoverPopover } from '@/Components/Avatars/useHoverPopover';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import InactiveInstitutionBadge from '@/Components/Institutions/InactiveInstitutionBadge.vue';
import AccessChangeWarningDialog from '@/Components/AdminForms/AccessChangeWarningDialog.vue';
import RecordPageAction from '@/Components/Layouts/RecordPageAction.vue';
import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import DutyLineageTimeline, { type LineageLinkedDuty } from '@/Components/Duties/DutyLineageTimeline.vue';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { DatePicker } from '@/Components/ui/date-picker';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import RecordPage, { type RecordFact, type RecordPageSection } from '@/Components/Layouts/RecordPage.vue';
import type { AdminRecordAction as ActionDescriptor } from '@/Types/AdminRecordAction';
import { ConfirmDialog, OverviewSection, SheetForm } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { useAccessChangeGuard } from '@/Composables/useAccessChangeGuard';
import { operatingStatuses, type StatusPresentation } from '@/Constants/statusIcons';
import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import ExOfficioReviewSheet from '@/Features/Admin/DutiableTimeline/ExOfficioReviewSheet.vue';
import { DutiableTimelineDialog } from '@/Features/Admin/DutiableTimeline';
import { AssignDutyUserSheet, DutySearchField, MemberTermRow, dutyNameOn, termStatus, type DutyHit, type QuotaTenant } from '@/Features/Admin/Occupancy';
import DutyResponsibilitiesSection from '@/Features/Admin/Responsibilities/DutyResponsibilitiesSection.vue';
import { FileableFilesPanel } from '@/Components/Files';
import { Skeleton } from '@/Components/ui/skeleton';
import type { TenantType, ResponsibilityPurpose, ResponsibilityScope } from '@/Types/enums';
import { ModelEnum } from '@/Types/enums';
import { formatDate, todayIso } from '@/Utils/dateTime';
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
  id: string;
  email: string | null;
  phone: string | null;
  name: string;
  pronouns: string | null;
  show_pronouns: boolean;
  is_active: number;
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
  is_active: number;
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

type DutyInstitution = DutyInstitutionAttributes | (DutyInstitutionAttributes & {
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
  types: DutyType[];
  former_names: DutyFormerName[];
  sharepointPath: string | null;
  sharepointFolderUrl: string | null;
}

type DutyRecord = DutyRecordAttributes | (DutyRecordAttributes & {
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
  id: string;
  name: string;
  profile_photo_path: string | null;
  profile_photo_focal_point: string | null;
  pivot: Pick<DutyTerm, 'id' | 'start_date' | 'end_date' | 'additional_photo' | 'additional_photo_focal_point'>;
  duty_name: string | null;
  via_duty_id: string;
}

type DutyLineageEvent =
  | { kind: 'rename'; date: string; name: string | null }
  | { kind: 'took_over'; date: string; duties: (LineageLinkedDuty & { can_fold: boolean; fold_blocked_reason: string | null })[] }
  | { kind: 'handed_over'; date: string; duties: Omit<LineageLinkedDuty, 'can_fold' | 'fold_blocked_reason'>[] };

interface DutyLineage {
  events: DutyLineageEvent[];
  predecessorTerms: PredecessorTerm[];
  suggestedLinkDate: string;
}

interface DutyResponsibilitiesPayload {
  items: {
    id: string;
    role_id: string;
    title: string;
    description: string | null;
    purpose: ResponsibilityPurpose | null;
    purpose_label: string | null;
    source: 'duty' | 'duty_type' | 'institution';
    source_name: string | null;
    scope_type: ResponsibilityScope | 'own_tenant' | null;
    scope_name: string | null;
    missing_permissions: string[];
  }[];
}

interface DutyResponsibilityOptions {
  responsibilities: { id: string; title: string; description: string | null; purpose_label: string | null; scopes: ResponsibilityScope[] }[];
  tenants: { id: number; shortname: string }[];
  types: { id: string; title: string; parent_id: string | null }[];
  institutions: { id: string; name: string }[];
}

const props = defineProps<{
  duty: DutyRecord;
  can: { update: boolean; managePeople: boolean; assignQuota: boolean; reviewExOfficio: boolean };
  otherDuties?: DutySibling[];
  studyPrograms?: DutyStudyProgram[];
  lineage?: DutyLineage;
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
const endTenureTarget = ref<DutyHolder | null>(null);
const selectedDutiable = ref<DutyTerm | null>(null);
const selectedUserForSheet = ref<DutyHolder | null>(null);

const { report: accessWarningReport, open: accessWarningOpen, guardedSubmit, confirm: accessWarningConfirm, cancel: accessWarningCancel } = useAccessChangeGuard();

const canAssignMembers = computed(() => props.can?.managePeople ?? false);
const canManageDuty = computed(() => props.can?.update ?? false);

const holdersWhere = (wanted: ReturnType<typeof termStatus>) => {
  const today = todayIso();

  return (props.duty.users ?? []).filter((user: DutyHolder) =>
    !!user.pivot && termStatus(user.pivot, today) === wanted);
};

// Ordered by the server, the same way as the public contacts page.
const currentHolders = computed(() => holdersWhere('current'));
const upcomingHolders = computed(() => holdersWhere('upcoming'));
const termDay = (value?: string | null) => String(value ?? '').slice(0, 10);
// Newest first: by the last day in office, then by when the term began.
const historicalHolders = computed(() => holdersWhere('ended').sort((a: DutyHolder, b: DutyHolder) =>
  termDay(b.pivot?.end_date).localeCompare(termDay(a.pivot?.end_date))
  || termDay(b.pivot?.start_date).localeCompare(termDay(a.pivot?.start_date))));
const isActive = computed(() => props.duty.is_active !== false);
// An inactive duty is expected to be empty; only a staffed one can be vacant.
const isVacant = computed(() => isActive.value && currentHolders.value.length === 0);

const existingTerms = computed(() => (props.duty.users ?? [])
  .filter((user: DutyHolder) => !!user.pivot)
  .map((user: DutyHolder) => ({
    user_id: String(user.id),
    start_date: user.pivot?.start_date ?? null,
    end_date: user.pivot?.end_date ?? null,
    tenant_id: user.pivot?.tenant_id ?? null,
    via_dutiable_id: user.pivot?.via_dutiable_id ?? null,
  })));

const predecessorTerms = computed(() => props.lineage?.predecessorTerms ?? []);
const lineage = computed(() => props.lineage);
const hasLineage = computed(() => (props.lineage?.events.length ?? 0) > 0);

/** The name an ended term ran under, when the duty has been renamed since. */
const formerNameDuring = (term?: { start_date?: string | null } | null) => {
  const current = getTranslatedValue(props.duty.name);
  const then = dutyNameOn(current, props.duty.former_names, term?.start_date);

  return then === current ? null : then;
};

const dutyTitle = computed(() => getTranslatedValue(props.duty.name));

// The healthy state (occupied) gets no badge — only what needs attention is painted.
const inactiveStatus = operatingStatuses.inactive;
const dutyStatus = computed<StatusPresentation | undefined>(() => {
  if (!isActive.value) {
    return inactiveStatus;
  }

  return isVacant.value ? { label: $t('Neužimta'), role: 'attention', icon: UserX } : undefined;
});

const otherDuties = computed(() => props.otherDuties ?? []);
const hasFiles = computed(() => !!props.duty.sharepointPath);

const dutyDescriptionHtml = computed(() => props.duty.description);

const vacancyHelpOpen = ref(false);
const vacancyHelp = useHoverPopover(vacancyHelpOpen);
const vacancyHint = computed(() => (isActive.value && isVacant.value
  ? (canAssignMembers.value ? $t('Šiuo metu šių pareigų niekas neina. Priskirk narį, kad atnaujintum sudėtį.') : $t('Šiuo metu šių pareigų niekas neina.'))
  : null));

const recordFacts = computed<RecordFact[]>(() => {
  const facts: RecordFact[] = [];

  if (props.duty.places_to_occupy != null) {
    facts.push({ key: 'places', icon: Users, size: 'short', label: $t('Vietų skaičius'), value: props.duty.places_to_occupy });
  }

  if (props.duty.institution?.tenant?.shortname) {
    facts.push({ key: 'tenant', icon: Briefcase, size: 'short', label: $t('forms.fields.tenant'), value: props.duty.institution.tenant.shortname });
  }

  facts.push({ key: 'email', label: $t('El. paštas'), value: props.duty.email ?? '—' });

  if (props.duty.types && props.duty.types.length > 0) {
    facts.push({ key: 'types', icon: Tags, size: 'long', label: $t('Kategorijos'), value: props.duty.types.map(t => t.title).join(', ') });
  }

  if (props.duty.institution) {
    facts.push({ key: 'institution', size: 'long', label: $t('Institucija'), value: props.duty.institution.name ?? '' });
  }

  return facts;
});

const tabs = computed<RecordPageSection[]>(() => {
  const sections: RecordPageSection[] = [
    { value: 'members', label: $t('Nariai'), count: currentHolders.value.length },
    { value: 'about', label: $t('Apie pareigybę') },
    { value: 'responsibilities', label: $t('responsibilities.duty.title'), count: props.responsibilities?.items.length },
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
    { key: 'timeline', group: 'view' as const, label: $t('dutiables.timeline.open'), icon: CalendarRange },
  ];

  if (canAssignMembers.value && props.can?.reviewExOfficio) {
    actions.push({ key: 'ex-officio-review', group: 'work', label: $t('dutiables.ex_officio_review.title'), icon: ListChecks });
  }

  if (canManageDuty.value) {
    actions.push({ key: 'edit', group: 'edit', label: entityText('edit', 'duty'), icon: Edit3 });
    actions.push({ key: 'delete', group: 'delete', role: 'delete', label: entityText('delete', 'duty'), icon: Trash2, destructive: true });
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

  const holder = (props.duty.users ?? []).find((user: DutyHolder) => String(user.pivot?.id) === dutiableId);

  if (holder?.pivot && props.can?.managePeople) {
    openAssignSheet(holder.pivot, holder);
  }

  params.delete('dutiable');
  const query = params.toString();
  window.history.replaceState(window.history.state, '', `${window.location.pathname}${query ? `?${query}` : ''}`);
});

const predecessorSheetOpen = ref(false);
const predecessorChoice = ref<DutyHit | null>(null);
const predecessorForm = useForm({ predecessor_id: '', effective_on: '' });

watch(predecessorSheetOpen, (isOpen) => {
  if (isOpen) {
    predecessorChoice.value = null;
    predecessorForm.reset();
    predecessorForm.clearErrors();
    predecessorForm.effective_on = props.lineage?.suggestedLinkDate ?? todayIso();
  }
});

const linkPredecessor = () => {
  predecessorForm.predecessor_id = predecessorChoice.value?.id ?? '';
  predecessorForm.post(route('duties.predecessors.store', props.duty.id), {
    preserveScroll: true,
    onSuccess: () => {
      predecessorSheetOpen.value = false;
    },
  });
};

const unlinkPredecessor = (linked: LineageLinkedDuty) => {
  router.delete(route('duties.predecessors.destroy', [props.duty.id, linked.link_id]), { preserveScroll: true });
};

const foldTarget = ref<LineageLinkedDuty | null>(null);
const foldIntoRename = () => {
  const linked = foldTarget.value;
  foldTarget.value = null;

  if (linked) {
    router.post(route('duties.predecessors.foldRename', [props.duty.id, linked.link_id]), {}, { preserveScroll: true });
  }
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
    router.patch(route('dutiables.update', dutiable.id), {
      end_date: todayIso(),
      acknowledge_access_change: acknowledge,
    }, { preserveScroll: true });
  });
};

</script>
