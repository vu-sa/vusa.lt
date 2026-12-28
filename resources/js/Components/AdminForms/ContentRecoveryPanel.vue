<template>
  <RecordAlert
    v-if="notice"
    :tone="notice.tone"
    :icon="notice.icon"
    :title="notice.title"
    :class="['py-4', attached && 'shrink-0 rounded-none border-x-0 border-t-0']"
    :role="notice.tone === 'danger' ? 'alert' : 'status'"
    data-testid="content-recovery"
  >
    <template v-if="notice.text" #default>
      {{ notice.text }}
    </template>
    <template #actions>
      <Button
        v-if="editor.recordConflict.value"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        @click="editor.loadCurrent()"
      >
        {{ $t('editor.resolve_conflict') }}
      </Button>
      <Button
        v-else-if="canDiscard"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        :disabled="editor.saving.value"
        data-testid="content-recovery-discard"
        @click="discardOpen = true"
      >
        {{ $t('editor.discard') }}
      </Button>
      <ul
        v-if="versions.length"
        class="w-full divide-y divide-status-attention-border border-t border-status-attention-border"
      >
        <li
          v-for="(version, index) in versions"
          :key="index"
          class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3 last:pb-0"
        >
          <div class="min-w-0">
            <p class="font-medium">
              {{ $t(`editor.copy_${version.source}`) }}
            </p>
            <p v-if="version.details" class="text-xs text-muted-foreground">
              {{ version.details }}
            </p>
          </div>
          <Button
            type="button"
            variant="outline"
            size="sm"
            voice="sentence"
            @click="version.source === 'saved' ? (discardOpen = true) : editor.restore(index)"
          >
            {{ $t(version.source === 'saved' ? 'editor.keep_saved' : 'editor.continue_copy') }}
          </Button>
        </li>
      </ul>
    </template>
  </RecordAlert>
  <ConfirmDialog
    v-model:open="discardOpen"
    :title="$t('editor.discard_title')"
    :description="$t('editor.discard_hint')"
    :confirm-label="$t('editor.discard')"
    destructive
    @confirm="editor.discard()"
  />
</template>

<script setup lang="ts">
import { CircleAlert, CloudOff, GitCompareArrows, History } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, type Component } from 'vue';

import { ConfirmDialog, RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { changedFields, type useContentEditor } from '@/Composables/useContentEditor';
import { formatDateTime } from '@/Utils/dateTime';

const props = defineProps<{
  editor: ReturnType<typeof useContentEditor>;
  /** Fills the width of a pane instead of standing as a box of its own. */
  attached?: boolean;
  /** The page already lists the rejected fields, so the box does not announce them again. */
  fieldErrorsListed?: boolean;
}>();

const discardOpen = ref(false);

const fieldLabels = computed<Record<string, string>>(() => ({
  title: $t('Pavadinimas'),
  permalink: $t('Nuoroda'),
  short: $t('Įvadinis tekstas'),
  meta_description: $t('Trumpas aprašymas'),
  highlights: $t('Svarbiausi punktai'),
  content: $t('Turinys'),
  image_media: $t('Nuotrauka'),
  featured_image_media: $t('Nuotrauka'),
  tags: $t('Temos'),
  lang: $t('Kalba'),
  other_lang_id: $t('Kalba'),
  tenant_id: $t('forms.fields.tenant'),
  parent_id: $t('Struktūra'),
  draft: $t('Paskelbimas'),
  is_active: $t('Paskelbimas'),
  publish_time: $t('Paskelbimas'),
}));

/** „2026-12-24 14:16 · Pavadinimas, turinys“ */
function describe(updatedAt: string, fields: string[]): string {
  const names = [
    ...new Set(fields.map((field) => fieldLabels.value[field] ?? $t('Rodymo nustatymai'))),
  ];
  const list = names
    .map((name, index) => (index === 0 ? name : name.toLocaleLowerCase()))
    .join(', ');

  return [updatedAt && formatDateTime(updatedAt), list].filter(Boolean).join(' · ');
}

const versions = computed(() =>
  props.editor.copies.value.map((copy) => ({
    source: copy.source,
    details: describe(
      copy.updated_at,
      copy.source === 'saved' ? [] : changedFields(copy.snapshot, props.editor.savedRecord.value),
    ),
  })),
);

interface Notice {
  tone: 'neutral' | 'attention' | 'danger';
  icon: Component;
  title: string;
  text?: string;
}

const notice = computed<Notice | null>(() => {
  const { saveError, copies, status, restored } = props.editor;

  if (saveError.value && !props.fieldErrorsListed) {
    return { tone: 'danger', icon: CircleAlert, title: saveError.value };
  }
  if (copies.value.length) {
    return {
      tone: 'attention',
      icon: GitCompareArrows,
      title: $t('editor.recovery_choose'),
      text: $t('editor.recovery_choose_hint'),
    };
  }
  if (status.value === 'offline' || status.value === 'unavailable') {
    return { tone: 'attention', icon: CloudOff, title: $t(`editor.recovery_${status.value}`) };
  }
  if (restored.value) {
    return {
      tone: 'neutral',
      icon: History,
      title: $t('editor.recovery_restored'),
      text: describe(restored.value.updated_at, restored.value.fields),
    };
  }

  return null;
});

const canDiscard = computed(() => {
  const { copies, restored } = props.editor;

  return copies.value.length
    ? !copies.value.some((copy) => copy.source === 'saved')
    : Boolean(restored.value);
});
</script>
