<template>
  <ListboxGroup as-child>
    <div role="rowgroup" class="overflow-hidden p-1 px-2 pt-2 text-foreground">
      <!-- The ActionWindow's list heading, so both windows read as one family. -->
      <ListboxGroupLabel
        class="px-2 py-1.5 text-2xs font-semibold tracking-wider text-muted-foreground uppercase"
      >
        {{ heading }}
      </ListboxGroupLabel>
      <slot />
    </div>
  </ListboxGroup>
</template>

<script setup lang="ts">
import { ListboxGroup, ListboxGroupLabel } from 'reka-ui';

defineProps<{ heading: string }>();
</script>
