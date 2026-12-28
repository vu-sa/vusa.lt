<template>
  <SupportRequestForm
    :types
    :areas
    :roles
    :support-request
    :back-url="route('supportRequests.show', supportRequest.id)"
  />
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import SupportRequestForm from '@/Components/SupportRequests/SupportRequestForm.vue';
import type {
  SupportRequestItem,
  SupportRequestRoleOption,
  SupportRequestTaxonomyItem,
} from '@/Types/supportRequests';

const props = defineProps<{
  supportRequest: SupportRequestItem;
  types: SupportRequestTaxonomyItem[];
  areas: SupportRequestTaxonomyItem[];
  roles: SupportRequestRoleOption[];
}>();
</script>
