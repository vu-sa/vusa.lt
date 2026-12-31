<template>
  <component :is="useInertia ? Link : 'a'" v-if="href" :href @click="emit('click', $event)">
    <slot />
  </component>
  <div v-else>
    <slot />
  </div>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { isAdminInertiaUrl } from './notificationNavigation';

const props = defineProps<{
  href?: string | null;
}>();

const emit = defineEmits<{
  click: [event: MouseEvent];
}>();

const page = usePage();
const useInertia = computed(() => {
  if (!props.href) return false;

  const currentUrl = import.meta.env.SSR
    ? new URL(
        page.url,
        (page.props.ziggy as { location?: string } | undefined)?.location ?? page.props.app.url,
      ).href
    : window.location.href;

  return isAdminInertiaUrl(props.href, currentUrl);
});
</script>
