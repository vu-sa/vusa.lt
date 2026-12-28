<template>
  <DiscussionPanel
    :commentable-type
    :commentable-id
    :mentionables-key
    :landmark
    @cancel-empty="emit('cancelEmpty')"
  />
</template>

<script setup lang="ts">
import DiscussionPanel from '@/Components/Discussions/DiscussionPanel.vue';

withDefaults(
  defineProps<{
    commentableType: string;
    commentableId: string;
    /** Changes when the parent's people change, so the @mention list is refetched without a reload. */
    mentionablesKey?: string;
    /** Off where the surrounding section already carries the same name. */
    landmark?: boolean;
  }>(),
  { mentionablesKey: undefined, landmark: true },
);

const emit = defineEmits<{ cancelEmpty: [] }>();
</script>
