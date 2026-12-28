<template>
  <!-- Picking replaces the sheet's content: no dialog inside a dialog. -->
  <div v-if="picking" class="flex min-h-0 flex-col gap-3">
    <Button
      type="button"
      variant="ghost"
      size="sm"
      voice="sentence"
      class="self-start u-touch"
      @click="picking = false"
    >
      <ArrowLeft class="size-4" aria-hidden="true" />
      {{ $t('common.back') }}
    </Button>
    <InlineCollectionSelect
      collection="institutions"
      :disabled-ids="new Set([`institutions-${excludedId}`])"
      :confirm-label="$t('common.select')"
      :search-placeholder="$t('Ieškoti institucijos pagal pavadinimą...')"
      @confirm="choose"
    />
  </div>

  <template v-else>
    <FormFieldWrapper :id :label :error required>
      <Button :id type="button" variant="field" class="w-full" @click="picking = true">
        <span class="truncate" :class="{ 'text-muted-foreground': !model }">
          {{ model?.name || $t('Pasirinkti instituciją…') }}
        </span>
        <ChevronsUpDown class="size-4 opacity-50" aria-hidden="true" />
      </Button>
    </FormFieldWrapper>
    <slot />
  </template>
</template>

<script setup lang="ts">
import { ArrowLeft, ChevronsUpDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { InlineCollectionSelect } from '@/Components/Pickers';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';

/** Picks an institution inside a sheet form; the sheet's other fields go in the slot. */
defineProps<{
  id: string;
  label: string;
  excludedId: string;
  error?: string;
}>();

const model = defineModel<{ id: string; name: string } | null>({ required: true });
const picking = ref(false);

function choose(hits: NormalizedSearchHit[]): void {
  if (hits[0]) {
    model.value = { id: hits[0].recordId, name: hits[0].title };
  }
  picking.value = false;
}
</script>
