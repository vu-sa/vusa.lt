<template>
  <OverviewPage
    :eyebrow="$t('shell.workspaces.sistema.title')"
    :title="$t('settings.pages.cadences.title')"
    :lead="$t('settings.pages.cadences.description')"
  >
    <template #actions>
      <Button as-child variant="outline" size="sm">
        <Link :href="route('settings.index')">
          <ArrowLeft class="size-4" aria-hidden="true" />
          {{ $t('settings.title') }}
        </Link>
      </Button>
    </template>

    <FormPanel :title="$t('cadences.global.title')" :count="cadences.length" :icon="Globe">
      <template v-if="canEdit" #action>
        <Button
          type="button"
          size="xs"
          variant="outline"
          :disabled="crud.processing.value"
          @click="startAdding"
        >
          <Plus class="size-3.5" aria-hidden="true" />
          {{ entityText('add', 'cadence') }}
        </Button>
      </template>

      <CadenceList
        :cadences="cadences"
        :empty-message="entityText('empty', 'cadence')"
        :editing-id="crud.editingId.value"
        :adding="crud.adding.value"
        :processing="crud.processing.value"
        :errors="crud.errors.value"
        :readonly="!canEdit"
        :prefill
        @edit="crud.startEditing"
        @cancel-edit="crud.reset"
        @cancel-add="crud.reset"
        @create="crud.create"
        @update="crud.update"
        @delete="crud.destroy"
      />
    </FormPanel>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Globe, Plus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import {
  CadenceList,
  prefillFrom,
  useCadenceCrud,
  type CadenceDraft,
  type CadenceRow,
} from '@/Components/Cadences';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { FormPanel } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  canEdit: boolean;
  cadences: CadenceRow[];
}>();

const crud = useCadenceCrud();
const prefill = ref<CadenceDraft | null>(null);

function startAdding(): void {
  prefill.value = prefillFrom(props.cadences);
  crud.startAdding();
}
</script>
