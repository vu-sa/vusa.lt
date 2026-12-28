<template>
  <CollectionRowList :items="groups" :item-key="(group) => group.tenantId" frame="box">
    <template #default="{ item: group }">
      <button
        type="button"
        :class="ROW_LINK_CLASS"
        :data-tenant="group.tenantId"
        @click="emit('choose', group)"
      >
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-semibold text-foreground">{{ group.name }}</span>
          <span class="block text-xs text-muted-foreground">
            {{ $t('Kuratorių: :count', { count: String(group.people) })
            }}<template v-if="group.duties.length > 1">
              · {{ $t('Pareigybių: :count', { count: String(group.duties.length) }) }}
            </template>
          </span>
        </span>
        <ChevronRight class="mt-1 size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
      </button>
    </template>
  </CollectionRowList>
</template>

<script setup lang="ts">
import { ChevronRight } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';

import type { CuratorGroup } from './useDutyWizardSteps';

defineProps<{ groups: CuratorGroup[] }>();
const emit = defineEmits<{ choose: [group: CuratorGroup] }>();
</script>
