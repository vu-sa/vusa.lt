<template>
  <HeroEditableElement :element block-key="story" />
</template>

<script setup lang="ts">
import { provide } from 'vue';

import { ACTIVE_HOTSPOT_KEY, useActiveHotspot } from '@/Components/RichContent/Editor/Fullscreen/useActiveHotspot';
import HeroEditableElement from '@/Components/RichContent/RCHeroSection/HeroEditableElement.vue';
import type { Hero } from '@/Types/contentParts';

const props = defineProps<{ description: string }>();

/** A hero with its description being edited, since text on the page takes the block's own type. */
const hotspots = useActiveHotspot();
hotspots.openTextField('story:description');
// Clicking elsewhere would close the editor the story is about.
provide(ACTIVE_HOTSPOT_KEY, { ...hotspots, close: () => {} });

const element = {
  type: 'hero',
  json_content: {
    title: 'Prisijunk prie bendruomenės',
    description: props.description,
    imageSrc: '/images/placeholders/foto1.jpg',
    imageAlt: 'Studentai',
    objectPosition: '50% 50%',
    buttons: [{ text: 'Sužinoti daugiau', link: '#', variant: 'default' }],
  },
  options: { variant: 'banner', textLeft: true, imageDecorations: [] },
} as unknown as Hero;
</script>
