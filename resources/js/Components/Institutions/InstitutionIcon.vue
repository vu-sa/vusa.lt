<template>
  <component
    :is="definition.icon"
    :class="
      cn(
        'size-4 shrink-0',
        scope ? institutionScopeTextClass(scope) : 'text-muted-foreground',
        props.class,
      )
    "
    aria-hidden="true"
    data-slot="institution-icon"
    :data-scope="scope ?? undefined"
  />
</template>

<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

import { entityTypeRegistry } from '@/Constants/entityTypes';
import { type InstitutionScope, ModelEnum } from '@/Types/enums';
import { cn } from '@/Utils/Shadcn/utils';

import { institutionScopeTextClass } from './institutionScope';

/** The institution icon in its type's colour, as on the institution page. */
const props = defineProps<{
  scope?: InstitutionScope | `${InstitutionScope}` | null;
  class?: HTMLAttributes['class'];
}>();

const definition = entityTypeRegistry[ModelEnum.INSTITUTION];
</script>
