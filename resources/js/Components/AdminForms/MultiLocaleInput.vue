<template>
  <div class="w-full space-y-1">
    <div class="relative">
      <Input
        v-if="inputType !== 'textarea'"
        v-model="currentValue"
        :aria-labelledby="fieldLabelId"
        :placeholder="currentPlaceholder"
        :disabled
        class="pr-12"
      />
      <Textarea
        v-else
        v-model="currentValue"
        :aria-labelledby="fieldLabelId"
        :placeholder="currentPlaceholder"
        :disabled
        class="min-h-20 pr-12"
      />
      <div class="absolute top-1/2 right-1.5 -translate-y-1/2">
        <SimpleLocaleButton v-model:locale="inputLang" />
      </div>
    </div>
    <button
      type="button"
      class="flex items-center gap-1 text-xs text-muted-foreground transition-colors hover:text-foreground"
      @click="toggleLang"
    >
      <span>{{ otherLangFlag }}</span>
      <span v-if="otherLangValue" class="max-w-48 truncate font-medium">{{ otherLangValue }}</span>
      <span v-else class="italic">{{ inputLang === 'lt' ? 'None' : 'Nėra' }}</span>
    </button>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { useFieldLabel } from '@/Composables/useFieldLabel';
import { LocaleEnum } from '@/Types/enums';

import SimpleLocaleButton from '../Buttons/SimpleLocaleButton.vue';

const fieldLabelId = useFieldLabel();

const props = withDefaults(
  defineProps<{
    inputType?: 'text' | 'textarea';
    placeholder?: string | { lt: string; en: string };
    disabled?: boolean;
  }>(),
  {
    disabled: false,
  },
);

const inputLang = ref(usePage().props.app.locale);

const input = defineModel<{ lt: string; en: string }>('input', {
  default: () => ({ lt: '', en: '' }),
});

if (Array.isArray(input.value)) {
  input.value = { lt: '', en: '' };
}

const currentValue = computed({
  get: () => (inputLang.value === 'lt' ? input.value.lt : input.value.en),
  set: (val: string) => {
    if (inputLang.value === 'lt') {
      input.value.lt = val;
    } else {
      input.value.en = val;
    }
  },
});

const currentPlaceholder = computed(() => {
  if (!props.placeholder) return '';
  if (typeof props.placeholder === 'string') return props.placeholder;
  return inputLang.value === 'lt' ? props.placeholder.lt : props.placeholder.en;
});

const otherLangFlag = computed(() => (inputLang.value === 'lt' ? '🇬🇧' : '🇱🇹'));
const otherLangValue = computed(() => (inputLang.value === 'lt' ? input.value.en : input.value.lt));

const toggleLang = () => {
  inputLang.value = inputLang.value === 'lt' ? LocaleEnum.EN : LocaleEnum.LT;
};
</script>
