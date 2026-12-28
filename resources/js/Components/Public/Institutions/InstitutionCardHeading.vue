<template>
  <div class="min-w-0">
    <p
      v-if="eyebrow.length > 0"
      :class="size === 'sm' ? 'mb-1.5' : 'mb-3'"
      class="flex flex-wrap items-center gap-x-2 gap-y-1 text-2xs leading-snug font-bold tracking-[0.18em] text-brand uppercase"
      data-slot="institution-card-eyebrow"
    >
      <template v-for="(part, index) in eyebrow" :key="part">
        <span v-if="index > 0" class="text-muted-foreground/60" aria-hidden="true">/</span>
        <span>{{ part }}</span>
      </template>
    </p>
    <component
      :is="headingTag"
      :class="[
        'leading-tight font-bold tracking-tight text-pretty break-words text-foreground transition-colors group-hover:text-brand',
        size === 'sm' ? 'text-lg' : 'text-2xl',
      ]"
    >
      <SmartLink
        :href
        class="plain outline-none after:absolute after:inset-0 after:content-[''] focus-visible:after:outline-2 focus-visible:after:outline-brand"
      >
        {{ title }}
      </SmartLink>
    </component>
  </div>
</template>

<script setup lang="ts">
import SmartLink from '@/Components/Public/SmartLink.vue';

withDefaults(
  defineProps<{
    eyebrow: string[];
    href: string;
    title: string;
    headingTag?: 'h2' | 'h3';
    size?: 'sm' | 'default';
  }>(),
  {
    headingTag: 'h3',
    size: 'default',
  },
);
</script>
