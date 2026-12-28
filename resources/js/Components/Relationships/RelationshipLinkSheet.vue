<template>
  <SheetForm
    v-model:open="open"
    :created-at="link?.created_at"
    :updated-at="link?.updated_at"
    :title="link ? entityText('edit', 'relationship') : entityText('add', 'relationship')"
    :description="
      $t('Rodyklė rodo, kas ką mato: šaltinio nariai mato tikslo posėdžius ir darbotvarkes.')
    "
    :processing="form.processing"
    :dirty="form.isDirty"
    :disabled="!link && !form.other_id"
    @cancel="reset"
    @submit="submit"
  >
    <!-- Picking replaces the sheet's content: no dialog inside a dialog. -->
    <div v-if="picking" class="flex min-h-0 flex-col gap-3" data-testid="relationship-link-picker">
      <Button
        type="button"
        variant="ghost"
        size="sm"
        voice="sentence"
        class="self-start u-touch"
        @click="picking = false"
      >
        <ArrowLeft class="size-4" aria-hidden="true" />
        {{ $t('common.back') }}
      </Button>
      <InlineCollectionSelect
        collection="institutions"
        :disabled-ids="new Set([`institutions-${recordId}`])"
        :confirm-label="$t('common.select')"
        :search-placeholder="$t('Ieškoti institucijos pagal pavadinimą...')"
        @confirm="pickInstitution"
      />
    </div>

    <template v-else>
      <FormFieldWrapper
        id="relationship-other"
        :label="subject === 'institution' ? $t('Institucija') : $t('Institucijos tipas')"
        :error="otherError"
        :required="!link"
      >
        <p v-if="link" class="text-sm font-medium">
          {{ link.other.name }}
        </p>
        <Button
          v-else-if="subject === 'institution'"
          id="relationship-other"
          type="button"
          variant="field"
          class="w-full"
          @click="picking = true"
        >
          <span class="truncate" :class="{ 'text-muted-foreground': !otherName }">
            {{ otherName || $t('Pasirinkti instituciją…') }}
          </span>
          <ChevronsUpDown class="size-4 opacity-50" aria-hidden="true" />
        </Button>
        <TypeTreeSelect
          v-else
          id="relationship-other"
          v-model="form.other_id"
          :types="typeChoices"
          label-field="name"
          as-string
          :placeholder="$t('common.choose_type')"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        v-if="!link"
        id="relationship-direction"
        :label="$t('Kryptis')"
        :hint="
          form.direction === 'outgoing'
            ? $t(':record nariai matys pasirinktą', { record: recordName })
            : $t('Pasirinktos nariai matys :record', { record: recordName })
        "
      >
        <FormSegmentedControl
          v-model="form.direction"
          :options="directionOptions"
          :label="$t('Kryptis')"
          test-id-prefix="relationship-direction"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="relationship-kind"
        :label="$t('Ryšio pobūdis')"
        :error="form.errors.kind"
      >
        <NativeSelect id="relationship-kind" v-model="form.kind" :options="kinds" />
      </FormFieldWrapper>

      <div class="overflow-hidden u-panel">
        <FormCheckboxRow
          v-model="form.mutual"
          :label="$t('Abipusis ryšys')"
          :hint="$t('Abiejų pusių nariai matys vieni kitų posėdžius ir darbotvarkes.')"
        />
      </div>

      <PassedAgendaItemsField
        v-if="passTemplates?.length"
        v-model="form.passes"
        :templates="passTemplates"
        :from="passesFrom"
        :to="passesTo"
      />

      <FormFieldWrapper
        v-if="subject === 'type' && !link"
        id="relationship-scope"
        :label="$t('Aprėptis')"
        :hint="scopeHints[form.scope]"
        :error="form.errors.scope"
      >
        <FormSegmentedControl
          v-model="form.scope"
          :options="scopeOptions"
          :label="$t('Aprėptis')"
          test-id-prefix="relationship-scope"
          stack-when-narrow
        />
      </FormFieldWrapper>
    </template>
  </SheetForm>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowLeft, ChevronsUpDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { TypeTreeSelect } from '@/Components/AdminForms/TypeTree';
import { FormCheckboxRow, SheetForm } from '@/Components/Patterns';
import FormSegmentedControl, {
  type FormSegmentOption,
} from '@/Components/Patterns/FormSegmentedControl.vue';
import { InlineCollectionSelect } from '@/Components/Pickers';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';
import { NativeSelect } from '@/Components/ui/native-select';
import { InstitutionTypeLinkScope } from '@/Types/enums';
import { entityText } from '@/Utils/entityText';

import PassedAgendaItemsField from './PassedAgendaItemsField.vue';
import type {
  PassRules,
  PassTemplateOption,
  RelationKindOption,
  RelationshipLinkRow,
  RelationshipSubject,
  RelationshipTypeOption,
} from './types';

const props = defineProps<{
  subject: RelationshipSubject;
  recordId: string;
  recordName: string;
  /** Editing this link; creating when null. */
  link: RelationshipLinkRow | null;
  kinds: RelationKindOption[];
  passTemplates?: PassTemplateOption[];
  typeOptions?: RelationshipTypeOption[];
}>();

const open = defineModel<boolean>('open', { required: true });

type Direction = 'outgoing' | 'incoming';

const form = useForm({
  other_id: '',
  direction: 'outgoing' as Direction,
  kind: 'related',
  mutual: false,
  passes: null as PassRules | null,
  scope: InstitutionTypeLinkScope.SameTenant as InstitutionTypeLinkScope,
});

// The server names the field by what is linked, not by the form's own key.
const otherError = computed(() => {
  const errors = form.errors as Record<string, string | undefined>;
  return errors.other_institution_id ?? errors.other_type_id;
});

const picking = ref(false);
const otherName = ref('');

const directionOptions = computed<FormSegmentOption<Direction>[]>(() => [
  { value: 'outgoing', label: $t('Ši → kita') },
  { value: 'incoming', label: $t('Kita → ši') },
]);

// Items travel against the arrow: from the body that is seen to the body that sees it.
const linkedName = computed(
  () =>
    (props.subject === 'type'
      ? (props.link?.other.name ??
        props.typeOptions?.find((option) => option.id === form.other_id)?.name)
      : otherName.value) || $t('pending_agenda.passes_other'),
);
// A type linked with itself has one name on both sides, so the scope tells them apart.
const side = (name: string, label: string) =>
  props.subject === 'type' && form.scope === InstitutionTypeLinkScope.MainToUnits
    ? `${name} (${label})`
    : name;
const passesFrom = computed(() =>
  side(
    form.direction === 'outgoing' ? linkedName.value : props.recordName,
    $t('pending_agenda.side_units'),
  ),
);
const passesTo = computed(() =>
  side(
    form.direction === 'outgoing' ? props.recordName : linkedName.value,
    $t('pending_agenda.side_main'),
  ),
);

const scopeOptions = computed<FormSegmentOption<InstitutionTypeLinkScope>[]>(() => [
  { value: InstitutionTypeLinkScope.SameTenant, label: $t('Padalinio viduje') },
  { value: InstitutionTypeLinkScope.MainToUnits, label: $t('Centrinis → padaliniai') },
  { value: InstitutionTypeLinkScope.AllTenants, label: $t('Tarp visų padalinių') },
]);

const scopeHints = computed<Record<InstitutionTypeLinkScope, string>>(() => ({
  [InstitutionTypeLinkScope.SameTenant]: $t('Susiejamos tik to paties padalinio institucijos.'),
  [InstitutionTypeLinkScope.MainToUnits]: $t(
    'Šaltinio tipo institucijos Centriniame biure susiejamos su tikslo tipo institucijomis visuose padaliniuose.',
  ),
  [InstitutionTypeLinkScope.AllTenants]: $t(
    'Susiejamos visų padalinių ir Centrinio biuro institucijos, nepriklausomai nuo padalinio.',
  ),
}));

// The record's own type stays selectable: a self-link relates same-type institutions.
const typeChoices = computed<RelationshipTypeOption[]>(() =>
  (props.typeOptions ?? []).map((option) =>
    option.id === props.recordId
      ? { ...option, name: `${option.name} (${$t('to paties tipo institucijos')})` }
      : option,
  ),
);

watch(
  open,
  (isOpen) => {
    if (!isOpen) {
      return;
    }

    form.defaults({
      other_id: props.link?.other.id ?? '',
      direction: props.link?.direction ?? 'outgoing',
      kind: props.link?.kind ?? 'related',
      mutual: props.link?.mutual ?? false,
      passes: props.link?.passes ?? null,
      scope: props.link?.scope ?? InstitutionTypeLinkScope.SameTenant,
    });
    reset();
  },
  { immediate: true },
);

function reset(): void {
  form.reset();
  form.clearErrors();
  picking.value = false;
  otherName.value = props.link?.other.name ?? '';
}

function pickInstitution(hits: NormalizedSearchHit[]): void {
  form.other_id = hits[0]?.recordId ?? '';
  otherName.value = hits[0]?.title ?? '';
  picking.value = false;
}

function submit(): void {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      form.defaults();
      open.value = false;
    },
  };

  if (props.link) {
    form
      .transform((data) => ({ kind: data.kind, mutual: data.mutual, passes: data.passes }))
      .patch(
        route(
          props.subject === 'institution'
            ? 'institutionLinks.update'
            : 'institutionTypeLinks.update',
          props.link.id,
        ),
        options,
      );

    return;
  }

  if (props.subject === 'institution') {
    form
      .transform(({ other_id, direction, kind, mutual, passes }) => ({
        other_institution_id: other_id,
        direction,
        kind,
        mutual,
        passes,
      }))
      .post(route('institutions.links.store', props.recordId), options);

    return;
  }

  form
    .transform(({ other_id, ...data }) => ({ other_type_id: other_id, ...data }))
    .post(route('institutionTypes.links.store', props.recordId), options);
}
</script>
