<template>
  <Button
    class="self-start"
    variant="ghost"
    size="sm"
    voice="sentence"
    :aria-expanded="expanded"
    data-export="hide"
    data-testid="show-all-rows"
    @click="expanded = !expanded"
  >
    {{
      expanded
        ? $t('common.show_less')
        : $t('visak.statistics.panels.show_all', { count: String(total) })
    }}
  </Button>
</template>

<script setup lang="ts">
import { Button } from '@/Components/ui/button';

defineProps<{ total: number }>();
const expanded = defineModel<boolean>({ required: true });
</script>
