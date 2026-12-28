<template>
  <FormBlockFields v-model:form-id="formId" v-model:show-title="showTitle" />
</template>

<script setup lang="ts">
import { computed } from 'vue';

import type { FormBlock } from '@/Types/contentParts';

import FormBlockFields from '../RCForm/FormBlockFields.vue';

defineModel<FormBlock['json_content']>();
const options = defineModel<FormBlock['options']>('options', { required: true });

const formId = computed({
  get: () => options.value.formId,
  set: (value) => {
    options.value = { ...options.value, formId: value ?? null };
  },
});
const showTitle = computed({
  get: () => options.value.showTitle === true,
  set: (value) => {
    options.value = { ...options.value, showTitle: value };
  },
});
</script>
