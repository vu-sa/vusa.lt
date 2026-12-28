<template>
  <div class="flex flex-col gap-5">
    <RCSectionOptions v-model="options" fixed-align />

    <Field>
      <FieldLabel>{{ $t('rich-content.person_quote_person') }}</FieldLabel>
      <CollectionSelectDialog
        v-model:open="pickerOpen"
        collection="users"
        :multiple="false"
        allow-empty
        :initial-hits
        :title="$t('rich-content.person_quote_person')"
        :confirm-label="$t('rich-content.confirm_selection')"
        @confirm="onConfirm"
      >
        <template #trigger>
          <Button type="button" variant="field" class="w-full">
            <span class="truncate" :class="{ 'text-muted-foreground': !content.snapshot.name }">
              {{ content.snapshot.name || $t('rich-content.select_person') }}
            </span>
            <IFluentChevronUpDown24Regular class="size-4 opacity-50" />
          </Button>
        </template>
      </CollectionSelectDialog>
    </Field>

    <div v-if="content.snapshot.photoUrl" class="flex items-center gap-3">
      <img
        :src="content.snapshot.photoUrl"
        :alt="content.snapshot.name"
        class="size-12 rounded-full object-cover shadow ring-2 ring-background"
      />
      <span class="text-sm text-muted-foreground">{{
        $t('rich-content.person_quote_photo_hint')
      }}</span>
    </div>

    <Field>
      <FieldLabel>{{ $t('rich-content.person_quote_attribution') }}</FieldLabel>
      <Input
        v-model="content.snapshot.attribution"
        type="text"
        :placeholder="$t('rich-content.example_attribution')"
      />
      <div v-if="attributionSuggestions.length > 0" class="mt-1.5 flex flex-wrap gap-1.5">
        <button
          v-for="suggestion in attributionSuggestions"
          :key="suggestion"
          type="button"
          class="rounded-full bg-(--inset) px-2.5 py-1 text-xs text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
          @click="content.snapshot.attribution = suggestion"
        >
          {{ suggestion }}
        </button>
      </div>
    </Field>

    <Field>
      <FieldLabel>{{ $t('rich-content.person_quote_quote') }}</FieldLabel>
      <TiptapEditor v-model="quote" preset="minimal" />
    </Field>

    <label class="flex items-center gap-2 text-sm">
      <Checkbox v-model="options.showAvatar" />
      <span class="text-foreground">{{ $t('rich-content.person_quote_show_avatar') }}</span>
    </label>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
/**
 * `person-quote` editor. Static — no resolver (see `ContentPartResolver`'s docblock):
 * picking a user snapshots their name/photo/attribution into `json_content.snapshot`
 * rather than storing a live reference, so the quote never re-renders a departed
 * person's current photo or duty. The attribution field is always freely editable;
 * `/users/{user}/attributions` only *seeds* it with duty-derived suggestions.
 */
import { computed, ref, watch } from 'vue';

import CollectionSelectDialog from '@/Components/Pickers/CollectionSelectDialog.vue';
import { normalizeHit, type NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Field, FieldLabel } from '@/Components/ui/field';
import { Input } from '@/Components/ui/input';
import type { PersonQuote } from '@/Types/contentParts';

import { useUserAttributionLookup } from '../composables/useUserAttributionLookup';
import RCSectionOptions from '../Editor/RCSectionOptions.vue';

const content = defineModel<PersonQuote['json_content']>({ required: true });
const options = defineModel<PersonQuote['options']>('options', { required: true });

const pickerOpen = ref(false);

const quote = computed({
  get: () => content.value.quote,
  set: (value) => {
    content.value.quote = value;
  },
});

const initialHits = computed<NormalizedSearchHit[]>(() => {
  if (!content.value.snapshot.userId) return [];
  return [
    normalizeHit('users', { id: content.value.snapshot.userId, name: content.value.snapshot.name }),
  ];
});

const { userId: attributionUserId, data: attributionData } = useUserAttributionLookup();

const attributionSuggestions = computed(() => attributionData.value?.attributions ?? []);

function onConfirm(hits: NormalizedSearchHit[]) {
  const hit = hits[0];
  if (!hit) {
    content.value.snapshot = { name: '' };
    attributionUserId.value = null;
    return;
  }

  const userId = hit.recordId;
  content.value.snapshot = { ...content.value.snapshot, userId, name: hit.title };
  attributionUserId.value = userId;
}

watch(attributionData, (data) => {
  if (!data) return;
  content.value.snapshot.photoUrl = data.photoUrl ?? undefined;
  // Only seed the attribution if the author hasn't already typed one — this fires
  // every time a new person is picked, and must not clobber a manual edit.
  if (!content.value.snapshot.attribution && data.attributions[0]) {
    content.value.snapshot.attribution = data.attributions[0];
  }
});
</script>
