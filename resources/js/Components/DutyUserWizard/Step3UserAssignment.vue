<template>
  <div class="space-y-6">
    <!-- Loading state while the step's lazily-loaded data arrives -->
    <div v-if="isLoadingStepData" class="flex flex-col items-center justify-center py-12 space-y-3">
      <Loader2 class="size-6 animate-spin text-brand" />
      <div class="text-center">
        <p class="font-semibold text-sm text-foreground">
          {{ $t('Kraunami duomenys...') }}
        </p>
        <p class="text-xs text-muted-foreground">
          {{ $t('Prašome palaukti') }}
        </p>
      </div>
    </div>

    <template v-else>
      <!-- Selected duty header -->
      <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 sm:p-4 border border-border bg-muted/40">
        <div class="flex items-center gap-3 min-w-0">
          <div class="flex size-9 items-center justify-center border border-border bg-background shrink-0">
            <DutyIcon class="size-4 text-foreground" />
          </div>
          <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
              {{ $t('Pasirinkta pareigybė') }}
            </p>
            <p class="min-w-0 font-semibold text-sm text-foreground truncate">
              <InflectedDutyName v-if="wizard.state.duty" :name="wizard.state.duty.name" />
            </p>
            <p class="text-xs text-muted-foreground truncate">
              {{ wizard.state.institution?.name }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-4">
          <div v-if="wizard.state.duty?.places_to_occupy != null || isExternalDuty" class="text-right">
            <template v-if="wizard.state.duty?.places_to_occupy != null">
              <p class="text-[11px] text-muted-foreground font-medium">
                {{ $t('Vietų skaičius') }}
              </p>
              <p class="font-semibold text-sm text-foreground" data-testid="wizard-seat-count">
                {{ wizard.state.duty.places_to_occupy }}
              </p>
            </template>
            <p v-if="isExternalDuty" class="text-[11px] text-muted-foreground">
              {{ $t('forms.fields.tenant_quota') }}: {{ tenantQuota ?? '∞' }}
            </p>
          </div>
          <Button variant="outline" size="sm" @click="wizard.previousStep()">
            <Edit3 class="size-3.5 mr-1.5" />
            {{ $t('Keisti') }}
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Left: Current members -->
        <div class="space-y-3.5">
          <div class="flex items-center justify-between">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-foreground flex items-center gap-2">
              <UserMinus class="size-4 text-muted-foreground" />
              {{ $t('Dabartiniai nariai') }}
              <span class="inline-flex items-center border border-border bg-muted px-1.5 py-0.5 text-[10px] font-semibold text-muted-foreground">
                {{ currentUsers.length }}
              </span>
            </h3>
          </div>

          <ScrollArea class="h-[240px] sm:h-[280px] pr-2">
            <div class="space-y-2">
              <!-- Remaining users -->
              <div
                v-for="user in remainingCurrentUsers"
                :key="user.id"
                class="flex items-center gap-3 p-3 border border-border bg-card hover:bg-muted/40 transition-colors group pointer-coarse:py-3.5"
              >
                <div class="size-8 border border-border bg-muted flex items-center justify-center overflow-hidden shrink-0">
                  <img
                    v-if="user.profile_photo_path"
                    :src="user.profile_photo_path"
                    :alt="user.name"
                    class="size-full object-cover"
                  >
                  <span v-else class="text-xs font-semibold text-muted-foreground">{{ initials(user.name) }}</span>
                </div>
                <div class="flex-1 min-w-0">
                  <p class="font-semibold text-sm truncate text-foreground">
                    {{ user.name }}
                  </p>
                  <p class="text-xs text-muted-foreground truncate">
                    {{ user.email }}
                  </p>
                  <p v-if="isUpcoming(user.id)" class="text-xs text-muted-foreground" data-slot="holder-upcoming">
                    {{ $t('Pradės :date', { date: formatDateForDisplay(wizard.holderFacts.value.get(user.id)!.startDate!) }) }}
                  </p>
                </div>
                <span
                  v-if="wizard.holderFacts.value.get(user.id)?.exOfficioOnly"
                  class="shrink-0 border border-border px-1.5 py-0.5 text-xs text-muted-foreground"
                  :title="$t('forms.fields.ex_officio_period_managed')"
                  data-slot="holder-ex-officio"
                >
                  {{ $t('forms.fields.ex_officio_badge') }}
                </span>
                <Button
                  v-else
                  variant="ghost"
                  size="icon"
                  class="size-8 text-destructive hover:text-destructive hover:bg-destructive/10 pointer-coarse:size-11"
                  :title="$t('Pašalinti narį')"
                  @click="handleRemoveUser(user)"
                >
                  <UserMinus class="size-4" />
                </Button>
              </div>

              <!-- Users being removed -->
              <div
                v-for="change in usersToRemove"
                :key="change.userId"
                class="flex items-center gap-3 p-3 border border-destructive/30 bg-destructive/5"
              >
                <div class="size-8 border border-destructive/30 bg-destructive/10 flex items-center justify-center overflow-hidden shrink-0">
                  <img
                    v-if="change.userPhoto"
                    :src="change.userPhoto"
                    :alt="change.userName"
                    class="size-full object-cover opacity-50"
                  >
                  <span v-else class="text-xs font-semibold text-destructive">{{ initials(change.userName) }}</span>
                </div>
                <div class="flex-1 min-w-0">
                  <p class="font-semibold text-sm text-destructive line-through truncate">
                    {{ change.userName }}
                  </p>
                  <div class="mt-1 grid max-w-64 gap-1">
                    <Label :for="`remove-end-${change.userId}`" class="text-xs text-muted-foreground">{{ $t('forms.fields.duty_end_date') }}</Label>
                    <DatePicker
                      :id="`remove-end-${change.userId}`"
                      :model-value="change.endDate"
                      :locale
                      @update:model-value="(date) => updateChangeDate(change.userId, 'endDate', date)"
                    />
                  </div>
                </div>
                <Button
                  variant="ghost"
                  size="icon"
                  class="size-8 pointer-coarse:size-11"
                  :title="$t('Atšaukti pašalinimą')"
                  @click="cancelRemoval(change.userId)"
                >
                  <X class="size-4" />
                </Button>
              </div>

              <!-- Empty state -->
              <div v-if="currentUsers.length === 0" class="text-center py-8 text-muted-foreground border border-dashed border-border p-4">
                <p class="text-xs">
                  {{ $t('Ši pareigybė neturi narių') }}
                </p>
              </div>
            </div>
          </ScrollArea>
        </div>

        <div class="space-y-3.5">
          <p
            v-if="quotaReached"
            role="status"
            class="flex items-center gap-1.5 border border-status-attention-border bg-status-attention-surface/40 p-2 text-xs text-status-attention"
          >
            <AlertTriangle class="size-3.5 shrink-0" />
            {{ $t('Pasiekta padalinio kvota') }}
          </p>
          <p v-if="wizard.quotaExceeded.value" class="text-xs text-destructive">
            {{ $t('dutiables.assign.quota_exceeded', { quota: String(tenantQuota) }) }}
          </p>
          <h3 v-if="!quotaReached || usersToAdd.length" class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-foreground">
            <UserPlus class="size-4 text-muted-foreground" />
            {{ quotaReached ? $t('Pridedami nariai') : $t('Pridėti narius') }}
            <span v-if="usersToAdd.length" class="border border-status-success-border bg-status-success-surface px-1.5 py-0.5 text-status-success">
              {{ usersToAdd.length }}
            </span>
          </h3>

          <!-- User search -->
          <div v-if="!quotaReached" class="space-y-1">
            <div class="relative h-10">
              <Search class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
              <Input
                v-model="userSearchQuery"
                :placeholder="$t('Įvesk vardą arba el. paštą...')"
                class="pl-9 pr-8 h-10"
                @focus="showUserSearch = true"
              />
              <Button
                v-if="userSearchQuery"
                variant="ghost"
                size="icon"
                class="absolute right-1 top-1/2 -translate-y-1/2 size-8"
                @click="userSearchQuery = ''"
              >
                <X class="size-3.5" />
              </Button>

              <!-- Search dropdown -->
              <div
                v-if="showUserSearch && userSearchQuery.length >= 2"
                class="absolute top-full left-0 right-0 z-50 mt-1 max-h-52 overflow-y-auto border border-border bg-popover divide-y divide-border"
              >
                <button
                  v-for="user in availableUsers"
                  :key="user.id"
                  type="button"
                  class="w-full flex items-center gap-3 p-3 text-left hover:bg-accent transition-colors pointer-coarse:py-3.5"
                  @click="handleAddUser(user)"
                >
                  <div class="size-8 border border-border bg-muted flex items-center justify-center overflow-hidden shrink-0">
                    <img
                      v-if="user.profile_photo_path"
                      :src="user.profile_photo_path"
                      :alt="user.name"
                      class="size-full object-cover"
                    >
                    <span v-else class="text-xs font-semibold text-muted-foreground">{{ initials(user.name) }}</span>
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="flex items-center gap-1.5 font-semibold text-sm truncate text-foreground">
                      {{ user.name }}
                      <Badge v-if="user.duties_count === 0" variant="outline" class="text-[10px] shrink-0">
                        {{ $t('users.no_tenant') }}
                      </Badge>
                      <Badge v-else-if="user.tenants?.length" variant="secondary" class="text-[10px] shrink-0">
                        {{ user.tenants.join(', ') }}
                      </Badge>
                    </p>
                    <p class="text-xs text-muted-foreground truncate">
                      {{ user.email }}
                    </p>
                  </div>
                  <Plus class="size-4 text-foreground shrink-0" />
                </button>

                <div v-if="isSearchingUsers" class="p-4 text-center text-xs text-muted-foreground flex items-center justify-center gap-2">
                  <Loader2 class="size-3.5 animate-spin" />
                  {{ $t('Ieškoma...') }}
                </div>
                <div v-else-if="availableUsers.length === 0" class="p-4 text-center text-xs text-muted-foreground">
                  {{ $t('Nerasta naudotojų') }}
                </div>
              </div>
            </div>
            <p v-if="!userSearchQuery && !showUserSearch" class="text-xs text-muted-foreground">
              {{ $t('Pradėk rašyti, kad rastum naudotoją') }}
            </p>
          </div>

          <!-- Users being added -->
          <div v-if="usersToAdd.length || !quotaReached">
            <div class="space-y-2">
              <div
                v-for="change in usersToAdd"
                :key="change.userId"
                class="@container p-3 border border-status-success-border bg-status-success-surface/20"
              >
                <div class="flex items-center gap-3">
                  <div class="size-8 border border-status-success-border bg-status-success-surface flex items-center justify-center overflow-hidden shrink-0">
                    <img
                      v-if="change.userPhoto"
                      :src="change.userPhoto"
                      :alt="change.userName"
                      class="size-full object-cover"
                    >
                    <span v-else class="text-xs font-semibold text-status-success">{{ initials(change.userName) }}</span>
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="font-semibold text-sm truncate text-foreground">
                      {{ change.userName }}
                      <Badge v-if="change.isNewUser" variant="outline" class="ml-1 text-[10px]">
                        {{ $t('Naujas') }}
                      </Badge>
                    </p>
                    <p class="text-xs text-muted-foreground truncate">
                      {{ change.userEmail }}
                    </p>
                  </div>
                  <Button
                    variant="ghost"
                    size="icon"
                    class="size-8 pointer-coarse:size-11"
                    :title="$t('Atšaukti pridėjimą')"
                    @click="cancelAddition(change.userId)"
                  >
                    <X class="size-4" />
                  </Button>
                </div>

                <div class="mt-3 grid gap-2 @min-[23rem]:grid-cols-2">
                  <div class="grid min-w-0 content-start gap-1">
                    <Label :for="`add-start-${change.userId}`" class="text-xs text-muted-foreground">{{ $t('forms.fields.duty_start_date') }}</Label>
                    <DatePicker
                      :id="`add-start-${change.userId}`"
                      :model-value="change.startDate"
                      :locale
                      :aria-invalid="hasDateError(change) || !change.startDate"
                      @update:model-value="(date) => updateChangeDate(change.userId, 'startDate', date)"
                    />
                  </div>
                  <div class="grid min-w-0 content-start gap-1">
                    <Label :for="`add-end-${change.userId}`" class="text-xs text-muted-foreground">{{ $t('forms.fields.duty_end_date') }}</Label>
                    <DatePicker
                      :id="`add-end-${change.userId}`"
                      :model-value="change.endDate"
                      :locale
                      :aria-invalid="hasDateError(change)"
                      clearable
                      @update:model-value="(date) => updateChangeDate(change.userId, 'endDate', date)"
                    />
                  </div>
                </div>
                <!-- Date error message -->
                <p v-if="hasDateError(change)" class="text-xs text-destructive mt-1 flex items-center gap-1">
                  <AlertTriangle class="size-3.5" />
                  {{ $t('Pabaigos data negali būti ankstesnė nei pradžios data') }}
                </p>
              </div>

              <!-- Empty state -->
              <div v-if="usersToAdd.length === 0" class="text-center py-6 text-muted-foreground border border-dashed border-border p-4">
                <UserPlus class="size-6 mx-auto mb-1.5 opacity-50" />
                <p class="text-xs">
                  {{ $t('Ieškok ir pridėk narius') }}
                </p>
              </div>
            </div>
          </div>

          <!-- Create new user inline -->
          <div v-if="canCreateUser && !quotaReached" class="pt-2">
            <Collapsible v-model:open="showNewUserForm">
              <CollapsibleTrigger as-child>
                <Button variant="outline" size="sm" class="w-full">
                  <Plus class="size-3.5 mr-1.5" />
                  {{ $t('Sukurti naują naudotoją') }}
                </Button>
              </CollapsibleTrigger>
              <CollapsibleContent class="mt-2 space-y-3 bg-muted/20 p-3.5">
                <div class="space-y-1.5">
                  <Label class="text-xs font-semibold">{{ $t('Vardas ir pavardė') }} *</Label>
                  <Input v-model="newUser.name" :placeholder="$t('Jonas Jonaitis')" class="h-8" />
                </div>
                <div class="space-y-1.5">
                  <Label class="text-xs font-semibold">{{ $t('El. paštas') }} <span class="font-normal text-muted-foreground">{{ $t('(neprivaloma)') }}</span></Label>
                  <Input v-model="newUser.email" type="email" placeholder="jonas@stud.vu.lt" class="h-8" />
                </div>
                <div class="space-y-1.5">
                  <Label class="text-xs font-semibold">{{ $t('Telefonas') }}</Label>
                  <Input v-model="newUser.phone" placeholder="+370 600 00000" class="h-8" />
                </div>
                <DuplicateUserWarning :matches="duplicateMatches" show-use-action @use="useExistingProfile" />
                <div class="flex gap-2 pt-1">
                  <Button
                    size="sm"
                    variant="brand"
                    :disabled="!newUser.name"
                    @click="createNewUser"
                  >
                    <Check class="size-3.5 mr-1" />
                    {{ $t('Pridėti') }}
                  </Button>
                  <Button variant="ghost" size="sm" @click="showNewUserForm = false">
                    {{ $t('Atšaukti') }}
                  </Button>
                </div>
              </CollapsibleContent>
            </Collapsible>
          </div>
        </div>
      </div>

      <!-- Summary footer -->
      <div v-if="wizard.hasChanges.value" class="flex flex-wrap items-center justify-between gap-3 p-3.5 border border-border bg-muted/40">
        <div class="flex items-center gap-4 text-xs font-semibold">
          <span v-if="usersToAdd.length > 0" class="text-status-success flex items-center gap-1">
            <UserPlus class="size-3.5" />
            +{{ usersToAdd.length }}
          </span>
          <span v-if="usersToRemove.length > 0" class="text-destructive flex items-center gap-1">
            <UserMinus class="size-3.5" />
            -{{ usersToRemove.length }}
          </span>
          <Separator orientation="vertical" class="h-4" />
          <span class="text-muted-foreground font-normal">
            {{ $t('Narių po pakeitimų:') }}
            <strong class="text-foreground ml-1">{{ wizard.projectedUserCount.value }}</strong>
          </span>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, inject, watch } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';
import { usePage } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import {
  Search,
  UserPlus,
  UserMinus,
  X,
  Edit3,
  Plus,
  Check,
  AlertTriangle,
  Loader2,
} from '@lucide/vue';

import { DatePicker } from '@/Components/ui/date-picker';
import { Input } from '@/Components/ui/input';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { ScrollArea } from '@/Components/ui/scroll-area';
import { Separator } from '@/Components/ui/separator';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { Label } from '@/Components/ui/label';
import DuplicateUserWarning from '@/Components/AdminForms/DuplicateUserWarning.vue';
import { apiRequest, useApi } from '@/Composables/useApi';
import { useDuplicateUserCheck } from '@/Components/AdminForms/useDuplicateUserCheck';
import { formatDateForDisplay } from '@/Composables/useDutyUserWizard';
import { todayIso } from '@/Utils/dateTime';
import type { useDutyUserWizard, DutyCadenceDates, UserChange, NewUserData } from '@/Composables/useDutyUserWizard';
import { DutyIcon } from '@/Components/icons';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import { initials } from '@/Utils/String';

const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;

const page = usePage();
const { auth } = page.props;

const locale = computed(() => page.props.app?.locale);
const loadingCadences = ref(false);
const isLoadingStepData = computed(() => wizard.state.loading.stepData || loadingCadences.value);

watch(() => wizard.state.duty?.id, async (dutyId, _, onCleanup) => {
  if (!dutyId) return;

  const request = new AbortController();
  onCleanup(() => request.abort());
  loadingCadences.value = true;
  try {
    const response = await apiRequest<DutyCadenceDates[]>(route('api.v1.admin.duties.cadences', dutyId), {
      signal: request.signal,
    });

    if (!request.signal.aborted) {
      wizard.setCadences(response.data ?? []);
    }
  }
  catch (error) {
    if (!request.signal.aborted) throw error;
  }
  finally {
    if (!request.signal.aborted) {
      loadingCadences.value = false;
    }
  }
}, { immediate: true });

const userSearchQuery = ref('');
const showUserSearch = ref(false);

interface UserSearchResult {
  id: string;
  name: string;
  email: string;
  profile_photo_path: string | null;
  duties_count: number;
  tenants: string[];
}

const userSearchUrl = ref('');
const { data: searchedUsers, isFetching: isSearchingUsers, execute: executeUserSearch } = useApi<UserSearchResult[]>(
  userSearchUrl,
  { immediate: false, showErrorToast: false },
);

const runUserSearch = useDebounceFn(() => {
  if (userSearchQuery.value.trim().length < 2) {
    userSearchUrl.value = '';
    return;
  }

  const params = new URLSearchParams({
    search: userSearchQuery.value.trim(),
    purpose: 'duty-member',
  });
  userSearchUrl.value = `${route('api.v1.admin.users.search')}?${params.toString()}`;
  executeUserSearch();
}, 300);

watch(userSearchQuery, runUserSearch);

const showNewUserForm = ref(false);
const newUser = ref<NewUserData>({
  name: '',
  email: '',
  phone: '',
});

const { currentUsers, quotaReached } = wizard;
const isExternalDuty = computed(() => Boolean(wizard.quota.value));
const tenantQuota = computed(() => wizard.quota.value?.limit ?? null);

watch(quotaReached, (reached) => {
  if (reached) {
    userSearchQuery.value = '';
    showUserSearch.value = false;
    showNewUserForm.value = false;
  }
});

const availableUsers = computed(() => {
  const currentUserIds = currentUsers.value.map(u => u.id);
  const addedUserIds = wizard.state.userChanges
    .filter(c => c.action === 'add')
    .map(c => c.userId);

  const excludeIds = new Set([...currentUserIds, ...addedUserIds]);

  return (searchedUsers.value ?? []).filter(u => !excludeIds.has(u.id));
});

const usersToAdd = computed(() => {
  return wizard.state.userChanges.filter(c => c.action === 'add');
});

const usersToRemove = computed(() => {
  return wizard.state.userChanges.filter(c => c.action === 'remove');
});

const remainingCurrentUsers = computed(() => {
  const removeIds = new Set(usersToRemove.value.map(c => c.userId));
  return currentUsers.value.filter(u => !removeIds.has(u.id));
});

const handleAddUser = (user: UserSearchResult) => {
  if (quotaReached.value) return;
  wizard.addUserToAdd({
    id: user.id,
    name: user.name,
    email: user.email,
    profile_photo_path: user.profile_photo_path,
  } as App.Entities.User);
  userSearchQuery.value = '';
  showUserSearch.value = false;
};

const handleRemoveUser = (user: Parameters<typeof wizard.addUserToRemove>[0]) => {
  wizard.addUserToRemove(user, todayIso());
};

const isUpcoming = (userId: string) => {
  const startDate = wizard.holderFacts.value.get(userId)?.startDate;
  return Boolean(startDate && startDate > todayIso());
};

const cancelRemoval = (userId: string) => {
  wizard.removeUserChange(userId);
};

const cancelAddition = (userId: string) => {
  wizard.removeUserChange(userId);
};

const updateChangeDate = (userId: string, field: 'startDate' | 'endDate', date?: Date) => {
  const value = date?.toISOString().slice(0, 10);
  wizard.updateUserChange(userId, field === 'startDate' ? { startDate: value } : { endDate: value ?? null });
};

const createNewUser = () => {
  if (quotaReached.value || !newUser.value.name) return;

  const tempId = `new-${Date.now()}`;

  wizard.addNewUserToCreate({ ...newUser.value, temp_id: tempId });

  const tempUser = {
    id: tempId,
    name: newUser.value.name,
    email: newUser.value.email,
    profile_photo_path: null,
  } as App.Entities.User;

  wizard.addUserToAdd(tempUser);

  wizard.updateUserChange(tempId, { isNewUser: true });

  newUser.value = { name: '', email: '', phone: '' };
  showNewUserForm.value = false;
};

const { matches: duplicateMatches } = useDuplicateUserCheck(
  () => newUser.value.name ?? '',
  () => newUser.value.email ?? '',
);

const useExistingProfile = (match: { id: string; name: string }) => {
  if (quotaReached.value) return;

  wizard.addUserToAdd({ id: match.id, name: match.name, profile_photo_path: null } as App.Entities.User);

  newUser.value = { name: '', email: '', phone: '' };
  showNewUserForm.value = false;
};

const canCreateUser = computed(() => Boolean(auth?.can?.create?.user));

const hasDateError = (change: UserChange) => {
  if (change.action !== 'add' || !change.startDate || !change.endDate) return false;
  return new Date(change.endDate) < new Date(change.startDate);
};
</script>
