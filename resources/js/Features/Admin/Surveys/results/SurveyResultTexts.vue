<template>
  <div>
    <ul class="divide-y divide-border border-y border-border" data-testid="result-texts">
      <li
        v-for="(text, index) in visible"
        :key="index"
        class="py-2.5 text-sm break-words whitespace-pre-line text-foreground"
      >
        {{ text }}
      </li>
    </ul>
    <div class="mt-2 flex flex-wrap items-center gap-3">
      <Button
        v-if="texts.length > visible.length"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        data-testid="show-all-texts"
        @click="expanded = true"
      >
        {{ $t('surveys.results.show_all_texts', { count: String(texts.length) }) }}
      </Button>
      <p v-if="total > texts.length" class="text-xs text-muted-foreground">
        {{
          $t('surveys.results.texts_limited', { shown: String(texts.length), total: String(total) })
        }}
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { Button } from '@/Components/ui/button';

const COLLAPSED = 8;

const props = defineProps<{
  texts: string[];
  total: number;
}>();

const expanded = ref(false);
const visible = computed(() => (expanded.value ? props.texts : props.texts.slice(0, COLLAPSED)));
</script>
