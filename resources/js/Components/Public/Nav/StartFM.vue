<template>
  <TooltipProvider>
    <Tooltip>
      <TooltipTrigger as-child>
        <Button type="button" voice="sentence" variant="ghost" size="sm" @click="player.open">
          <IFluentLive24Regular aria-hidden="true" />
          Start FM
        </Button>
      </TooltipTrigger>
      <TooltipContent>{{ $t('radio.listen') }}</TooltipContent>
    </Tooltip>
  </TooltipProvider>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { useStartFm } from '@/Composables/useStartFm';

import IFluentLive24Regular from '~icons/fluent/live-24-regular';

const player = useStartFm();
</script>
