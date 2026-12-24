<template>
  <Dialog>
    <DialogTrigger as-child>
      <slot />
    </DialogTrigger>
    <DialogContent close-at="corner" class="max-w-3xl p-2">
      <DialogTitle class="sr-only">
        {{ name }}
      </DialogTitle>
      <img :src="url" :alt="name" class="max-h-[80vh] w-full object-contain">
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { Dialog, DialogContent, DialogTitle, DialogTrigger } from '@/Components/ui/dialog';

/** Opens a resource's photo at full size from the button in its slot. */
defineProps<{ url: string; name: string }>();
</script>
