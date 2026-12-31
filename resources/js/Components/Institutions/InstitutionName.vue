<template>
  <TooltipProvider v-if="name?.trim()">
    <Tooltip>
      <component :is="archived && !nativeTitle ? TooltipTrigger : Primitive" as-child>
        <component
          :is="href ? (external ? 'a' : Link) : 'span'"
          data-slot="institution-name"
          v-bind="$attrs"
          :href
          :target="href && external ? '_blank' : undefined"
          :rel="href && external ? 'noopener noreferrer' : undefined"
          :title="archived && nativeTitle ? $t('institutions.archived_institution') : undefined"
          :class="
            cn(
              'inline-flex max-w-full min-w-0 items-baseline gap-1.5',
              href && 'group',
              props.class,
            )
          "
        >
          <component
            :is="archivedStatus.icon"
            v-if="archived"
            class="size-4 shrink-0 self-center text-muted-foreground"
            aria-hidden="true"
            data-slot="institution-inactive-mark"
          />
          <span v-if="archived" class="sr-only"
            >{{ $t('institutions.archived_institution') }}:</span
          >
          <span
            class="min-w-0"
            :class="[
              archived && 'text-muted-foreground',
              href &&
                'u-link group-hover:decoration-current group-focus-visible:decoration-current',
            ]"
            data-slot="institution-name-text"
            ><slot>{{ name }}</slot></span
          >
          <template v-if="href && external">
            <ExternalLink class="size-3.5 shrink-0 self-center" aria-hidden="true" />
            <span class="sr-only">{{ $t('navigation.form.new_tab') }}</span>
          </template>
        </component>
      </component>
      <TooltipContent v-if="archived && !nativeTitle">{{
        $t('institutions.archived_institution')
      }}</TooltipContent>
    </Tooltip>
  </TooltipProvider>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { Primitive } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { archivedStatus } from '@/Constants/statusIcons';
import { cn } from '@/Utils/Shadcn/utils';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
  name: string | null | undefined;
  archived?: boolean;
  href?: string;
  external?: boolean;
  nativeTitle?: boolean;
  class?: HTMLAttributes['class'];
}>();
</script>
