<template>
  <Dialog v-model:open="open">
    <DialogContent
      class="gap-0 p-0 sm:max-w-md"
      data-slot="impersonate-dialog"
      :aria-describedby="undefined"
    >
      <DialogHeader class="gap-3 border-b border-border px-6 pt-6 pb-4">
        <DialogTitle>{{ $t('Apsimesti nariu') }}</DialogTitle>
        <SearchField
          v-model="searchQuery"
          :loading="searching"
          :placeholder="$t('Ieškok pagal vardą, el. paštą ar pareigas…')"
          @input="debouncedSearch"
          @clear="searchResults = []"
        />
      </DialogHeader>
      <p
        v-if="requestError"
        role="alert"
        class="border-b border-status-danger-border bg-status-danger-surface px-6 py-2 text-sm text-status-danger"
      >
        {{ requestError }}
      </p>
      <!-- A fixed height, so the dialog doesn't jump while results arrive. -->
      <div class="h-80 max-h-[50svh] overflow-y-auto overscroll-contain">
        <p v-if="hint" class="px-6 py-4 text-sm text-muted-foreground">
          {{ hint }}
        </p>
        <button
          v-for="user in searchResults"
          :key="user.id"
          type="button"
          :class="[
            'flex min-h-11 w-full items-start gap-3 border-b border-border px-6 py-2.5 text-left text-sm transition-colors',
            'hover:bg-accent focus-visible:bg-accent focus-visible:outline-none',
          ]"
          :disabled="starting"
          @click="choose(user.id)"
        >
          <UserAvatar :user size="sm" decorative class="mt-0.5 shrink-0" aria-hidden="true" />
          <span class="flex min-w-0 flex-col gap-0.5">
            <span class="font-medium">{{ user.name }}</span>
            <span class="text-xs text-muted-foreground">{{ user.email }}</span>
            <span
              v-for="duty in user.current_duties"
              :key="duty.id"
              data-slot="impersonation-duty"
              class="text-xs text-foreground/80"
            >
              <InflectedDutyName
                :name="duty.name"
                :holder="user"
                :use-original-duty-name="duty.use_original_duty_name"
              />
              <template v-if="duty.institution"> · {{ duty.institution }}</template>
            </span>
          </span>
        </button>
      </div>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { useDebounceFn } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { apiRequest } from '@/Composables/apiRequest';
import { useImpersonation } from '@/Composables/useImpersonation';
import { entityText } from '@/Utils/entityText';

interface SearchUser {
  id: string;
  name: string;
  email: string;
  profile_photo_path?: string | null;
  profile_photo_focal_point?: string | null;
  pronouns?: string | { lt?: string; en?: string } | null;
  current_duties: Array<{
    id: string;
    name: string;
    institution: string | null;
    use_original_duty_name?: boolean;
  }>;
}

const open = defineModel<boolean>('open', { default: false });

const { start } = useImpersonation();

const searchQuery = ref('');
const searchResults = ref<SearchUser[]>([]);
const searching = ref(false);
const starting = ref(false);
const requestError = ref('');

const hint = computed(() => {
  if (searchResults.value.length > 0 || searchQuery.value.length === 0) {
    return null;
  }
  if (searchQuery.value.length < 2) {
    return $t('Įvesk bent 2 simbolius');
  }

  return searching.value ? $t('Ieškoma…') : entityText('not_found', 'user');
});

const debouncedSearch = useDebounceFn(async () => {
  if (searchQuery.value.length < 2) {
    searchResults.value = [];
    return;
  }

  searching.value = true;

  try {
    const url = `${route('api.v1.admin.impersonate.search')}?search=${encodeURIComponent(searchQuery.value)}`;
    const result = await apiRequest<SearchUser[]>(url);
    searchResults.value = result.ok ? (result.data ?? []) : [];
  } finally {
    searching.value = false;
  }
}, 300);

async function choose(userId: string): Promise<void> {
  starting.value = true;
  requestError.value = '';

  try {
    requestError.value = (await start(userId)) ?? '';
  } finally {
    starting.value = false;
  }
}
</script>
