<template>
  <Button
    v-if="iconOnly"
    voice="brand"
    variant="ghost"
    size="icon"
    as-child
    :class="socialIconButtonClass"
  >
    <a
      :href="page.props.organization.social.instagram"
      target="_blank"
      rel="noopener noreferrer"
      :aria-label="$t('Instagram')"
    >
      <ISimpleIconsInstagram class="size-4" />
    </a>
  </Button>
  <Button v-else voice="brand" variant="ghost" size="sm" as-child>
    <a
      :href="page.props.organization.social.instagram"
      target="_blank"
      rel="noopener noreferrer"
      title="Instagram"
    >
      <ISimpleIconsInstagram class="mr-2 h-4 w-4" />
      <slot />
    </a>
  </Button>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';

import { socialIconButtonClass } from './socialIconButtonClass';

/** `iconOnly` renders the square bordered treatment used in the footer's social row. */
defineProps<{
  iconOnly?: boolean;
}>();

const page = usePage();
</script>
