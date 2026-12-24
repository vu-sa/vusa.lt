<template>
  <Button
    voice="sentence"
    variant="ghost"
    :size="iconOnly ? 'icon' : (size ?? 'sm')"
    :class="iconOnly ? socialIconButtonClass : undefined"
    :aria-label="$t('radio.listen')"
    @click="player.open"
  >
    <IFluentMusicNote24Filled :class="iconOnly ? 'size-5' : 'size-4'" aria-hidden="true" />
    <slot v-if="!iconOnly" />
  </Button>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';
import { useStartFm } from '@/Composables/useStartFm';

import { socialIconButtonClass } from './socialIconButtonClass';

import IFluentMusicNote24Filled from '~icons/fluent/music-note-2-24-filled';

defineProps<{ size?: 'sm' | 'default' | 'lg' | 'icon' | null; iconOnly?: boolean }>();
const player = useStartFm();
</script>
