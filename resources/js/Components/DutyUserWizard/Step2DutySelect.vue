<template>
  <div class="space-y-6">
    <!-- Selected institution header -->
    <div
      v-if="!curatorGroup"
      class="flex items-center gap-3 u-inset border border-border p-3.5 sm:p-4"
    >
      <div
        class="flex size-9 shrink-0 items-center justify-center rounded-md border border-border bg-background"
      >
        <InstitutionIcon class="size-4 text-foreground" />
      </div>
      <div class="min-w-0 flex-1">
        <p class="text-2xs font-semibold tracking-wider text-muted-foreground uppercase">
          {{ $t('Pasirinkta institucija') }}
        </p>
        <p class="truncate text-sm font-semibold text-foreground">
          {{ wizard.state.institution?.name }}
        </p>
      </div>
      <Button
        variant="outline"
        size="sm"
        @click="context ? context.goBack() : wizard.previousStep()"
      >
        <Edit3 class="mr-1.5 size-3.5" />
        {{ $t('common.change') }}
      </Button>
    </div>

    <!-- Create Duty Form -->
    <SectionCard
      v-if="showCreateForm"
      :title="entityText('new', 'duty')"
      :icon="Plus"
      class="border-border"
    >
      <div class="space-y-4">
        <p class="text-xs text-muted-foreground">
          {{ $t('Sukurti naują pareigybę institucijai') }}:
          <span class="font-medium text-foreground">{{ wizard.state.institution?.name }}</span>
        </p>

        <!-- Duty Name -->
        <div class="space-y-1.5">
          <Label :for="`${uid}-name`" class="text-xs font-semibold"
            >{{ $t('Pavadinimas') }} *</Label
          >
          <Input
            :id="`${uid}-name`"
            v-model="http.name.lt"
            :placeholder="$t('pvz. Koordinatorius')"
            :class="{ 'border-destructive': createErrors['name.lt'] }"
          />
          <p v-if="createErrors['name.lt']" class="text-xs text-destructive">
            {{ createErrors['name.lt'][0] }}
          </p>
          <p class="text-xs text-muted-foreground">
            {{ $t('forms.helpers.duty_name_inflected_hint') }}
          </p>
          <DuplicateDutyWarning :matches="duplicateMatches" />
        </div>

        <!-- Contacts Grouping -->
        <div class="space-y-1.5">
          <Label class="text-xs font-semibold">{{ $t('Kontaktų rikiavimas') }} *</Label>
          <Select v-model="http.contacts_grouping">
            <SelectTrigger :class="{ 'border-destructive': createErrors['contacts_grouping'] }">
              <SelectValue :placeholder="$t('Pasirink grupavimą')" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="none">
                {{ $t('Jokio') }}
              </SelectItem>
              <SelectItem value="study_program">
                {{ $t('Pagal studijų programą') }}
              </SelectItem>
              <SelectItem value="tenant">
                {{ $t('Pagal padalinį') }}
              </SelectItem>
            </SelectContent>
          </Select>
          <p v-if="createErrors['contacts_grouping']" class="text-xs text-destructive">
            {{ createErrors['contacts_grouping'][0] }}
          </p>
        </div>

        <!-- Types (if available) -->
        <div class="space-y-2">
          <Label class="text-xs font-semibold">{{ $t('Tipai') }}</Label>
          <div
            v-if="isDutyTypesLoading"
            class="flex items-center gap-2 text-xs text-muted-foreground"
          >
            <Loader2 class="size-3.5 animate-spin" />
            {{ $t('Kraunami tipai...') }}
          </div>
          <div v-else-if="dutyTypes.length > 0" class="flex flex-wrap gap-2">
            <button
              v-for="type in dutyTypes"
              :key="type.id"
              type="button"
              class="inline-flex items-center rounded-md border px-3 py-1.5 text-xs font-semibold transition-colors"
              :class="
                http.types.includes(String(type.id))
                  ? 'border-brand-fill bg-brand-fill text-brand-foreground'
                  : 'u-control text-foreground'
              "
              @click="toggleType(String(type.id))"
            >
              {{ type.title }}
            </button>
          </div>
          <p v-else class="text-xs text-muted-foreground">
            {{ $t('Nėra galimų tipų') }}
          </p>
        </div>

        <!-- Extra fields (collapsible) -->
        <Collapsible v-model:open="showExtraFields" class="border border-border">
          <CollapsibleTrigger as-child>
            <Button variant="ghost" class="w-full justify-between px-3 font-medium">
              <span class="text-xs">{{ $t('Papildomi laukai') }}</span>
              <ChevronDown
                class="size-4 transition-transform"
                :class="{ 'rotate-180': showExtraFields }"
              />
            </Button>
          </CollapsibleTrigger>
          <CollapsibleContent class="mt-1 space-y-4 border-t border-border p-3 pt-0">
            <!-- English Name -->
            <div class="space-y-1.5 pt-2">
              <Label :for="`${uid}-name-en`" class="text-xs font-semibold">{{
                $t('Pavadinimas anglų kalba')
              }}</Label>
              <Input :id="`${uid}-name-en`" v-model="http.name.en" placeholder="e.g. Coordinator" />
            </div>

            <!-- Email -->
            <div class="space-y-1.5">
              <Label :for="`${uid}-email`" class="text-xs font-semibold">{{
                $t('El. paštas')
              }}</Label>
              <Input
                :id="`${uid}-email`"
                v-model="http.email"
                type="email"
                placeholder="pareigybe@vusa.lt"
                :class="{ 'border-destructive': createErrors['email'] }"
              />
              <p v-if="createErrors['email']" class="text-xs text-destructive">
                {{ createErrors['email'][0] }}
              </p>
            </div>

            <!-- Description -->
            <div class="space-y-1.5">
              <Label :for="`${uid}-description`" class="text-xs font-semibold">{{
                $t('Aprašymas')
              }}</Label>
              <Input
                :id="`${uid}-description`"
                v-model="http.description.lt"
                :placeholder="$t('pvz. Rūpinasi komunikacija ir renginiais')"
              />
            </div>
          </CollapsibleContent>
        </Collapsible>

        <!-- Form actions -->
        <div class="flex justify-end gap-2 border-t border-border pt-2">
          <Button variant="ghost" :disabled="http.processing" @click="cancelCreate">
            {{ $t('common.cancel') }}
          </Button>
          <Button variant="brand" :disabled="http.processing || !http.name.lt" @click="createDuty">
            <Plus v-if="!http.processing" class="mr-1.5 size-4" />
            <Loader2 v-else class="mr-1.5 size-4 animate-spin" />
            {{ http.processing ? $t('Kuriama...') : $t('Sukurti pareigybę') }}
          </Button>
        </div>
      </div>
    </SectionCard>

    <!-- Regular duty selection view -->
    <template v-else>
      <!-- Search input -->
      <SearchField v-model="searchQuery" :placeholder="$t('Ieškoti pareigybės...')" />

      <!-- Create duty button -->
      <Button
        v-if="canCreateDuty && !curatorGroup"
        variant="outline"
        class="w-full border-dashed"
        @click="openCreateForm"
      >
        <Plus class="mr-2 size-4" />
        {{ $t('Sukurti naują pareigybę') }}
      </Button>

      <!-- Duties list -->
      <ScrollArea class="h-[320px] pr-2 sm:h-[360px]">
        <div class="space-y-2">
          <button
            v-for="duty in sortedDuties"
            :key="duty.id"
            type="button"
            class="group w-full u-panel p-3.5 text-left transition-colors hover:border-foreground/30 hover:bg-foreground/[0.05] sm:p-4 pointer-coarse:py-4"
            @click="selectDuty(duty)"
          >
            <div class="flex items-start gap-3.5">
              <!-- Icon plate -->
              <div
                class="flex size-10 shrink-0 items-center justify-center rounded-md border border-border bg-muted text-muted-foreground transition-colors"
                :class="{
                  'border-status-attention-border bg-status-attention-surface text-status-attention':
                    isEmptyDuty(duty),
                }"
              >
                <DutyIcon class="size-5" />
              </div>

              <!-- Content -->
              <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-2">
                  <p
                    class="min-w-0 text-sm font-semibold text-foreground transition-colors group-hover:text-brand sm:text-base"
                  >
                    <InflectedDutyName :name="duty.name" />
                  </p>
                  <span
                    v-if="isEmptyDuty(duty)"
                    class="shrink-0 rounded-sm border border-status-attention-border bg-status-attention-surface px-2 py-0.5 text-xs font-medium text-status-attention"
                  >
                    {{ $t('Neužimta') }}
                  </span>
                </div>

                <!-- Email -->
                <p v-if="duty.email" class="mt-0.5 truncate text-xs text-muted-foreground">
                  {{ duty.email }}
                </p>

                <div class="mt-2 flex items-center gap-3">
                  <div class="flex items-center gap-1.5 text-xs">
                    <Users class="size-3.5 text-muted-foreground" />
                    <span class="font-semibold text-foreground">
                      {{ duty.current_or_upcoming_users?.length || 0 }}
                    </span>
                  </div>

                  <!-- Current users preview -->
                  <div v-if="duty.current_or_upcoming_users?.length" class="flex -space-x-1.5">
                    <div
                      v-for="user in duty.current_or_upcoming_users.slice(0, 3)"
                      :key="user.id"
                      class="flex size-6 items-center justify-center overflow-hidden border border-background bg-muted text-2xs font-semibold"
                      :title="user.name"
                    >
                      <img
                        v-if="user.profile_photo_path"
                        :src="user.profile_photo_path"
                        :alt="user.name"
                        class="size-full object-cover"
                      />
                      <span v-else>{{ initials(user.name) }}</span>
                    </div>
                    <div
                      v-if="duty.current_or_upcoming_users.length > 3"
                      class="flex size-6 items-center justify-center border border-background bg-muted text-2xs font-semibold"
                    >
                      +{{ duty.current_or_upcoming_users.length - 3 }}
                    </div>
                  </div>
                </div>
              </div>

              <!-- Arrow -->
              <ChevronRight
                class="mt-1 size-4 shrink-0 text-muted-foreground transition-all group-hover:translate-x-0.5 group-hover:text-foreground"
              />
            </div>
          </button>

          <!-- Empty state -->
          <EmptyState
            v-if="sortedDuties.length === 0"
            :mode="searchQuery ? 'no-results' : 'empty'"
            :icon="DutyIcon"
            :title="
              searchQuery
                ? $t('Nerasta pareigybių pagal paiešką')
                : $t('Ši institucija neturi pareigybių')
            "
            :clear-label="searchQuery ? $t('common.clear_search') : undefined"
            :action-label="
              !searchQuery && canCreateDuty ? $t('Sukurti pirmą pareigybę') : undefined
            "
            @clear="clearSearch"
            @action="openCreateForm"
          />
        </div>
      </ScrollArea>
    </template>
  </div>
</template>

<script setup lang="ts">
import { usePage, useHttp } from '@inertiajs/vue3';
import { Users, ChevronRight, Edit3, Plus, ChevronDown, Loader2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, computed, inject, type ComputedRef, type DeepReadonly, useId } from 'vue';
import { toast } from 'vue-sonner';

import DuplicateDutyWarning from '@/Components/AdminForms/DuplicateDutyWarning.vue';
import { useDuplicateDutyCheck } from '@/Components/AdminForms/useDuplicateDutyCheck';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import { DutyIcon, InstitutionIcon } from '@/Components/icons';
import { SectionCard, EmptyState } from '@/Components/Patterns';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Button } from '@/Components/ui/button';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { ScrollArea } from '@/Components/ui/scroll-area';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/Components/ui/select';
import type { useDutyUserWizard } from '@/Composables/useDutyUserWizard';
import { entityText } from '@/Utils/entityText';
import { initials } from '@/Utils/String';

import type { CuratorGroup } from './useDutyWizardSteps';
import { DUTY_WIZARD_CONTEXT } from './wizardContext';

const uid = useId();
const props = defineProps<{
  /** Kuratorius mode: offer just these duties of one padalinys. */
  curatorGroup?: CuratorGroup | null;
}>();

const context = inject(DUTY_WIZARD_CONTEXT, undefined);
const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const dutyTypesRef = inject<ComputedRef<App.Entities.DutyType[]> | App.Entities.DutyType[]>(
  'dutyTypes',
  [],
);

const dutyTypes = computed(() => ('value' in dutyTypesRef ? dutyTypesRef.value : dutyTypesRef));

const page = usePage();
const auth = page.props.auth as { can?: { create?: { duty?: boolean } } };
const canCreateDuty = computed(
  () =>
    Boolean(auth?.can?.create?.duty) &&
    !(wizard.state.institution as { is_external?: boolean } | undefined)?.is_external,
);

const isDutyTypesLoading = computed(() => !dutyTypes.value || dutyTypes.value.length === 0);

const openCreateForm = () => {
  wizard.loadDutyTypes();
  showCreateForm.value = true;
};

const searchQuery = ref('');
const showCreateForm = ref(false);
const showExtraFields = ref(false);

const http = useHttp({
  name: { lt: '', en: '' },
  description: { lt: '', en: '' },
  email: '',
  institution_id: '',
  contacts_grouping: 'none',
  types: [] as string[],
});

const createErrors = computed<Record<string, string[]>>(() => {
  const errs: Record<string, string[]> = {};
  for (const [key, val] of Object.entries(http.errors)) {
    errs[key] = Array.isArray(val) ? val : [val];
  }
  return errs;
});

const resetForm = () => {
  http.reset();
  showExtraFields.value = false;
};

const { matches: duplicateMatches } = useDuplicateDutyCheck(
  () => http.name.lt,
  () => wizard.state.institution?.id ?? null,
);

const cancelCreate = () => {
  showCreateForm.value = false;
  resetForm();
};

const createDuty = () => {
  if (!wizard.state.institution?.id) return;

  http.post(route('api.v1.admin.duties.store'), {
    onSuccess: (response: unknown) => {
      const res = response as
        | { data?: { duty?: App.Entities.Duty }; duty?: App.Entities.Duty }
        | undefined;
      const newDutyData = res?.data?.duty ?? res?.duty;
      if (newDutyData) {
        if (wizard.state.institution) {
          const updatedInstitution = {
            ...wizard.state.institution,
            duties: [...(wizard.state.institution.duties || []), newDutyData],
          } as App.Entities.Institution;
          wizard.setInstitution(updatedInstitution);
        }
        toast.success($t('Pareigybė sėkmingai sukurta'));
        cancelCreate();
      }
    },
    onError: () => {
      toast.error($t('Patikrink formos laukus'));
    },
    onNetworkError: () => {
      toast.error($t('Nepavyko sukurti pareigybės'));
    },
  });
};

const duties = computed(() => {
  if (props.curatorGroup)
    return props.curatorGroup.duties.map(({ duty }) => duty as DeepReadonly<App.Entities.Duty>);

  return wizard.state.institution?.duties || [];
});

const filteredDuties = computed(() => {
  if (!searchQuery.value) return duties.value;
  const query = searchQuery.value.toLowerCase();
  return duties.value.filter(
    (d) =>
      d.name?.toString().toLowerCase().includes(query) || d.email?.toLowerCase().includes(query),
  );
});

const isEmptyDuty = (duty: DeepReadonly<App.Entities.Duty>) =>
  duty.is_active !== false && !duty.current_or_upcoming_users?.length;

const sortedDuties = computed(() => {
  return [...filteredDuties.value].sort((a, b) => {
    const emptyFirst = Number(isEmptyDuty(b)) - Number(isEmptyDuty(a));

    // Old kuratorius duties without people are leftovers, not vacancies.
    return (
      (props.curatorGroup ? -emptyFirst : emptyFirst) ||
      (a.name?.toString() || '').localeCompare(b.name?.toString() || '')
    );
  });
});

const selectDuty = (duty: DeepReadonly<App.Entities.Duty>) => {
  const proceed = () => {
    const institution = props.curatorGroup?.duties.find(
      (candidate) => candidate.duty.id === duty.id,
    )?.institution;
    if (institution) wizard.setInstitution(institution);
    wizard.setDuty(duty);
    wizard.nextStep();
  };

  if (context && wizard.state.duty?.id !== duty.id) context.confirmDiscard(proceed);
  else proceed();
};

const clearSearch = () => {
  searchQuery.value = '';
};

const toggleType = (typeId: string) => {
  const idx = http.types.indexOf(typeId);
  if (idx === -1) {
    http.types.push(typeId);
  } else {
    http.types.splice(idx, 1);
  }
};
</script>
