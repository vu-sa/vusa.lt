<template>
  <Alert v-if="matches.length" variant="attention">
    <AlertTitle>
      {{ $t('users.duplicate_warning_title') }}
    </AlertTitle>

    <AlertDescription class="text-foreground">
      <ul class="w-full space-y-3">
        <li
          v-for="match in matches"
          :key="match.id"
          class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3"
        >
          <div class="flex min-w-0 flex-1 items-center gap-2.5">
            <UserAvatar :user="avatarUser(match)" :size="32" decorative />

            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <span class="font-medium">{{ match.name }}</span>
                <Badge v-if="match.reason === 'email'" variant="destructive">
                  {{ $t('users.duplicate_reason_email') }}
                </Badge>
              </div>
              <p class="truncate text-xs text-muted-foreground">
                {{ summaryLine(match) }}
              </p>
            </div>
          </div>

          <span class="flex flex-wrap items-center gap-1 sm:ml-auto sm:shrink-0">
            <span
              v-if="showUseAction && takenIds?.includes(match.id)"
              class="text-muted-foreground"
              >{{ $t('Jau sąraše') }}</span
            >
            <Button
              v-else-if="showUseAction"
              type="button"
              size="sm"
              voice="sentence"
              variant="secondary"
              @click="$emit('use', match)"
            >
              {{ $t('users.duplicate_use_profile') }}
            </Button>
            <template v-else>
              <Button
                v-if="showMergeAction && match.keepable_ids?.length"
                type="button"
                size="sm"
                voice="sentence"
                variant="secondary"
                @click="$emit('merge', match)"
              >
                <Merge aria-hidden="true" />
                {{ $t('common.merge') }}
              </Button>
              <Button
                v-if="match.can_manage"
                size="sm"
                voice="sentence"
                variant="outline"
                as="a"
                :href="route('users.edit', match.id)"
                target="_blank"
                rel="noopener noreferrer"
              >
                {{ $t('users.duplicate_open_profile') }}
              </Button>
              <span
                v-if="showMergeAction && !match.keepable_ids?.length && match.blocked_reason"
                class="text-xs text-muted-foreground"
              >
                {{ match.blocked_reason }}
              </span>
              <span v-else-if="!match.can_manage" class="text-xs text-muted-foreground">{{
                $t('users.duplicate_contact_admins')
              }}</span>
            </template>
          </span>
        </li>
      </ul>
    </AlertDescription>
  </Alert>
</template>

<script setup lang="ts">
import { Merge } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { Alert, AlertDescription, AlertTitle } from '@/Components/ui/alert';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';

/** Advisory only: names repeat, so a possible match must never block creation. */
export interface DuplicateUserMatch {
  id: string;
  name: string;
  /** `name_variant` = one name is the other plus a middle name. */
  reason: 'email' | 'email_local_part' | 'name' | 'name_variant';
  tenants: string[];
  duties_count: number;
  email_masked: string;
  can_manage: boolean;
  can_update_identity?: boolean;
  /** Edit form only: the full address, sent only when the admin may merge. */
  email?: string | null;
  /** Sent only for unmasked matches; masked matches show initials. */
  profile_photo_path?: string | null;
  profile_photo_focal_point?: string | null;
  /** Edit form only: which of the two records the admin may keep; empty when they cannot merge. */
  keepable_ids?: string[];
  blocked_reason?: string | null;
}

defineProps<{
  matches: DuplicateUserMatch[];
  /** Show "use this profile" instead of a link — only where the caller can switch to an existing user. */
  showUseAction?: boolean;
  /** People already chosen, who cannot be used again. */
  takenIds?: string[];
  /** Offer merging with an existing record — only on that record's own edit form. */
  showMergeAction?: boolean;
}>();

defineEmits<{
  use: [match: DuplicateUserMatch];
  merge: [match: DuplicateUserMatch];
}>();

const avatarUser = (match: DuplicateUserMatch) => ({
  id: match.id,
  name: match.name,
  profile_photo_path: match.email ? (match.profile_photo_path ?? null) : null,
  profile_photo_focal_point: match.email ? (match.profile_photo_focal_point ?? null) : null,
});

const summaryLine = (match: DuplicateUserMatch) => {
  const unit = match.tenants.length ? match.tenants.join(', ') : $t('users.no_tenant');
  const address = match.email ?? match.email_masked;

  return address ? `${unit} · ${address}` : unit;
};
</script>
