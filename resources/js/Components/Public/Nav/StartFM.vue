<template>
  <TooltipProvider>
    <Tooltip>
      <TooltipTrigger as-child>
        <Button
          type="button"
          voice="sentence"
          variant="ghost"
          :class="[socialIconButtonClass, 'w-auto gap-2 px-3']"
          @click="player.open"
        >
          <IFluentLive24Regular class="size-5" aria-hidden="true" />
          Start FM
        </Button>
      </TooltipTrigger>
      <TooltipContent>{{ $t('radio.listen') }}</TooltipContent>
    </Tooltip>
  </TooltipProvider>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import IFluentLive24Regular from '~icons/fluent/live-24-regular';

import { Button } from '@/Components/ui/button';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { useStartFm } from '@/Composables/useStartFm';

import { socialIconButtonClass } from './socialIconButtonClass';

const player = useStartFm();
</script>
