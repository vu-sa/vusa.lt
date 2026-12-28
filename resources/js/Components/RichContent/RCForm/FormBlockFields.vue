<template>
  <div class="flex flex-col gap-4">
    <div v-if="canPick && canCreate" class="w-full">
      <FormSegmentedControl
        v-model="mode"
        :options="modes"
        :label="$t('rich-content.form_source')"
        test-id-prefix="form-block-mode"
      />
    </div>

    <template v-if="mode === 'pick'">
      <Field v-if="canPick">
        <FieldLabel :for="pickerId">
          {{ $t('rich-content.form') }}
        </FieldLabel>
        <SingleSelect
          :id="pickerId"
          v-model="chosen"
          :options="choices"
          label-field="label"
          value-field="id"
          :placeholder="$t('common.select')"
          :empty-text="$t('common.nothing_found')"
        >
          <template #option="{ item }">
            <span class="min-w-0 flex-1 truncate">{{ item.label }}</span>
            <span class="shrink-0 text-xs text-muted-foreground">{{ item.tenant }}</span>
          </template>
        </SingleSelect>
      </Field>
      <p
        v-if="formId && !isFetching && !chosen"
        class="text-sm text-muted-foreground"
        data-testid="form-block-no-access"
      >
        {{ $t('rich-content.form_no_access') }}
      </p>
      <div v-if="chosen" class="flex flex-wrap gap-2">
        <a
          :href="route('forms.show', chosen.id)"
          target="_blank"
          rel="noopener noreferrer"
          :class="buttonVariants({ variant: 'outline', size: 'sm', voice: 'sentence' })"
          data-testid="form-block-answers"
        >
          <Inbox class="size-4" aria-hidden="true" />
          {{ $t('rich-content.form_answers') }}
          <span class="text-muted-foreground tabular-nums">{{ chosen.answers }}</span>
        </a>
        <a
          v-if="chosen.canUpdate"
          :href="route('forms.edit', chosen.id)"
          target="_blank"
          rel="noopener noreferrer"
          :class="buttonVariants({ variant: 'outline', size: 'sm', voice: 'sentence' })"
          data-testid="form-block-edit"
        >
          <Pencil class="size-4" aria-hidden="true" />
          {{ $t('common.edit') }}
        </a>
      </div>
      <div v-if="formId" class="flex min-h-11 items-center justify-between gap-3">
        <FieldLabel :for="titleId">
          {{ $t('rich-content.form_show_title') }}
        </FieldLabel>
        <Switch :id="titleId" v-model="showTitle" data-testid="form-block-show-title" />
      </div>
    </template>

    <template v-else>
      <Field>
        <FieldLabel>{{ $t('rich-content.form_question') }}</FieldLabel>
        <MultiLocaleInput v-model:input="question" />
      </Field>
      <FormSegmentedControl
        v-model="answer"
        :options="answers"
        :label="$t('rich-content.form_answer_type')"
      />
      <div class="flex min-h-11 items-center gap-3">
        <Checkbox :id="anonymousId" v-model="anonymous" />
        <Label :for="anonymousId" class="cursor-pointer">{{
          $t('forms.fields.is_anonymous')
        }}</Label>
      </div>
      <p v-if="error" role="alert" class="text-sm text-destructive">
        {{ error }}
      </p>
      <Button
        type="button"
        variant="brand"
        class="self-start"
        :disabled="isCreating || !hasQuestion"
        data-testid="form-block-create"
        @click="create"
      >
        <Loader2 v-if="isCreating" class="size-4 animate-spin" />
        {{ entityText('add', 'form') }}
      </Button>
    </template>
  </div>
</template>

<script setup lang="ts">
import { Inbox, Loader2, Pencil } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
/**
 * Chooses the form a block embeds, or creates a one-question form for it. A created form is saved
 * at once and stays in the forms list even when the page is not saved.
 */
import { computed, onMounted, ref, useId } from 'vue';

import MultiLocaleInput from '@/Components/AdminForms/MultiLocaleInput.vue';
import FormSegmentedControl from '@/Components/Patterns/FormSegmentedControl.vue';
import { Button, buttonVariants } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Field, FieldLabel } from '@/Components/ui/field';
import { Label } from '@/Components/ui/label';
import { SingleSelect } from '@/Components/ui/single-select';
import { Switch } from '@/Components/ui/switch';
import { apiRequest } from '@/Composables/apiRequest';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { entityText } from '@/Utils/entityText';

import { useFormBlockAccess } from './formBlockAccess';

interface FormRow {
  id: string;
  name: { lt: string; en: string };
  tenant: { shortname: string };
  registrations_count: number;
  can: { update: boolean; embed: boolean };
}

const formId = defineModel<string | null | undefined>('formId', { required: true });
const showTitle = defineModel<boolean>('showTitle', { default: false });

const { tenantId, canPick, canCreate } = useFormBlockAccess();
const pickerId = useId();
const anonymousId = useId();
const titleId = useId();

const mode = ref<'pick' | 'create'>(formId.value || !canCreate.value ? 'pick' : 'create');
const modes = computed(() => [
  { value: 'pick' as const, label: $t('rich-content.form_pick') },
  { value: 'create' as const, label: $t('rich-content.form_quick') },
]);

const rows = ref<FormRow[]>([]);
const isFetching = ref(true);

const toChoice = (row: FormRow) => ({
  id: row.id,
  label: getTranslatedValue(row.name, getActiveLanguage() as 'lt' | 'en'),
  tenant: $t(row.tenant.shortname),
  answers: row.registrations_count,
  canUpdate: row.can.update,
});
const choices = computed(() =>
  rows.value.filter((row) => row.can.embed || row.id === formId.value).map(toChoice),
);
const chosen = computed({
  get: () => choices.value.find((choice) => choice.id === formId.value) ?? null,
  set: (choice) => {
    formId.value = choice?.id ?? null;
  },
});

onMounted(async () => {
  if (canPick.value) {
    const { data } = await apiRequest<{ items: FormRow[] }>(
      route('api.v1.admin.forms.index', { per_page: 100 }),
      { showErrorToast: true },
    );
    rows.value = [...rows.value, ...(data?.items ?? [])];
  }
  isFetching.value = false;
});

const question = ref({ lt: '', en: '' });
const answer = ref<'short' | 'long'>('long');
const answers = computed(() => [
  { value: 'long' as const, label: $t('rich-content.form_answer_long') },
  { value: 'short' as const, label: $t('rich-content.form_answer_short') },
]);
const anonymous = ref(true);
const isCreating = ref(false);
const error = ref('');
const hasQuestion = computed(() => Boolean(question.value.lt.trim() || question.value.en.trim()));

async function create() {
  isCreating.value = true;
  error.value = '';
  const { ok, data, message } = await apiRequest<FormRow>(route('api.v1.admin.forms.store'), {
    method: 'POST',
    body: {
      name: question.value,
      description: { lt: '', en: '' },
      path: { lt: null, en: null },
      tenant_id: tenantId.value,
      is_anonymous: anonymous.value,
      form_fields: [
        {
          type: 'string',
          subtype: answer.value === 'long' ? 'textarea' : null,
          label: question.value,
          is_required: true,
          order: 1,
        },
      ],
    },
  });
  isCreating.value = false;

  if (!ok || !data) {
    error.value = message ?? $t('rich-content.form_create_failed');
    return;
  }
  rows.value = [data, ...rows.value];
  formId.value = data.id;
  mode.value = 'pick';
}
</script>
