<template>
  <div class="@container/rc-block relative space-y-4">
    <RCAddPlaceholder
      v-if="editable && !element.json_content.length"
      :label="$t('rich-content.add_image')"
      @click="addEmptyImage"
    />
    <div v-else class="grid grid-cols-6 gap-3 @xl/rc-block:gap-4">
      <div
        v-for="(image, index) in element.json_content"
        :key="index"
        :class="[tileClass(image.colspan, index), editable && !image.image && 'min-h-32']"
        class="relative overflow-hidden"
      >
        <MediaImage
          :src="image.image"
          :sizes="`(min-width: 640px) 50vw, ${spansOnPhone[index] === 'half' ? 50 : 100}vw`"
          class="!size-full rounded-md object-cover"
          :alt="image.alt || image.title || `Image ${index + 1}`"
          :title="image.title || image.alt || `Image ${index + 1}`"
          :style="image.objectPosition ? { objectPosition: image.objectPosition } : undefined"
        />
        <button
          v-if="!editable && image.image"
          type="button"
          class="absolute inset-0 cursor-zoom-in rounded-md focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
          :aria-label="
            [$t('Padidinti nuotrauką'), image.alt || image.title].filter(Boolean).join(': ')
          "
          @click="openLightbox(index)"
        />
        <RCImageHotspot
          v-if="editable"
          :image-url="image.image"
          :alt="image.alt"
          :object-position="image.objectPosition"
          :block-key="blockKey ?? ''"
          :image-index="index"
          full-tile-trigger
          :can-move-up="index > 0"
          :can-move-down="index < element.json_content.length - 1"
          :can-delete="element.json_content.length > 1"
          @update:image="replaceImage(index, $event)"
          @update:alt="updateImage(index, { alt: $event })"
          @update:object-position="updateImage(index, { objectPosition: $event })"
          @delete="removeImage(index)"
          @move-up="moveImage(index, index - 1)"
          @move-down="moveImage(index, index + 1)"
        >
          <template #options>
            <Field class="border-t border-border pt-4">
              <FieldLabel>{{ $t('rich-content.image_width') }}</FieldLabel>
              <Select
                :model-value="image.colspan"
                @update:model-value="
                  updateImage(index, {
                    colspan: $event as ImageGrid['json_content'][number]['colspan'],
                  })
                "
              >
                <SelectTrigger><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem value="col-span-full"> 1/1 </SelectItem
                  ><SelectItem value="col-span-2"> 1/3 </SelectItem>
                  <SelectItem value="col-span-3"> 1/2 </SelectItem
                  ><SelectItem value="col-span-4"> 2/3 </SelectItem>
                </SelectContent>
              </Select>
            </Field>
          </template>
        </RCImageHotspot>
      </div>
    </div>
    <RCAddPlaceholder
      v-if="editable && element.json_content.length"
      :label="$t('rich-content.add_image')"
      class="right-0 bottom-0 translate-x-full translate-y-1/2"
      @click="addEmptyImage"
    />
    <!-- Teleported because a `contain: layout` ancestor would clip position:fixed to the content column. -->
    <VueEasyLightbox
      v-if="lightboxRequested && !editable"
      teleport="body"
      :visible="lightboxVisible"
      :imgs="lightboxImages"
      :index="lightboxIndex"
      rotate-disabled
      scroll-disabled
      loop
      @hide="lightboxVisible = false"
    />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, inject, nextTick, ref } from 'vue';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import type { ImageGrid } from '@/Types/contentParts';

import { ACTIVE_HOTSPOT_KEY } from '../Editor/Fullscreen/useActiveHotspot';
import { phoneSpans } from '../imageGridLayout';

// Lazy-loaded: only ever mounted while `editable` — a static import would bundle the
// hotspot's image picker/focal-point UI (and its width-select field) into every public
// page that renders an image grid, which never reaches this branch at all.
const RCAddPlaceholder = defineAsyncComponent(
  () => import('../Editor/Fullscreen/RCAddPlaceholder.vue'),
);
const RCImageHotspot = defineAsyncComponent(
  () => import('../Editor/Fullscreen/RCImageHotspot.vue'),
);
const Field = defineAsyncComponent(() => import('@/Components/ui/field').then((m) => m.Field));
const FieldLabel = defineAsyncComponent(() =>
  import('@/Components/ui/field').then((m) => m.FieldLabel),
);
const Select = defineAsyncComponent(() => import('@/Components/ui/select').then((m) => m.Select));
const SelectContent = defineAsyncComponent(() =>
  import('@/Components/ui/select').then((m) => m.SelectContent),
);
const SelectItem = defineAsyncComponent(() =>
  import('@/Components/ui/select').then((m) => m.SelectItem),
);
const SelectTrigger = defineAsyncComponent(() =>
  import('@/Components/ui/select').then((m) => m.SelectTrigger),
);
const SelectValue = defineAsyncComponent(() =>
  import('@/Components/ui/select').then((m) => m.SelectValue),
);

// Fetched on the first click, so pages that only show the grid never download it.
const VueEasyLightbox = defineAsyncComponent(() => import('vue-easy-lightbox'));

const props = defineProps<{ element: ImageGrid; editable?: boolean; blockKey?: string }>();
const emit = defineEmits<(e: 'update:element', value: ImageGrid) => void>();
const hotspots = inject(ACTIVE_HOTSPOT_KEY, undefined);

const lightboxRequested = ref(false);
const lightboxVisible = ref(false);
const lightboxIndex = ref(0);

const filledImages = computed(() => props.element.json_content.filter((image) => image.image));
const lightboxImages = computed(() =>
  filledImages.value.map((image) => ({ src: image.image, title: image.alt || image.title })),
);

function openLightbox(index: number): void {
  const image = props.element.json_content[index];
  if (!image) return;
  lightboxIndex.value = filledImages.value.indexOf(image);
  lightboxRequested.value = true;
  lightboxVisible.value = true;
}

// Literal classes, so Tailwind's scanner sees every candidate.
const DESKTOP_CLASS: Record<ImageGrid['json_content'][number]['colspan'], string> = {
  'col-span-2': '@xl/rc-block:col-span-2 @xl/rc-block:h-40',
  'col-span-3': '@xl/rc-block:col-span-3 @xl/rc-block:h-40',
  'col-span-4': '@xl/rc-block:col-span-4 @xl/rc-block:h-40',
  'col-span-full': '@xl/rc-block:col-span-6 @xl/rc-block:h-60',
};

const spansOnPhone = computed(() =>
  phoneSpans(props.element.json_content.map((image) => image.colspan)),
);

function tileClass(colspan: ImageGrid['json_content'][number]['colspan'], index: number): string[] {
  return [
    'aspect-3/2 @xl/rc-block:aspect-auto',
    spansOnPhone.value[index] === 'half' ? 'col-span-3' : 'col-span-6',
    DESKTOP_CLASS[colspan],
  ];
}

function updateImage(index: number, patch: Partial<ImageGrid['json_content'][number]>): void {
  const json_content = [...props.element.json_content];
  const image = json_content[index];
  if (!image) return;
  json_content[index] = { ...image, ...patch };
  emit('update:element', { ...props.element, json_content });
}

function replaceImage(index: number, image: { src: string; alt: string; title: string }): void {
  updateImage(index, { image: image.src, alt: image.alt, title: image.title });
}

function removeImage(index: number): void {
  if (props.element.json_content.length <= 1) return;
  emit('update:element', {
    ...props.element,
    json_content: props.element.json_content.filter((_, currentIndex) => currentIndex !== index),
  });
}

function moveImage(from: number, to: number): void {
  const json_content = [...props.element.json_content];
  const [image] = json_content.splice(from, 1);
  if (!image) return;
  json_content.splice(to, 0, image);
  emit('update:element', { ...props.element, json_content });
}

async function addEmptyImage(): Promise<void> {
  emit('update:element', {
    ...props.element,
    json_content: [...props.element.json_content, { colspan: 'col-span-2', image: '', alt: '' }],
  });
  await nextTick();
  hotspots?.openPopover(`${props.blockKey ?? ''}:image-${props.element.json_content.length}`);
}
</script>
