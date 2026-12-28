<template>
  <SheetForm
    :open
    :title="$t('dutiables.lineage.link')"
    :processing="form.processing"
    :dirty="!!choice"
    @update:open="open = $event"
    @submit="link"
  >
    <ChangeSummary
      :changes="[$t('dutiables.lineage.changes.members'), $t('dutiables.lineage.changes.shown')]"
      :stays="[
        $t('dutiables.lineage.stays.periods'),
        $t('dutiables.lineage.stays.access'),
        $t('dutiables.lineage.stays.archive'),
      ]"
      :docs-href="docsHref"
    />
    <DutySearchField v-model="choice" include-inactive :error="form.errors.predecessor_id" />
    <FormFieldWrapper
      id="predecessor-effective-on"
      :label="$t('Nuo')"
      required
      :hint="
        $t(
          'Diena, nuo kurios ši pareigybė perėmė darbą. Pasiūlyta pagal pirmąjį laikotarpį arba kadenciją.',
        )
      "
      :error="form.errors.effective_on"
    >
      <DatePicker
        :model-value="form.effective_on"
        @update:model-value="(value?: Date) => (form.effective_on = value ? formatDate(value) : '')"
      />
    </FormFieldWrapper>
  </SheetForm>

  <ConfirmDialog
    :open="foldTarget !== null"
    :title="$t('Paversti pervadinimu?')"
    :description="
      $t(
        '„:name“ laikotarpiai bus perkelti į šią pareigybę, jos pavadinimas išsaugotas kaip ankstesnis, o pati pareigybė ištrinta.',
        { name: foldTarget?.name ?? '' },
      )
    "
    :confirm-label="$t('Paversti pervadinimu')"
    destructive
    @update:open="!$event && (foldTarget = null)"
    @confirm="foldIntoRename"
  />
</template>

<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import type { LineageLinkedDuty } from '@/Components/Duties/DutyLineageTimeline.vue';
import { ChangeSummary, ConfirmDialog, SheetForm } from '@/Components/Patterns';
import { DatePicker } from '@/Components/ui/date-picker';
import { useDocsHref } from '@/Composables/useDocsHref';
import { formatDate, todayIso } from '@/Utils/dateTime';

import DutySearchField, { type DutyHit } from './DutySearchField.vue';

const props = defineProps<{
  dutyId: string;
  suggestedLinkDate?: string | null;
}>();

const docsHref = useDocsHref('/organizacija/pareigybiu-istorija#istorija');
const open = defineModel<boolean>('open', { required: true });
const foldTarget = defineModel<LineageLinkedDuty | null>('foldTarget', { default: null });

const choice = ref<DutyHit | null>(null);
const form = useForm({ predecessor_id: '', effective_on: '' });

watch(open, (isOpen) => {
  if (isOpen) {
    choice.value = null;
    form.reset();
    form.clearErrors();
    form.effective_on = props.suggestedLinkDate ?? todayIso();
  }
});

const link = () => {
  form.predecessor_id = choice.value?.id ?? '';
  form.post(route('duties.predecessors.store', props.dutyId), {
    preserveScroll: true,
    onSuccess: () => {
      open.value = false;
    },
  });
};

const foldIntoRename = () => {
  const linked = foldTarget.value;
  foldTarget.value = null;

  if (linked) {
    router.post(
      route('duties.predecessors.foldRename', [props.dutyId, linked.link_id]),
      {},
      { preserveScroll: true },
    );
  }
};
</script>
