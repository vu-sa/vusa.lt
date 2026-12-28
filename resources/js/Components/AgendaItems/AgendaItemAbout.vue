<template>
  <FormPanel :title="$t('meetings.item.about')" :icon="Info" data-testid="agenda-item-about">
    <dl class="space-y-5 text-sm">
      <div v-if="representatives.length" data-fact="people">
        <dt :class="LABEL_CLASS">
          {{ $t('Atstovauja') }}
        </dt>
        <dd class="mt-2">
          <span v-if="representatives.length === 1" class="flex min-w-0 items-center gap-2">
            <UserAvatar :user="representatives[0]!" size="xs" class="shrink-0" />
            <span class="min-w-0">{{ representatives[0]!.name }}</span>
          </span>
          <UsersAvatarGroup
            v-else
            :users="representatives"
            :max="6"
            size="xs"
            expandable
            compact
            :popover-title="$t('Atstovai')"
            :trigger-label="`${$t('Atstovauja')}: ${representatives.map(({ name }) => name).join(', ')}`"
          />
        </dd>
      </div>
      <div v-if="raisedByStudents" data-fact="raised-by">
        <dt :class="LABEL_CLASS">
          {{ $t('meetings.item.raised_by') }}
        </dt>
        <dd class="mt-1 text-foreground">
          {{ $t('meetings.item.raised_by_students_fact') }}
        </dd>
      </div>
      <div data-fact="visibility">
        <dt :class="LABEL_CLASS">
          {{ $t('Matomumas') }}
        </dt>
        <dd class="mt-1">
          <div class="flex items-center gap-2">
            <component
              :is="shownPublicly ? Eye : EyeOff"
              :class="[
                'size-4 shrink-0',
                shownPublicly ? 'text-status-success' : 'text-muted-foreground',
              ]"
              aria-hidden="true"
            />
            <a
              v-if="shownPublicly && visibility.url"
              :href="visibility.url"
              target="_blank"
              rel="noopener noreferrer"
              class="relative inline-flex min-w-0 items-center gap-1.5 underline decoration-foreground/40 underline-offset-4 before:absolute before:inset-x-0 before:-inset-y-3 hover:decoration-foreground"
            >
              {{ meetingVisibilityLabel(visibility) }}
              <ExternalLink class="size-3.5 shrink-0" aria-hidden="true" />
            </a>
            <span v-else-if="internalOnly" class="min-w-0 text-muted-foreground">{{
              $t('meetings.privacy.internal_only')
            }}</span>
            <span v-else class="min-w-0 text-muted-foreground">{{
              meetingVisibilityLabel(visibility)
            }}</span>
            <div v-if="editable || explained" class="-my-1 flex shrink-0 items-center gap-0.5">
              <SpotlightPopover
                v-if="editable"
                :title="$t('meetings.privacy.spotlight_title')"
                :description="$t('meetings.privacy.spotlight_body')"
                :is-dismissed="spotlight.isDismissed.value"
                @dismiss="spotlight.dismiss"
              >
                <button
                  type="button"
                  :class="inlineIconButtonClass"
                  :aria-label="$t('meetings.item.edit_visibility')"
                  :title="$t('meetings.item.edit_visibility')"
                  data-testid="agenda-item-edit-visibility"
                  @click="editVisibility"
                >
                  <PenLine class="size-3.5" aria-hidden="true" />
                </button>
              </SpotlightPopover>
              <button
                v-if="explained"
                type="button"
                :class="inlineIconButtonClass"
                :aria-label="$t('meetings.visibility.trigger')"
                :title="$t('meetings.visibility.trigger')"
                data-testid="agenda-item-visibility-explain"
                @click="emit('explain')"
              >
                <CircleHelp class="size-4" aria-hidden="true" />
              </button>
            </div>
          </div>
        </dd>
      </div>
    </dl>
  </FormPanel>
</template>

<script setup lang="ts">
import { CircleHelp, ExternalLink, Eye, EyeOff, Info, PenLine } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import {
  meetingVisibilityLabel,
  type MeetingPublicVisibility,
} from '@/Components/Meetings/meetingPublicVisibility';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import { inlineIconButtonClass } from '@/Components/ui/control';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import type { MeetingRepresentative } from '@/Types/MeetingPage';

/** Who and what surrounds the item: worth finding, never in the way of recording it. */
defineProps<{
  representatives: MeetingRepresentative[];
  raisedByStudents?: boolean;
  visibility: MeetingPublicVisibility;
  shownPublicly?: boolean;
  /** The meeting may be public, but this item is not. */
  internalOnly?: boolean;
  /** The viewer may change who sees it. */
  editable?: boolean;
  /** Offers the list of what the public sees. */
  explained?: boolean;
}>();

const emit = defineEmits<{ editVisibility: []; explain: [] }>();

const spotlight = useFeatureSpotlight('agenda-item-privacy-v1');
const editVisibility = () => {
  void spotlight.dismiss();
  emit('editVisibility');
};

/** The field names of a form's side panels. */
const LABEL_CLASS = 'font-semibold text-foreground';
</script>
