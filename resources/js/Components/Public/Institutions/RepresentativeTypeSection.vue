<template>
  <section>
    <SectionHeading v-if="title" :title :count="bodies.length" />

    <ul
      :class="['grid grid-cols-1 items-start gap-4 md:grid-cols-2 lg:grid-cols-3', title && 'mt-5']"
    >
      <li v-for="body in shown" :key="body.id">
        <StudentRepInstitutionCard
          :institution="body"
          :scope="body.governance_scope"
          :omit-type-slugs
          :heading-tag="title ? 'h3' : 'h2'"
        />
      </li>
    </ul>

    <Button
      v-if="bodies.length > limit && !showAll"
      class="mt-5"
      voice="brand"
      variant="outline"
      size="sm"
      :aria-expanded="expanded"
      @click="expanded = !expanded"
    >
      {{
        expanded
          ? $t('common.show_less')
          : $t('Rodyti visus (:count)', { count: String(bodies.length) })
      }}
    </Button>
  </section>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { SectionHeading } from '@/Components/Public/Base';
import { Button } from '@/Components/ui/button';

import StudentRepInstitutionCard, {
  type RepresentativeBody,
} from './StudentRepInstitutionCard.vue';

/** Representative bodies of one type; a long list opens in place. */
const props = defineProps<{
  bodies: RepresentativeBody[];
  /** Left out when the page title already names the type. */
  title?: string;
  limit: number;
  /** While searching every match is shown. */
  showAll?: boolean;
  omitTypeSlugs?: string[];
}>();

const expanded = ref(false);
const shown = computed(() =>
  props.showAll || expanded.value ? props.bodies : props.bodies.slice(0, props.limit),
);
</script>
