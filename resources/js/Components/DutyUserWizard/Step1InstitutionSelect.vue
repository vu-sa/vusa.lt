<template>
  <div class="space-y-6">
    <!-- Create Institution Form -->
    <Transition name="fade" mode="out-in">
      <div v-if="showCreateForm" class="space-y-6 u-panel p-4 sm:p-6">
        <div class="flex items-center gap-3 border-b border-border pb-4">
          <div
            class="flex size-9 items-center justify-center rounded-md border border-border bg-muted"
          >
            <Building2 class="size-4 text-foreground" />
          </div>
          <div>
            <h3 class="text-sm font-semibold text-foreground">
              {{ entityText('new', 'institution') }}
            </h3>
            <p class="text-xs text-muted-foreground">
              {{ $t('Užpildyk informaciją apie naują instituciją') }}
            </p>
          </div>
        </div>

        <div class="space-y-4">
          <!-- Name (required) -->
          <div class="space-y-1.5">
            <Label :for="`${uid}-name`" :class="{ 'text-destructive': createErrors['name.lt'] }">
              {{ $t('Pavadinimas') }} *
            </Label>
            <Input
              :id="`${uid}-name`"
              v-model="http.name.lt"
              :placeholder="$t('pvz. Komunikacijos komitetas')"
              :class="{
                'border-destructive focus-visible:ring-destructive': createErrors['name.lt'],
              }"
            />
            <p v-if="createErrors['name.lt']" class="text-xs text-destructive">
              {{ createErrors['name.lt'][0] }}
            </p>
          </div>

          <!-- Tenant (required) -->
          <div class="space-y-1.5">
            <Label :class="{ 'text-destructive': createErrors['tenant_id'] }">
              {{ $t('forms.fields.tenant') }} *
            </Label>
            <Select v-model="http.tenant_id">
              <SelectTrigger
                :class="{
                  'border-destructive focus-visible:ring-destructive': createErrors['tenant_id'],
                }"
              >
                <SelectValue :placeholder="$t('Pasirinkti padalinį...')" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem v-for="tenant in assignableTenants" :key="tenant.id" :value="tenant.id">
                  {{ tenant.shortname }}
                </SelectItem>
              </SelectContent>
            </Select>
            <p v-if="createErrors['tenant_id']" class="text-xs text-destructive">
              {{ createErrors['tenant_id'][0] }}
            </p>
          </div>

          <!-- Institution Types -->
          <div v-if="institutionTypes.length > 0" class="space-y-2">
            <Label>{{ $t('Institucijos tipas') }}</Label>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="type in institutionTypes"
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
            <p class="text-xs text-muted-foreground">
              {{ $t('Tipas nustato ar institucija bus rodoma viešai') }}
            </p>
          </div>

          <!-- Additional fields (collapsible) -->
          <Collapsible v-model:open="showAdditionalFields" class="border border-border">
            <CollapsibleTrigger as-child>
              <Button variant="ghost" class="w-full justify-between px-3 font-medium">
                <span class="text-xs">{{ $t('Papildoma informacija') }}</span>
                <ChevronDown
                  class="size-4 transition-transform"
                  :class="{ 'rotate-180': showAdditionalFields }"
                />
              </Button>
            </CollapsibleTrigger>
            <CollapsibleContent class="mt-1 space-y-4 border-t border-border p-3 pt-0">
              <!-- Short name -->
              <div class="space-y-1.5 pt-2">
                <Label :for="`${uid}-short-name`">{{ $t('Trumpinys') }}</Label>
                <Input
                  :id="`${uid}-short-name`"
                  v-model="http.short_name.lt"
                  :placeholder="$t('pvz. VU SA FSF')"
                />
              </div>

              <!-- Email -->
              <div class="space-y-1.5">
                <Label
                  :for="`${uid}-email`"
                  :class="{ 'text-destructive': createErrors['email'] }"
                  >{{ $t('El. paštas') }}</Label
                >
                <Input
                  :id="`${uid}-email`"
                  v-model="http.email"
                  type="email"
                  placeholder="institucija@vusa.lt"
                  :class="{ 'border-destructive': createErrors['email'] }"
                />
                <p v-if="createErrors['email']" class="text-xs text-destructive">
                  {{ createErrors['email'][0] }}
                </p>
              </div>

              <!-- Phone -->
              <div class="space-y-1.5">
                <Label :for="`${uid}-phone`">{{ $t('Telefonas') }}</Label>
                <Input :id="`${uid}-phone`" v-model="http.phone" placeholder="+370 600 00000" />
              </div>
            </CollapsibleContent>
          </Collapsible>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-between border-t border-border pt-4">
          <Button variant="ghost" :disabled="http.processing" @click="cancelCreate">
            {{ $t('common.cancel') }}
          </Button>
          <Button variant="brand" :disabled="http.processing" @click="createInstitution">
            <Loader2 v-if="http.processing" class="mr-2 size-4 animate-spin" />
            {{ http.processing ? $t('Kuriama...') : $t('Sukurti ir tęsti') }}
          </Button>
        </div>
      </div>

      <!-- Institution List -->
      <div v-else class="space-y-5">
        <!-- Search input -->
        <SearchField v-model="searchQuery" :placeholder="$t('Ieškoti institucijos...')" />

        <!-- Results list -->
        <ScrollArea class="h-[360px] pr-2 sm:h-[400px]">
          <div class="space-y-6">
            <!-- Institutions needing attention (prioritized) -->
            <div v-if="filteredAttentionInstitutions.length > 0" class="space-y-3">
              <div class="flex items-center gap-2">
                <AlertTriangle class="size-4 text-status-attention" />
                <h3 class="text-xs font-semibold tracking-wider text-status-attention uppercase">
                  {{ $t('Reikia dėmesio') }}
                </h3>
                <Badge variant="warning" class="tabular-nums">
                  {{ filteredAttentionInstitutions.length }}
                </Badge>
              </div>

              <div class="space-y-2">
                <button
                  v-for="institution in filteredAttentionInstitutions"
                  :key="institution.id"
                  type="button"
                  class="group w-full rounded-lg border border-status-attention-border bg-status-attention-surface/30 p-3.5 text-left transition-colors hover:bg-status-attention-surface/60 sm:p-4 pointer-coarse:py-4"
                  @click="selectInstitution(institution)"
                >
                  <div class="flex items-center gap-3.5">
                    <div
                      class="flex size-11 shrink-0 items-center justify-center rounded-md border border-status-attention-border bg-background"
                    >
                      <img
                        v-if="institution.logo_url"
                        :src="institution.logo_url"
                        :alt="String(institution.name)"
                        class="size-9 object-contain"
                      />
                      <Building2 v-else class="size-5 text-status-attention" />
                    </div>
                    <div class="min-w-0 flex-1">
                      <p
                        class="truncate text-sm font-semibold text-foreground transition-colors group-hover:text-brand sm:text-base"
                      >
                        <InstitutionName
                          :name="getTranslatedValue(institution.name)"
                          :archived="institution.is_active === false"
                          native-title
                        />
                      </p>
                      <div class="mt-1 flex flex-wrap items-center gap-2">
                        <Badge v-if="institution.tenant?.shortname" variant="secondary">
                          {{ institution.tenant.shortname }}
                        </Badge>
                        <Badge variant="warning">
                          {{ getInstitutionStatus(institution).label }}
                        </Badge>
                      </div>
                    </div>
                    <ChevronRight
                      class="size-4 shrink-0 text-muted-foreground transition-all group-hover:translate-x-0.5 group-hover:text-foreground"
                    />
                  </div>
                </button>
              </div>
            </div>

            <!-- Other institutions -->
            <div v-if="filteredOtherInstitutions.length > 0" class="space-y-3">
              <div class="flex items-center gap-2">
                <Building2 class="size-4 text-muted-foreground" />
                <h3 class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                  {{ entityText('all', 'institution') }}
                </h3>
                <Badge variant="secondary" class="tabular-nums">
                  {{ filteredOtherInstitutions.length }}
                </Badge>
              </div>

              <div class="space-y-2">
                <button
                  v-for="institution in filteredOtherInstitutions"
                  :key="institution.id"
                  type="button"
                  class="group w-full u-panel p-3.5 text-left transition-colors hover:border-foreground/30 hover:bg-foreground/[0.05] sm:p-4 pointer-coarse:py-4"
                  @click="selectInstitution(institution)"
                >
                  <div class="flex items-center gap-3.5">
                    <div
                      class="flex size-11 shrink-0 items-center justify-center rounded-md border border-border bg-muted"
                    >
                      <img
                        v-if="institution.logo_url"
                        :src="institution.logo_url"
                        :alt="String(institution.name)"
                        class="size-9 object-contain"
                      />
                      <Building2 v-else class="size-5 text-muted-foreground" />
                    </div>
                    <div class="min-w-0 flex-1">
                      <p
                        class="truncate text-sm font-semibold text-foreground transition-colors group-hover:text-brand sm:text-base"
                      >
                        <InstitutionName
                          :name="getTranslatedValue(institution.name)"
                          :archived="institution.is_active === false"
                          native-title
                        />
                      </p>
                      <div class="mt-1 flex flex-wrap items-center gap-2">
                        <Badge v-if="institution.tenant?.shortname" variant="secondary">
                          {{ institution.tenant.shortname }}
                        </Badge>
                        <Badge
                          v-if="(institution as { is_external?: boolean }).is_external"
                          variant="outline"
                        >
                          {{ $t('forms.fields.external_duty_badge') }}
                        </Badge>
                        <span
                          v-if="institution.duties?.length"
                          class="flex items-center gap-1 text-xs text-muted-foreground"
                        >
                          <Users class="size-3" />
                          {{ institution.duties.length }} {{ $t('pareigybės') }}
                        </span>
                        <span
                          v-if="getLongStayingUsersCount(institution) > 0"
                          class="text-xs text-muted-foreground"
                        >
                          {{ $t('Ilgai esančių:') }} {{ getLongStayingUsersCount(institution) }}
                        </span>
                      </div>
                    </div>
                    <ChevronRight
                      class="size-4 shrink-0 text-muted-foreground transition-all group-hover:translate-x-0.5 group-hover:text-foreground"
                    />
                  </div>
                </button>
              </div>
            </div>

            <!-- Empty state -->
            <EmptyState
              v-if="!hasResults"
              mode="no-results"
              :title="$t('Nerasta institucijų pagal paiešką')"
              :clear-label="$t('common.clear_search')"
              @clear="clearSearch"
            />
          </div>
        </ScrollArea>

        <!-- Create new institution button -->
        <div v-if="canCreateInstitution" class="border-t border-border pt-4">
          <Button variant="outline" class="w-full" @click="openCreateForm">
            <Plus class="mr-2 size-4" />
            {{ $t('Sukurti naują instituciją') }}
          </Button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup lang="ts">
import { usePage, useHttp } from '@inertiajs/vue3';
import {
  Building2,
  ChevronRight,
  Users,
  AlertTriangle,
  Plus,
  ChevronDown,
  Loader2,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, computed, inject, useId } from 'vue';
import { toast } from 'vue-sonner';

import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Badge } from '@/Components/ui/badge';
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
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { entityText } from '@/Utils/entityText';

import { DUTY_WIZARD_CONTEXT } from './wizardContext';

const uid = useId();
const props = defineProps<{
  institutions: App.Entities.Institution[];
}>();

const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const assignableTenants = inject<App.Entities.Tenant[]>('assignableTenants', []);
const institutionTypes = inject<App.Entities.InstitutionType[]>('institutionTypes', []);
const addInstitution = inject<(institution: App.Entities.Institution) => void>('addInstitution');

const page = usePage();
const { auth } = page.props;

// Search state
const searchQuery = ref('');

// Creation mode
const showCreateForm = ref(false);

// Form state via useHttp
const http = useHttp({
  name: { lt: '', en: '' },
  short_name: { lt: '', en: '' },
  tenant_id: '',
  types: [] as string[],
  email: '',
  phone: '',
  is_active: true,
});

// Normalize form errors
const createErrors = computed<Record<string, string[]>>(() => {
  const errs: Record<string, string[]> = {};
  for (const [key, val] of Object.entries(http.errors)) {
    errs[key] = Array.isArray(val) ? val : [val];
  }
  return errs;
});

// Additional fields expanded
const showAdditionalFields = ref(false);

// Check permission for creating institutions
const canCreateInstitution = computed(() => Boolean(auth?.can?.create?.institution));

const getInstitutionStatus = (institution: App.Entities.Institution) => {
  const duties = institution.duties || [];

  if (duties.length === 0) {
    return { needsAttention: true, reason: 'no_duties', label: entityText('none', 'duty') };
  }

  const emptyDuties = duties.filter((d) => !d.current_or_upcoming_users?.length);
  if (emptyDuties.length > 0) {
    return {
      needsAttention: true,
      reason: 'empty_duties',
      label: `${$t('Tuščių pareigybių: ')}${emptyDuties.length}`,
    };
  }

  return { needsAttention: false, reason: null, label: null };
};

const getLongStayingUsersCount = (institution: App.Entities.Institution): number => {
  const duties = institution.duties || [];
  const twoYearsAgo = new Date();
  twoYearsAgo.setFullYear(twoYearsAgo.getFullYear() - 2);

  let count = 0;
  for (const duty of duties) {
    for (const user of duty.current_or_upcoming_users || []) {
      const { pivot } = user;
      if (pivot?.start_date) {
        const startDate = new Date(pivot.start_date);
        if (startDate < twoYearsAgo) {
          count++;
        }
      }
    }
  }
  return count;
};

// Institutions that need attention (prioritized)
const institutionsNeedingAttention = computed(() => {
  return props.institutions
    .filter((i) => getInstitutionStatus(i).needsAttention)
    .sort((a, b) => {
      const priority: Record<string, number> = { no_duties: 0, empty_duties: 1 };
      const aStatus = getInstitutionStatus(a);
      const bStatus = getInstitutionStatus(b);
      return (priority[aStatus.reason || ''] ?? 2) - (priority[bStatus.reason || ''] ?? 2);
    });
});

const otherInstitutions = computed(() => {
  const attentionIds = new Set(institutionsNeedingAttention.value.map((i) => i.id));
  return props.institutions.filter((i) => !attentionIds.has(i.id));
});

const filterBySearch = (institutions: App.Entities.Institution[]) => {
  if (!searchQuery.value) return institutions;
  const query = searchQuery.value.toLowerCase();
  return institutions.filter(
    (i) =>
      i.name?.toString().toLowerCase().includes(query) ||
      i.short_name?.toString().toLowerCase().includes(query),
  );
};

const filteredAttentionInstitutions = computed(() =>
  filterBySearch(institutionsNeedingAttention.value),
);
const filteredOtherInstitutions = computed(() => filterBySearch(otherInstitutions.value));

const hasResults = computed(
  () =>
    filteredAttentionInstitutions.value.length > 0 || filteredOtherInstitutions.value.length > 0,
);

const context = inject(DUTY_WIZARD_CONTEXT, undefined);

const selectInstitution = (institution: App.Entities.Institution) => {
  const proceed = () => {
    wizard.setInstitution(institution);
    wizard.nextStep();
  };

  if (context && wizard.state.institution?.id !== institution.id) context.confirmDiscard(proceed);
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

const openCreateForm = () => {
  showCreateForm.value = true;
  http.clearErrors();
};

const cancelCreate = () => {
  showCreateForm.value = false;
  http.reset();
  showAdditionalFields.value = false;
};

const validateCreateForm = (): boolean => {
  http.clearErrors();

  if (!http.name.lt?.trim()) {
    http.setError('name.lt', $t('Pavadinimas yra privalomas'));
  }

  if (!http.tenant_id) {
    http.setError('tenant_id', $t('Padalinys yra privalomas'));
  }

  return !http.hasErrors;
};

const createInstitution = () => {
  if (!validateCreateForm()) return;

  http.post(route('api.v1.admin.institutions.store'), {
    onSuccess: (response: unknown) => {
      const res = response as
        | {
            data?: { institution?: App.Entities.Institution };
            institution?: App.Entities.Institution;
          }
        | undefined;
      const institution = res?.data?.institution ?? res?.institution;
      if (institution) {
        addInstitution?.(institution);
        toast.success($t('Institucija sėkmingai sukurta'));
        cancelCreate();
      }
    },
    onError: () => {
      toast.error($t('Patikrink formos laukus'));
    },
    onNetworkError: () => {
      toast.error($t('Nepavyko sukurti institucijos'));
    },
  });
};
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition:
    opacity 0.15s ease,
    transform 0.15s ease;
}

.fade-enter-from {
  opacity: 0;
  transform: translateX(8px);
}

.fade-leave-to {
  opacity: 0;
  transform: translateX(-8px);
}
</style>
