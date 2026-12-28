<template>
  <FormPage
    :title="institutionTitle || (isEditing ? $t('Institucija') : entityText('new', 'institution'))"
    :bar-title
    :head-title="barTitle"
    :lead="
      isEditing
        ? undefined
        : $t(
            'Sukurk institucijos įrašą; pareigybes, kadencijas ir sekretorius pridėsi jos puslapyje.',
          )
    "
    :entity-type="ModelEnum.INSTITUTION"
    :required-note="true"
    :back-href="
      isEditing ? route('institutions.show', institution.id) : route('institutions.index')
    "
    :back-label="isEditing ? $t('Į instituciją') : $t('Institucijos')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="isEditing ? 'edit' : 'create'"
    :locale="activeLocale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    :created-at="isEditing ? (source.created_at as string | undefined) : undefined"
    :updated-at="isEditing ? (source.updated_at as string | undefined) : undefined"
    :activity-subject="
      isEditing && institution?.id ? { type: 'institution', id: institution.id } : undefined
    "
    @update:locale="activeLocale = $event"
    @submit="emit('submit:form', form)"
  >
    <div class="space-y-6">
      <FormFieldWrapper
        id="institution-name"
        :label="$t('Pavadinimas')"
        required
        :error="form.errors[`name.${activeLocale}`]"
        v-bind="fieldState(`name.${activeLocale}`)"
      >
        <Input
          id="institution-name"
          v-model="form.name[activeLocale]"
          :placeholder="FIELD_EXAMPLES.institution[activeLocale]"
          @change="checkName('name')"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="institution-short-name"
        :label="$t('forms.fields.short_name')"
        :hint="$t('Trumpas pavadinimas rodomas, kai vietos mažai.')"
        :error="form.errors[`short_name.${activeLocale}`]"
        v-bind="fieldState(`short_name.${activeLocale}`)"
      >
        <Input
          id="institution-short-name"
          v-model="form.short_name[activeLocale]"
          class="max-w-xs"
          :placeholder="FIELD_EXAMPLES.institutionShort[activeLocale]"
          @change="checkName('short_name')"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="institution-description"
        :label="$t('Aprašymas')"
        :error="form.errors[`description.${activeLocale}`]"
      >
        <TiptapEditor
          :key="activeLocale"
          v-model="form.description[activeLocale]"
          :lang="activeLocale"
          tools="description"
          html
        />
      </FormFieldWrapper>

      <FormPanel
        v-if="showContactFields"
        :title="$t('Kontaktai ir nuotraukos')"
        :description="$t('Matoma vusa.lt')"
        :icon="Contact"
        collapsible
        :open="true"
        :invalid="
          Boolean(
            form.errors.email ||
            form.errors.phone ||
            form.errors.website ||
            form.errors.facebook_url ||
            form.errors.instagram_url,
          )
        "
        data-testid="institution-contact-fields"
      >
        <div class="grid grid-cols-1 items-start gap-5 sm:grid-cols-[2fr_1fr]">
          <FormFieldWrapper id="institution-image" :label="$t('Nuotrauka')">
            <ImageUpload
              v-model:image="form.image_media"
              mode="media"
              full-width
              cropper
              :compress="false"
              focal-point
            />
          </FormFieldWrapper>

          <FormFieldWrapper
            id="institution-logo"
            data-testid="institution-logo-upload"
            :label="$t('Logotipas')"
          >
            <ImageUpload
              v-model:image="form.logo_media"
              preview-aspect="logo"
              mode="media"
              cropper
              :compress="false"
            />
          </FormFieldWrapper>
        </div>

        <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-5">
          <FormFieldWrapper
            id="institution-email"
            :label="$t('El. paštas')"
            :error="form.errors.email"
          >
            <InputWithIcon
              id="institution-email"
              v-model="form.email"
              :icon="Mail"
              type="email"
              placeholder="info@vusa.lt"
            />
          </FormFieldWrapper>

          <FormFieldWrapper
            id="institution-phone"
            :label="$t('Telefonas')"
            :error="form.errors.phone"
          >
            <InputWithIcon
              id="institution-phone"
              v-model="form.phone"
              :icon="Phone"
              type="tel"
              placeholder="+370…"
            />
          </FormFieldWrapper>
        </div>

        <FormFieldWrapper id="institution-address" :label="$t('Adresas')">
          <InputWithIcon
            id="institution-address"
            v-model="form.address[activeLocale]"
            :icon="MapPin"
            :placeholder="FIELD_EXAMPLES.address[activeLocale]"
          />
        </FormFieldWrapper>

        <FormFieldWrapper id="institution-hours" :label="$t('Darbo laikas')">
          <div class="relative">
            <Clock
              class="pointer-events-none absolute top-3 left-3 z-1 size-4 text-brand"
              aria-hidden="true"
            />
            <Textarea
              id="institution-hours"
              v-model="form.working_hours[activeLocale]"
              :placeholder="FIELD_EXAMPLES.workingHours[activeLocale]"
              rows="3"
              class="pl-10"
            />
          </div>
        </FormFieldWrapper>

        <FormFieldWrapper
          id="institution-website"
          :label="$t('Svetainė')"
          :error="form.errors.website"
        >
          <InputWithIcon
            id="institution-website"
            v-model="form.website"
            :icon="Globe"
            type="url"
            placeholder="https://…"
          />
        </FormFieldWrapper>

        <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-5">
          <FormFieldWrapper
            id="institution-facebook"
            :label="$t('Facebook')"
            :error="form.errors.facebook_url"
          >
            <InputWithIcon
              id="institution-facebook"
              v-model="form.facebook_url"
              :icon="ISimpleIconsFacebook"
              icon-class="text-[#1877F2]"
              type="url"
              placeholder="facebook.com/…"
            />
          </FormFieldWrapper>

          <FormFieldWrapper
            id="institution-instagram"
            :label="$t('Instagram')"
            :error="form.errors.instagram_url"
          >
            <InputWithIcon
              id="institution-instagram"
              v-model="form.instagram_url"
              :icon="ISimpleIconsInstagram"
              icon-class="text-[#E4405F]"
              type="url"
              placeholder="instagram.com/…"
            />
          </FormFieldWrapper>
        </div>
      </FormPanel>
    </div>

    <template #aside>
      <FormPanel :title="$t('forms.fields.public_page')" :icon="Globe" flush>
        <FormCheckboxRow
          id="institution-public"
          v-model="form.is_public"
          :label="$t('forms.fields.shown_publicly')"
          :hint="$t('forms.helpers.shown_publicly')"
        />
      </FormPanel>

      <FormPanel :title="$t('Padalinys ir tipas')" :icon="Building2">
        <TenantSelectField
          id="institution-tenant"
          v-model="form.tenant_id"
          :tenants="assignableTenants"
          required
          :error="form.errors.tenant_id"
        />

        <FormFieldWrapper
          id="institution-types"
          :label="$t('Institucijos tipas')"
          :error="form.errors.types"
        >
          <TypeTreeMultiSelect
            id="institution-types"
            v-model="form.types"
            :types="institutionTypes"
            :placeholder="$t('Pasirink tipus')"
          />
          <div v-if="resolvedScope" class="flex flex-wrap items-center gap-2 pt-1">
            <InstitutionScopeBadge :scope="resolvedScope" />
            <span class="text-xs text-muted-foreground">
              {{
                showContactFields
                  ? $t('forms.helpers.governance_scope_internal_fields')
                  : $t('forms.helpers.governance_scope_external_fields')
              }}
            </span>
          </div>
        </FormFieldWrapper>

        <FormFieldWrapper
          v-if="showsStudyPrograms"
          id="institution-study-programs"
          :label="$t('Studijų programos')"
          :hint="$t('Programos, kurias kuruoja šis komitetas.')"
          :error="studyProgramsError"
        >
          <MultiSelect
            id="institution-study-programs"
            v-model="selectedStudyPrograms"
            :options="studyProgramOptions"
            value-field="value"
            :placeholder="$t('Pasirink studijų programas')"
            :empty-text="
              form.tenant_id ? $t('common.nothing_found') : $t('Pirmiausia pasirink padalinį')
            "
          >
            <template #selected-item="{ item }">
              <span class="max-w-52 truncate" :title="item.label">{{ item.label }}</span>
            </template>
          </MultiSelect>
        </FormFieldWrapper>
      </FormPanel>

      <FormPanel
        v-if="isEditing && duties"
        :title="$t('Pareigybės')"
        :icon="Briefcase"
        :count="duties.length"
        flush
        collapsible
        :open="true"
        data-testid="institution-duties-panel"
      >
        <template #action>
          <SectionHeaderAction
            external
            tone="muted"
            :icon="ExternalLink"
            :label="canReorderDuties ? $t('Keisti tvarką') : $t('Pareigybės')"
            :href="
              route('institutions.show', {
                institution: institution.id,
                tab: 'duties',
                ...(canReorderDuties && { highlight: 'reorder' }),
              })
            "
          />
        </template>
        <CollectionRowList
          v-if="duties.length"
          :items="duties.slice(0, DUTY_PREVIEW_LIMIT)"
          :item-key="(duty) => duty.id"
          :row-hover="() => false"
          frame="flush"
        >
          <template #default="{ item: duty }">
            <!-- A new tab, so unsaved edits in this form survive. -->
            <div class="flex items-center">
              <a
                v-if="duty.can_view"
                :href="route('duties.show', duty.id)"
                target="_blank"
                rel="noopener noreferrer"
                :class="[
                  ROW_LINK_CLASS,
                  'group flex-1 text-sm text-foreground hover:bg-foreground/[0.05]',
                ]"
              >
                <span class="min-w-0 self-center truncate">{{ duty.name }}</span>
                <ExternalLink
                  class="size-3.5 shrink-0 self-center text-muted-foreground opacity-60 group-hover:opacity-100"
                  aria-hidden="true"
                />
              </a>
              <p v-else class="min-w-0 flex-1 truncate px-4 py-2.5 text-sm text-foreground">
                {{ duty.name }}
              </p>
              <div class="shrink-0 pr-2.5">
                <LastDutyMembers
                  v-if="duty.last_members?.length"
                  :members="duty.last_members"
                  stacked
                  class="max-w-40 sm:max-w-64"
                />
                <DutyHoldersPopover
                  v-else
                  :holders="duty.current_users ?? []"
                  :max="3"
                  avatars-only
                  new-tab
                />
              </div>
            </div>
          </template>
        </CollectionRowList>
        <p v-else class="px-4 py-3 text-sm text-muted-foreground">
          {{ entityText('none', 'duty') }}
        </p>
        <a
          v-if="duties.length > DUTY_PREVIEW_LIMIT"
          :href="route('institutions.show', { institution: institution.id, tab: 'duties' })"
          target="_blank"
          rel="noopener noreferrer"
          :class="[
            ROW_LINK_CLASS,
            'border-t border-border/60 text-xs text-muted-foreground hover:bg-foreground/[0.05] hover:text-foreground',
          ]"
          data-testid="institution-duties-rest"
        >
          {{
            $t('forms.helpers.more_duties', { count: String(duties.length - DUTY_PREVIEW_LIMIT) })
          }}
        </a>
      </FormPanel>
    </template>

    <template #advanced>
      <div v-if="aliasBaseUrl" class="flex flex-col gap-2">
        <PermalinkField
          id="institution-alias"
          v-model:keep-old-url="form.keep_old_url"
          :permalink="form.alias"
          :base-url="aliasBaseUrl"
          :view-url="isEditing ? publicUrl : undefined"
          :disabled="isEditing && aliasPinned"
          :explanation="
            isEditing ? $t('Padalinio ir centrinio biuro nuorodos nekeičiamos.') : undefined
          "
          :hint="
            isEditing
              ? undefined
              : $t(
                  'Mažosios raidės, skaičiai ir brūkšneliai. Palik tuščią – sukursime iš pavadinimo.',
                )
          "
          :changed="isEditing && aliasChanged"
          :keep-old-url-label="
            isEditing ? $t('Sena nuoroda ir toliau nukreips į šią instituciją') : undefined
          "
          v-bind="fieldState('alias')"
          @update:permalink="form.alias = $event"
          @change="checkAlias"
        />
        <p v-if="form.errors.alias" class="text-xs text-destructive">
          {{ form.errors.alias }}
        </p>
        <PermalinkPreviewHint
          v-if="(!isEditing && !form.alias) || renamedWithUntouchedAlias"
          :preview="aliasPreview.preview.value"
          :is-checking="aliasPreview.isChecking.value"
        />
        <PublicUrlHistoryCard
          v-if="isEditing"
          :urls="publicUrls"
          :destroy-route="(id) => route('institutions.publicUrls.destroy', [institution.id, id])"
        />
      </div>
      <FormFieldWrapper
        v-else
        id="institution-alias"
        :label="$t('Nuoroda')"
        :hint="
          $t('Mažosios raidės, skaičiai ir brūkšneliai. Palik tuščią – sukursime iš pavadinimo.')
        "
        :error="form.errors.alias"
        v-bind="fieldState('alias')"
      >
        <Input id="institution-alias" v-model="form.alias" type="text" @change="checkAlias" />
        <PermalinkPreviewHint
          v-if="!form.alias"
          :preview="aliasPreview.preview.value"
          :is-checking="aliasPreview.isChecking.value"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="institution-periodicity"
        :label="$t('Posėdžių periodiškumas')"
        :hint="
          $t(
            'Perrašo tipo nustatymą. Jei nenurodyta, naudojamas tipo arba numatytasis 30 dienų nustatymas.',
          )
        "
      >
        <div class="flex items-center gap-2">
          <Input
            id="institution-periodicity"
            v-model.number="form.meeting_periodicity_days"
            type="number"
            :min="1"
            :max="365"
            placeholder="30"
            class="w-24"
          />
          <span class="text-sm text-muted-foreground">{{ $t('dienų') }}</span>
        </div>
      </FormFieldWrapper>
    </template>

    <template v-if="isEditing && enableDelete" #danger-zone>
      <ArchivableDangerZone
        entity="institutions"
        noun="institution"
        :record-id="institution.id"
        :name="institutionTitle"
        :note="$t('forms.delete_notes.institution')"
        @delete="emit('delete')"
      />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
  Briefcase,
  Building2,
  Clock,
  Contact,
  ExternalLink,
  Globe,
  Mail,
  MapPin,
  Phone,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';
import ISimpleIconsFacebook from '~icons/simple-icons/facebook';
import ISimpleIconsInstagram from '~icons/simple-icons/instagram';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import PermalinkField from '@/Components/AdminForms/PermalinkField.vue';
import PermalinkPreviewHint from '@/Components/AdminForms/PermalinkPreviewHint.vue';
import PublicUrlHistoryCard from '@/Components/AdminForms/PublicUrlHistoryCard.vue';
import TenantSelectField from '@/Components/AdminForms/TenantSelectField.vue';
import { TypeTreeMultiSelect } from '@/Components/AdminForms/TypeTree';
import { ArchivableDangerZone } from '@/Components/Archive';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';
import DutyHoldersPopover from '@/Components/Duties/DutyHoldersPopover.vue';
import LastDutyMembers from '@/Components/Duties/LastDutyMembers.vue';
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import InstitutionScopeBadge from '@/Components/Institutions/InstitutionScopeBadge.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import SectionHeaderAction from '@/Components/Patterns/SectionHeaderAction.vue';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Input, InputWithIcon } from '@/Components/ui/input';
import { MultiSelect } from '@/Components/ui/multi-select';
import { Textarea } from '@/Components/ui/textarea';
import { useLiveValidation } from '@/Composables/useLiveValidation';
import { usePermalinkPreview } from '@/Composables/usePermalinkPreview';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';
import type { LastDutyMember, UserWithPivot } from '@/Types/DutyAssignment';
import { InstitutionScope, ModelEnum } from '@/Types/enums';
import type { ImageData } from '@/Types/media';
import { entityText } from '@/Utils/entityText';

interface Translated {
  lt: string;
  en: string;
}

export interface InstitutionStudyProgram {
  id: string;
  name: string;
  degree: string;
  tenant_id: number;
  tenant: string;
}

export interface InstitutionDutyName {
  id: string;
  name: string;
  can_view?: boolean;
  current_users?: UserWithPivot[];
  last_members?: LastDutyMember[];
}

const props = defineProps<{
  institution: App.Entities.Institution;
  institutionTypes: App.Entities.InstitutionType[];
  assignableTenants: Array<App.Entities.Tenant>;
  /** Public base address per permitted tenant id, used on create so the alias follows the chosen padalinys. */
  aliasBaseUrls?: Record<number, string>;
  /** In their display order; reordering itself lives on the record. */
  duties?: InstitutionDutyName[];
  /** Types whose institutions look after study programmes, subtypes included (AtstovavimasSettings). */
  committeeTypeIds?: number[];
  studyPrograms?: InstitutionStudyProgram[];
  /** Create mode when set: keeps the draft across a failed submit. */
  rememberKey?: string;
  enableDelete?: boolean;
}>();

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const isEditing = computed(() => !props.rememberKey);

const DUTY_PREVIEW_LIMIT = 5;
const canReorderDuties = computed(() => (props.duties?.length ?? 0) > 1);
const activeLocale = ref<'lt' | 'en'>('lt');

// A never-set translatable arrives as null (or `[]` for an empty JSON object).
const asTranslated = (value: unknown): Translated => {
  if (typeof value === 'string') {
    return { lt: value, en: '' };
  }

  const text = (
    value && typeof value === 'object' && !Array.isArray(value) ? value : {}
  ) as Partial<Translated>;

  return { lt: text.lt ?? '', en: text.en ?? '' };
};

const source = props.institution as unknown as Record<string, unknown>;

const initial = () => ({
  name: asTranslated(source.name),
  short_name: asTranslated(source.short_name),
  description: asTranslated(source.description),
  address: asTranslated(source.address),
  working_hours: asTranslated(source.working_hours),
  tenant_id: (source.tenant_id ?? null) as number | null,
  is_public: source.is_public !== false && source.is_public !== 0,
  types: (Array.isArray(source.types) ? source.types : []) as number[],
  study_program_ids: (Array.isArray(source.study_program_ids)
    ? source.study_program_ids
    : []) as string[],
  image_media: (source.image_media ?? null) as ImageData | null,
  logo_media: (source.logo_media ?? null) as ImageData | null,
  email: (source.email ?? '') as string,
  phone: (source.phone ?? '') as string,
  website: (source.website ?? '') as string,
  facebook_url: (source.facebook_url ?? '') as string,
  instagram_url: (source.instagram_url ?? '') as string,
  alias: (source.alias ?? '') as string,
  keep_old_url: true,
  meeting_periodicity_days: (source.meeting_periodicity_days ?? null) as number | null,
});

const form = (
  props.rememberKey ? useForm(props.rememberKey, initial()) : useForm(initial())
).withPrecognition(() =>
  isEditing.value
    ? { method: 'patch', url: route('institutions.update', props.institution.id) }
    : { method: 'post', url: route('institutions.store') },
);
const { check, fieldState } = useLiveValidation(form);

/** Only the Lithuanian names must be unique. */
function checkName(field: 'name' | 'short_name') {
  if (activeLocale.value === 'lt') {
    check(`${field}.lt`);
  }
}

/** The server fills in an empty alias. */
function checkAlias() {
  if (form.alias) {
    check('alias');
  } else {
    form.clearErrors('alias');
  }
}

// Linked programmes stay visible even after the type changes, so they are never kept unnoticed.
const showsStudyPrograms = computed(
  () =>
    form.study_program_ids.length > 0 ||
    form.types.some((type) => props.committeeTypeIds?.includes(type)),
);

const studyProgramOptions = computed(() => {
  const all = props.studyPrograms ?? [];
  const isOwn = (program: InstitutionStudyProgram) => program.tenant_id === form.tenant_id;
  const others = all.filter(
    (program) =>
      !isOwn(program) && (isEditing.value || form.study_program_ids.includes(program.id)),
  );

  return [...all.filter(isOwn), ...others].map((program) => ({
    value: program.id,
    label: `${program.name} (${program.degree})${isOwn(program) ? '' : ` · ${program.tenant}`}`,
  }));
});
const selectedStudyPrograms = computed({
  get: () =>
    studyProgramOptions.value.filter((option) => form.study_program_ids.includes(option.value)),
  set: (options) => {
    form.study_program_ids = options.map((option) => option.value);
  },
});
const studyProgramsError = computed(
  () =>
    Object.entries(form.errors as Record<string, string>).find(([key]) =>
      key.startsWith('study_program_ids'),
    )?.[1],
);

// Read from the props, since saving keeps this form mounted with the new address.
const saved = computed(() => props.institution as unknown as Record<string, unknown>);
const savedAlias = computed(() => (saved.value.alias ?? '') as string);
const savedName = computed(() => asTranslated(saved.value.name).lt);
const publicUrl = computed(() => (saved.value.public_url ?? undefined) as string | undefined);
const publicUrls = computed(
  () => (saved.value.public_urls ?? []) as Array<{ id: number; url: string; locale: string }>,
);
const aliasPinned = Boolean(source.alias_pinned);
const aliasBaseUrl = computed(() => {
  if (isEditing.value) {
    return publicUrl.value && savedAlias.value
      ? publicUrl.value.slice(0, publicUrl.value.lastIndexOf('/'))
      : '';
  }

  if (form.tenant_id != null && props.aliasBaseUrls?.[form.tenant_id]) {
    return props.aliasBaseUrls[form.tenant_id];
  }

  const firstTenantId = props.assignableTenants[0]?.id;

  return (
    (firstTenantId != null ? props.aliasBaseUrls?.[firstTenantId] : undefined) ??
    Object.values(props.aliasBaseUrls ?? {})[0] ??
    ''
  );
});

// Mirrors UpdateInstitutionRequest: a rename carries an untouched alias along with it.
const renamedWithUntouchedAlias = computed(
  () =>
    isEditing.value &&
    !aliasPinned &&
    form.alias === savedAlias.value &&
    form.name.lt.trim() !== '' &&
    form.name.lt !== savedName.value,
);

const aliasPreview = usePermalinkPreview(
  'institution',
  () => ((!isEditing.value && !form.alias) || renamedWithUntouchedAlias.value ? form.name.lt : ''),
  () => 'lt',
  () => ({
    tenant_id: form.tenant_id,
    institution_id: isEditing.value ? props.institution.id : null,
  }),
);

const aliasChanged = computed(
  () =>
    savedAlias.value !== '' && (form.alias !== savedAlias.value || renamedWithUntouchedAlias.value),
);

// A rename moves an untouched alias on the server, so the saved one comes back into the form.
watch([savedAlias, savedName], ([alias]) => {
  form.alias = alias;
  form.keep_old_url = true;
  form.defaults({ alias, keep_old_url: true });
});

const institutionTitle = computed(() => form.name.lt || form.name.en || '');
const barTitle = computed(() =>
  isEditing.value
    ? getTranslatedValue(props.institution.name) || $t('Institucija')
    : entityText('new', 'institution'),
);

// Error keys that are not the id of the field they belong to.
const fieldIds = {
  'name.lt': 'institution-name',
  'name.en': 'institution-name',
  'short_name.lt': 'institution-short-name',
  'short_name.en': 'institution-short-name',
  'description.lt': 'institution-description',
  'description.en': 'institution-description',
  tenant_id: 'institution-tenant',
  types: 'institution-types',
  study_program_ids: 'institution-study-programs',
  'address.lt': 'institution-address',
  'address.en': 'institution-address',
  'working_hours.lt': 'institution-hours',
  'working_hours.en': 'institution-hours',
  alias: 'institution-alias',
  email: 'institution-email',
  website: 'institution-website',
  phone: 'institution-phone',
  facebook_url: 'institution-facebook',
  instagram_url: 'institution-instagram',
};

const missingLocaleCounts = computed(() => ({
  lt: form.name.lt.trim() === '' ? 1 : 0,
  en: form.name.en.trim() === '' ? 1 : 0,
}));

/**
 * Mirrors InstitutionScopeResolver: the nearest type in the parent chain that declares a
 * governance_scope wins. Resolved client-side because `institutionTypes` already carries the
 * whole tree, and the answer has to update as the user ticks types on and off.
 */
const resolveGovernanceScope = (typeId: number): string | null => {
  const seen = new Set<number>();
  let current = props.institutionTypes?.find((type) => type.id === typeId);

  while (current && !seen.has(current.id)) {
    seen.add(current.id);
    const scope = current.extra_attributes?.governance_scope;

    if (scope) {
      return String(scope);
    }

    if (current.parent_id == null) {
      return null;
    }

    const parentId = current.parent_id;
    current = props.institutionTypes?.find((type) => type.id === parentId);
  }

  return null;
};

/** Contact details, logos and addresses belong to bodies VU SA runs itself. */
const showContactFields = computed(() =>
  form.types.some((typeId) => resolveGovernanceScope(typeId) === InstitutionScope.Vusa),
);

/** External wins when types disagree, exactly as InstitutionScopeResolver::forInstitution does. */
const resolvedScope = computed<string | null>(() => {
  const scopes = form.types
    .map((typeId) => resolveGovernanceScope(typeId))
    .filter((scope): scope is string => scope !== null);

  if (scopes.length === 0) {
    return null;
  }

  return scopes.find((scope) => scope !== InstitutionScope.Vusa) ?? InstitutionScope.Vusa;
});
</script>
