<template>
  <FormPage
    :title="resourceTitle || (isEditing ? $t('Išteklius') : entityText('new', 'resource'))"
    :bar-title="
      isEditing
        ? getTranslatedValue(resource.name, undefined, $t('Išteklius'))
        : entityText('new', 'resource')
    "
    :lead="
      isEditing
        ? undefined
        : $t(
            'Pridėk ištekliaus pavadinimą, vietą ir kiekį — nuotraukas ir aprašymą galėsi papildyti vėliau.',
          )
    "
    :entity-type="ModelEnum.RESOURCE"
    required-note
    :back-href="route('resources.index')"
    :back-label="capitalize($tChoice('entities.resource.model', 2))"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="isEditing ? 'edit' : 'create'"
    :locale="activeLocale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    :activity-subject="props.resource.id ? { type: 'resource', id: props.resource.id } : undefined"
    :created-at="'created_at' in props.resource ? props.resource.created_at : undefined"
    :updated-at="'updated_at' in props.resource ? props.resource.updated_at : undefined"
    @update:locale="activeLocale = $event"
    @submit="emit('submit:form', form)"
  >
    <FormFieldWrapper
      id="resource-name"
      :label="$t('forms.fields.title')"
      required
      :error="form.errors[`name.${activeLocale}`]"
    >
      <Input
        id="resource-name"
        v-model="form.name[activeLocale]"
        :placeholder="RESOURCE_PLACEHOLDERS.title[activeLocale]"
      />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="resource-description"
      :label="$t('forms.fields.description')"
      required
      :error="form.errors[`description.${activeLocale}`]"
    >
      <Textarea
        id="resource-description"
        v-model="form.description[activeLocale]"
        rows="4"
        :placeholder="RESOURCE_PLACEHOLDERS.description[activeLocale]"
      />
    </FormFieldWrapper>

    <ImageGalleryField
      id="resource-media"
      v-model:files="mediaFiles"
      :label="$t('reservations.resource.photos')"
      :max="10"
      accept="image/jpg,image/jpeg,image/png,image/webp"
      :existing="existingMediaItems"
      @remove:existing="handleRemoveExistingMedia"
    />

    <!-- Read-only here: the reservations belong to the resource page, which has the full history. -->
    <FormFieldWrapper
      v-if="isEditing && reservations"
      id="resource-reservations"
      :label="$t('reservations.resource.recent')"
    >
      <p v-if="reservations.length === 0" class="text-sm text-muted-foreground">
        {{ $t('reservations.resource.recent_empty') }}
      </p>
      <CollectionRowList
        v-else
        :items="reservations"
        :item-key="(booking) => booking.id"
        frame="panel"
        data-testid="resource-recent-reservations"
      >
        <template #default="{ item: booking }">
          <ResourceBookingRow :booking />
        </template>
      </CollectionRowList>
      <Link
        v-if="props.resource.id"
        :href="route('resources.show', props.resource.id)"
        class="inline-flex items-center gap-1 text-sm font-semibold text-brand hover:text-foreground"
      >
        {{ $t('reservations.resource.full_history') }}
        <ArrowRight class="size-4" aria-hidden="true" />
      </Link>
    </FormFieldWrapper>

    <template #aside>
      <FormPanel :title="$t('Priskyrimas ir nustatymai')" :icon="Boxes">
        <TenantSelectField
          id="resource-tenant"
          v-model="form.tenant_id"
          :tenants="assignableTenants"
          :error="form.errors.tenant_id"
        />

        <FormFieldWrapper
          id="resource-category"
          :label="$t('Kategorija')"
          :error="form.errors.resource_category_id"
        >
          <NativeSelect
            id="resource-category"
            v-model="form.resource_category_id"
            placeholder-selectable
            :placeholder-value="null"
            :options="categorySelectOptions"
            :placeholder="$t('Be kategorijos')"
          />
        </FormFieldWrapper>

        <div class="flex items-start gap-2.5 pt-1">
          <Checkbox
            id="resource-reservable"
            class="mt-0.5"
            :model-value="Boolean(form.is_reservable)"
            @update:model-value="form.is_reservable = $event === true"
          />
          <div class="space-y-0.5">
            <Label for="resource-reservable" class="cursor-pointer text-sm font-normal">
              {{ capitalize($t('entities.reservation.is_reservable')) }}
            </Label>
            <p class="text-xs text-muted-foreground">
              {{ $t('Nerezervuojamo ištekliaus kiti negali užsisakyti.') }}
            </p>
            <p v-if="form.errors.is_reservable" class="text-xs text-destructive">
              {{ form.errors.is_reservable }}
            </p>
          </div>
        </div>
      </FormPanel>

      <FormPanel :title="$t('Vieta ir kiekis')" :icon="MapPin">
        <FormFieldWrapper
          id="resource-location"
          :label="$t('forms.fields.location')"
          :hint="$t('Patalpa, spinta ar kita vieta, kur laikomas išteklius.')"
          required
          :error="form.errors.location"
        >
          <Input
            id="resource-location"
            v-model="form.location"
            :placeholder="$t('pvz. Naugarduko g. 24, 010 kab.')"
          />
        </FormFieldWrapper>

        <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-4">
          <FormFieldWrapper
            id="capacity"
            :label="$t('forms.fields.quantity')"
            required
            :error="form.errors.capacity"
          >
            <NumberField id="capacity" v-model="form.capacity" :min="1" />
          </FormFieldWrapper>

          <FormFieldWrapper
            id="resource-identifier"
            :label="$t('Identifikacinis kodas')"
            :hint="$t('Vidinis inventoriaus ar ženklinimo numeris.')"
            :error="form.errors.identifier"
          >
            <Input id="resource-identifier" v-model="form.identifier" placeholder="PRJ-CB-01-K" />
          </FormFieldWrapper>
        </div>
      </FormPanel>
    </template>

    <template v-if="isEditing && enableDelete" #danger-zone>
      <ArchivableDangerZone
        v-if="props.resource.id"
        entity="resources"
        noun="resource"
        :record-id="props.resource.id"
        :name="resourceTitle"
        @delete="emit('delete')"
      />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, Boxes, MapPin } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { capitalize, computed, ref, watch } from 'vue';

import { ArchivableDangerZone } from '@/Components/Archive';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormPanel } from '@/Components/Patterns';
import ResourceBookingRow, {
  type ResourceBooking,
} from '@/Components/Reservations/ResourceBookingRow.vue';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { NativeSelect } from '@/Components/ui/native-select';
import { NumberField } from '@/Components/ui/number-field';
import { Textarea } from '@/Components/ui/textarea';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { RESOURCE_PLACEHOLDERS } from '@/Constants/I18n/Placeholders';
import { ModelEnum } from '@/Types/enums';
import { entityText } from '@/Utils/entityText';

import FormFieldWrapper from './FormFieldWrapper.vue';
import ImageGalleryField from './ImageGalleryField.vue';
import type {
  ResourceCreationTemplate,
  ResourceMediaEntry,
  ResourceEditType,
} from './resourceFormTypes';
import TenantSelectField from './TenantSelectField.vue';

const props = defineProps<{
  resource: ResourceCreationTemplate | ResourceEditType;
  categories: App.Entities.ResourceCategory[];
  assignableTenants: App.Entities.Tenant[];
  /** Create mode when set: keeps the draft across a failed submit. */
  rememberKey?: 'CreateResource';
  enableDelete?: boolean;
  /** Edit only: the newest few reservations, shaped as on the resource page. */
  reservations?: ResourceBooking[];
}>();

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const isEditing = computed(() => !props.rememberKey);
const activeLocale = ref<'lt' | 'en'>('lt');

const resourceTitle = computed(() => form.name?.[activeLocale.value] || form.name?.lt || '');

const categorySelectOptions = computed(() =>
  props.categories.map((category) => ({
    value: category.id,
    label: category.name,
  })),
);

const form = props.rememberKey
  ? useForm(props.rememberKey, props.resource)
  : useForm(props.resource);

// Error keys that are not the id of the field they belong to.
const fieldIds = {
  'name.lt': 'resource-name',
  'name.en': 'resource-name',
  'description.lt': 'resource-description',
  'description.en': 'resource-description',
  tenant_id: 'resource-tenant',
  resource_category_id: 'resource-category',
  location: 'resource-location',
  identifier: 'resource-identifier',
};

const missingLocaleCounts = computed(() => ({
  lt: (form.name.lt ? 0 : 1) + (form.description.lt ? 0 : 1),
  en: (form.name.en ? 0 : 1) + (form.description.en ? 0 : 1),
}));

// Deferred upload files
const mediaFiles = ref<File[]>([]);

// Precognition's form type loses the media union.
const media = computed({
  get: () => (form as unknown as { media: ResourceMediaEntry[] }).media,
  set: (entries: ResourceMediaEntry[]) => {
    (form as unknown as { media: ResourceMediaEntry[] }).media = entries;
  },
});

// Existing media (edit mode only) — shown as previews in ImageUpload
const existingMediaItems = computed(() =>
  media.value.filter(
    (item): item is Extract<ResourceMediaEntry, { id: string | number }> => 'id' in item,
  ),
);

function handleRemoveExistingMedia(item: { id: string | number }) {
  media.value = media.value.filter((image) => !('id' in image && image.id === item.id));
}

// Sync newly added files into the form, keeping already-retained existing media intact
watch(mediaFiles, (files) => {
  const retained = media.value.filter((image) => !('file' in image));
  media.value = [...retained, ...files.map((file) => ({ file, status: 'pending' as const }))];
});
</script>
