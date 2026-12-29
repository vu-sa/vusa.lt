<template>
  <FormPage
    :title="userTitle || $t('Naujas narys (-ė)')"
    :bar-title="isCreating ? $t('Naujas narys (-ė)') : user.name"
    :head-title="isCreating ? $t('Naujas narys (-ė)') : user.name"
    :lead="
      isCreating
        ? $t(
            'Sukurk profilį ir iškart priskirk bent vieną pareigybę — kitas galėsi pridėti asmens puslapyje.',
          )
        : undefined
    "
    :docs-href="isCreating ? docsHref : undefined"
    :entity-type="ModelEnum.USER"
    :required-note="true"
    :back-href="isCreating ? route('users.index') : route('users.show', user.id)"
    :back-label="isCreating ? $t('Nariai') : $t('Į profilį')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="isCreating ? 'create' : 'edit'"
    :available-locales="[]"
    :activity-subject="user.id ? { type: 'user', id: user.id } : undefined"
    :created-at="user?.created_at"
    :updated-at="user?.updated_at"
    @submit="emit('submit:form', form)"
  >
    <DuplicateUserWarning
      v-if="!isCreating && existingDuplicates.length"
      :matches="existingDuplicates"
      show-merge-action
      data-testid="existing-duplicates"
      @merge="emit('merge', $event)"
    />

    <div class="space-y-4">
      <FormFieldWrapper
        id="user-name"
        :label="$t('forms.fields.name_and_surname')"
        :hint="$t('users.form.name_hint')"
        required
        :error="form.errors.name"
      >
        <Input
          id="user-name"
          v-model="form.name"
          :disabled="(user.name !== '' && !isSuperAdmin) || !canUpdateIdentity"
          type="text"
          :placeholder="$t('pvz. Vardenis Pavardenis')"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        v-if="isCreating"
        id="user-duties"
        :label="$t('Pareigybės')"
        required
        :hint="
          $t(
            'Profilis be pareigybės niekam nematomas. Pareigybių sąrašą ir datas vėliau tvarkysi asmens puslapyje.',
          )
        "
        :error="form.errors.current_duties"
      >
        <CollectionSelectDialog
          v-model:open="dutyDialogOpen"
          collection="duties"
          multiple
          allow-empty
          :base-filter-by="dutyBaseFilterBy"
          :initial-hits="selectedDutyInitialHits"
          :title="$t('Pareigybės')"
          :confirm-label="$t('common.select')"
          :search-placeholder="$t('Ieškoti pareigų pagal pavadinimą…')"
          @confirm="onDutiesConfirm"
        >
          <template #trigger>
            <Button id="user-duties" type="button" variant="field" class="w-full">
              <span
                class="truncate"
                :class="{ 'text-muted-foreground': selectedDutyLabels.length === 0 }"
              >
                {{
                  selectedDutyLabels.length > 0
                    ? selectedDutyLabels.join(', ')
                    : $t('Pasirink pareigybes…')
                }}
              </span>
              <span class="flex shrink-0 items-center gap-2">
                <span
                  v-if="selectedDutyLabels.length > 0"
                  class="rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-xs font-semibold text-muted-foreground"
                >
                  {{ selectedDutyLabels.length }}
                </span>
                <ChevronsUpDown class="size-4 opacity-50" aria-hidden="true" />
              </span>
            </Button>
          </template>
        </CollectionSelectDialog>
      </FormFieldWrapper>
    </div>

    <FormPanel
      :title="$t('Kontaktai')"
      :description="$t('users.form.contacts_hint')"
      :icon="Contact"
      collapsible
      :open="true"
      :invalid="Boolean(form.errors.email || form.errors.phone || form.errors.facebook_url)"
    >
      <FormFieldWrapper
        id="user-email"
        :label="$t('El. paštas')"
        :required="isCreating"
        :error="form.errors.email"
        v-bind="fieldState('email')"
      >
        <InputWithIcon
          id="user-email"
          v-model="form.email"
          :icon="Mail"
          :disabled="!canUpdateIdentity"
          placeholder="vardas.pavarde@stud.vu.lt"
          @change="check('email')"
        />
        <p v-if="!canUpdateIdentity" class="flex items-start gap-1.5 text-xs text-muted-foreground">
          <Lock class="mt-0.5 size-3 shrink-0" aria-hidden="true" />
          {{ $t('users.identity_locked_hint') }}
        </p>
        <p
          v-else-if="isUserEmailMaybeDutyEmail"
          class="text-xs text-status-attention"
          data-testid="duty-email-hint"
        >
          {{
            $t(
              'Šis el. paštas baigiasi @vusa.lt, kuris dažniausiai naudojamas pareigybėms. Geriau naudoti studentinį ar kitą VU paštą.',
            )
          }}
        </p>
        <DuplicateUserWarning v-if="isCreating" :matches="duplicateMatches" class="mt-2" />
        <div
          v-if="currentDutiesWithVusaEmail.length > 0"
          class="space-y-1 pt-1 text-xs text-muted-foreground"
        >
          <p class="font-medium text-foreground">
            {{ $t('Šie pareigybiniai el. paštai taip pat leidžia prisijungti prie sistemos:') }}
          </p>
          <ul class="space-y-0.5">
            <li
              v-for="duty in currentDutiesWithVusaEmail"
              :key="duty.id"
              class="flex items-center gap-1.5"
            >
              <span class="truncate font-medium text-foreground">
                <InflectedDutyName
                  :name="duty.name"
                  :holder="{ name: form.name, pronouns: form.pronouns }"
                  :use-original-duty-name="duty.pivot?.use_original_duty_name"
                />
              </span>
              <span aria-hidden="true">→</span>
              <code class="text-[12px]">{{ duty.email }}</code>
            </li>
          </ul>
        </div>
      </FormFieldWrapper>

      <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-4">
        <FormFieldWrapper
          id="user-phone"
          :label="$t('forms.fields.phone')"
          :error="form.errors.phone"
        >
          <InputWithIcon
            id="user-phone"
            v-model="form.phone"
            :icon="Phone"
            type="tel"
            placeholder="+370 612 34 567"
          />
        </FormFieldWrapper>

        <FormFieldWrapper
          id="user-facebook"
          :label="$t('forms.fields.facebook_url')"
          :error="form.errors.facebook_url"
        >
          <InputWithIcon
            id="user-facebook"
            v-model="form.facebook_url"
            :icon="ISimpleIconsFacebook"
            icon-class="text-[#1877F2]"
            type="url"
            placeholder="https://www.facebook.com/..."
          />
        </FormFieldWrapper>
      </div>

      <FormFieldWrapper id="user-picture" :label="$t('forms.fields.picture')">
        <PersonPhotoField v-model:image="form.profile_photo_media" :user-id="user.id" />
      </FormFieldWrapper>
    </FormPanel>

    <template #aside>
      <FormPanel
        :title="$t('Kreipinys ir įvardžiai')"
        :icon="UserCheck"
        collapsible
        :open="true"
        :invalid="
          Boolean(form.errors.pronouns || form.errors['pronouns.lt'] || form.errors['pronouns.en'])
        "
      >
        <FormFieldWrapper
          id="user-pronouns"
          :label="$t('forms.fields.pronouns')"
          :hint="$t('Nurodžius įvardį, pareigybės pavadinimo galūnė keičiasi automatiškai.')"
          :error="form.errors.pronouns || form.errors['pronouns.lt'] || form.errors['pronouns.en']"
        >
          <MultiLocaleInput
            id="user-pronouns"
            v-model:input="form.pronouns"
            :placeholder="{ lt: 'Jie/jų', en: 'They/them' }"
          />
        </FormFieldWrapper>

        <FormCheckboxRow
          v-model="form.show_pronouns"
          class="-mx-4 -mb-4 border-t"
          :disabled="!hasPronouns"
          :label="$t('forms.fields.show_pronouns')"
          :hint="`${$t('Matoma vusa.lt')} · ${$t('Įvardžiai rodomi prie asmens vardo ir pavardės.')}`"
        />
      </FormPanel>
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { ChevronsUpDown, Contact, Lock, Mail, Phone, UserCheck } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';
import ISimpleIconsFacebook from '~icons/simple-icons/facebook';

import MultiLocaleInput from '@/Components/AdminForms/MultiLocaleInput.vue';
import PersonPhotoField from '@/Components/AdminForms/PersonPhotoField.vue';
import { useDuplicateUserCheck } from '@/Components/AdminForms/useDuplicateUserCheck';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormCheckboxRow, FormPanel } from '@/Components/Patterns';
import CollectionSelectDialog from '@/Components/Pickers/CollectionSelectDialog.vue';
import { normalizeHit, type NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';
import { Input, InputWithIcon } from '@/Components/ui/input';
import { useDocsHref } from '@/Composables/useDocsHref';
import { useLiveValidation } from '@/Composables/useLiveValidation';
import { ModelEnum } from '@/Types/enums';
import { imageFromCachedUrl, type ImageData } from '@/Types/media';

import DuplicateUserWarning, { type DuplicateUserMatch } from './DuplicateUserWarning.vue';
import FormFieldWrapper from './FormFieldWrapper.vue';

const docsHref = useDocsHref('/darbu-eigos/nario-pridejimas');

const props = withDefaults(
  defineProps<{
    user: App.Entities.User;
    /** Create only: the duties a new person can start with. */
    tenantsWithDuties?: App.Entities.Tenant[];
    permissableTenants?: App.Entities.Tenant[];
    /** Create mode when set: keeps the draft across a failed submit. */
    rememberKey?: 'CreateUser';
    /** Name changes remain independently restricted to super administrators. */
    canUpdateIdentity?: boolean;
    /** Edit only: other records of the same person, loaded deferred. */
    existingDuplicates?: DuplicateUserMatch[];
  }>(),
  {
    existingDuplicates: () => [],
    tenantsWithDuties: () => [],
    permissableTenants: () => [],
    canUpdateIdentity: true,
  },
);

const emit = defineEmits<{
  'submit:form': [form: unknown];
  merge: [match: DuplicateUserMatch];
}>();

const isCreating = computed(() => !props.user.id);
const isSuperAdmin = computed(() => usePage().props.auth?.user?.isSuperAdmin ?? false);

const userTitle = computed(() => form.name || props.user.name);

// Existing duties are managed on the record.
const initial = () => ({
  name: props.user.name ?? '',
  email: props.user.email ?? '',
  phone: (props.user.phone ?? null) as string | null,
  facebook_url: (props.user.facebook_url ?? null) as string | null,
  profile_photo_media: ((props.user as unknown as Record<string, unknown>).profile_photo_media ??
    imageFromCachedUrl(
      props.user.profile_photo_path,
      props.user.profile_photo_focal_point,
    )) as ImageData | null,
  pronouns: (Array.isArray(props.user.pronouns) || !props.user.pronouns
    ? { lt: '', en: '' }
    : { lt: '', en: '', ...(props.user.pronouns as Record<string, string>) }) as Record<
    'lt' | 'en',
    string
  >,
  show_pronouns: Boolean(props.user.show_pronouns),
  ...(isCreating.value ? { current_duties: [] as string[] } : {}),
});

const form = (
  props.rememberKey ? useForm(props.rememberKey, initial()) : useForm(initial())
).withPrecognition(() =>
  isCreating.value
    ? { method: 'post', url: route('users.store') }
    : { method: 'patch', url: route('users.update', props.user.id) },
);
const { check, fieldState } = useLiveValidation(form);

// Error keys that are not the id of the field they belong to.
const fieldIds = {
  name: 'user-name',
  email: 'user-email',
  phone: 'user-phone',
  facebook_url: 'user-facebook',
  current_duties: 'user-duties',
};

const hasPronouns = computed(() => Boolean(form.pronouns?.lt || form.pronouns?.en));

// --- Create only: the first duties ------------------------------------------------------------

const dutyDialogOpen = ref(false);
const pickedDutyHits = ref<NormalizedSearchHit[]>([]);

/** Server validation (`SyncUserDuties`) checks the duty's owning tenant against permitted tenants. */
const dutyBaseFilterBy = computed(() => {
  const tenantIds = props.permissableTenants.map((tenant) => tenant.id);
  const scope = tenantIds.length > 0 ? tenantIds.join(',') : '-1';

  return `is_active:!=false && institution_is_active:!=false && home_tenant_id:=[${scope}]`;
});

const knownDutiesById = computed(() => {
  const map = new Map<string, NormalizedSearchHit>();

  for (const tenant of props.tenantsWithDuties) {
    for (const institution of tenant.institutions ?? []) {
      for (const duty of institution.duties ?? []) {
        map.set(
          String(duty.id),
          normalizeHit('duties', {
            id: String(duty.id),
            name_lt: duty.name,
            institution_name_lt: institution.name,
            tenant_shortname: tenant.shortname,
          }),
        );
      }
    }
  }

  for (const hit of pickedDutyHits.value) {
    map.set(hit.recordId, hit);
  }

  return map;
});

const selectedDutyInitialHits = computed<NormalizedSearchHit[]>(() => {
  const ids = (form as unknown as { current_duties?: string[] }).current_duties ?? [];

  return ids
    .map((id) => knownDutiesById.value.get(String(id)))
    .filter((hit): hit is NormalizedSearchHit => Boolean(hit));
});

const selectedDutyLabels = computed(() => selectedDutyInitialHits.value.map((hit) => hit.title));

const onDutiesConfirm = (hits: NormalizedSearchHit[]) => {
  pickedDutyHits.value = hits;
  (form as unknown as { current_duties: string[] }).current_duties = hits.map(
    (hit) => hit.recordId,
  );
};

// Only the create form can produce a duplicate; on edit the record already exists.
const { matches: duplicateMatches } = useDuplicateUserCheck(
  () => (isCreating.value ? String(form.name ?? '') : ''),
  () => (isCreating.value ? String(form.email ?? '') : ''),
);

// A @vusa.lt address usually belongs to a duty, not a person.
const isUserEmailMaybeDutyEmail = computed(() =>
  (props.user.email ?? '').toLowerCase().endsWith('@vusa.lt'),
);

const currentDutiesWithVusaEmail = computed(
  () =>
    props.user.current_duties?.filter((duty) => duty.email?.toLowerCase().endsWith('@vusa.lt')) ??
    [],
);
</script>
