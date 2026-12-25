<template>
  <FormPage
    :title="userTitle || $t('Naujas narys (-ė)')"
    :bar-title="isCreating ? $t('Naujas narys (-ė)') : user.name"
    :head-title="isCreating ? $t('Naujas narys (-ė)') : user.name"
    :lead="isCreating ? $t('Sukurk profilį ir iškart priskirk bent vieną pareigybę — kitas galėsi pridėti asmens puslapyje.') : undefined"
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
        :hint="$t('Profilis be pareigybės niekam nematomas. Pareigybių sąrašą ir datas vėliau tvarkysi asmens puslapyje.')"
        :error="form.errors.current_duties"
      >
        <MultiSelect
          id="user-duties"
          v-model="selectedDuties"
          :options="dutyOptions"
          label-field="label"
          value-field="value"
          :placeholder="$t('Pasirink pareigybes…')"
        />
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
      >
        <InputWithIcon
          id="user-email"
          v-model="form.email"
          :icon="Mail"
          :disabled="!canUpdateIdentity"
          placeholder="vardas.pavarde@stud.vu.lt"
        />
        <p v-if="!canUpdateIdentity" class="flex items-start gap-1.5 text-xs text-muted-foreground">
          <Lock class="mt-0.5 size-3 shrink-0" aria-hidden="true" />
          {{ $t('users.identity_locked_hint') }}
        </p>
        <p v-else-if="isUserEmailMaybeDutyEmail" class="text-xs text-status-attention" data-testid="duty-email-hint">
          {{ $t('Šis el. paštas baigiasi @vusa.lt, kuris dažniausiai naudojamas pareigybėms. Geriau naudoti studentinį ar kitą VU paštą.') }}
        </p>
        <DuplicateUserWarning v-if="isCreating" :matches="duplicateMatches" class="mt-2" />
        <div v-if="currentDutiesWithVusaEmail.length > 0" class="space-y-1 pt-1 text-xs text-muted-foreground">
          <p class="font-medium text-foreground">
            {{ $t('Šie pareigybiniai el. paštai taip pat leidžia prisijungti prie sistemos:') }}
          </p>
          <ul class="space-y-0.5">
            <li v-for="duty in currentDutiesWithVusaEmail" :key="duty.id" class="flex items-center gap-1.5">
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
          <InputWithIcon id="user-phone" v-model="form.phone" :icon="Phone" type="tel" placeholder="+370 612 34 567" />
        </FormFieldWrapper>

        <FormFieldWrapper
          id="user-facebook"
          :label="$t('forms.fields.facebook_url')"
          :error="form.errors.facebook_url"
        >
          <InputWithIcon id="user-facebook" v-model="form.facebook_url" :icon="ISimpleIconsFacebook" icon-class="text-[#1877F2]" type="url" placeholder="https://www.facebook.com/..." />
        </FormFieldWrapper>
      </div>

      <FormFieldWrapper
        id="user-picture"
        :label="$t('forms.fields.picture')"
      >
        <ImageUpload
          v-model:image="form.profile_photo_media"
          mode="media"
          cropper
          focal-point
          preview-aspect="4/3"
        />
      </FormFieldWrapper>
    </FormPanel>

    <template #aside>
      <FormPanel
        :title="$t('Kreipinys ir įvardžiai')"
        :icon="UserCheck"
        collapsible
        :open="true"
        :invalid="Boolean(form.errors.pronouns || form.errors['pronouns.lt'] || form.errors['pronouns.en'])"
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
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { Contact, Lock, Mail, Phone, UserCheck } from '@lucide/vue';

import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import MultiLocaleInput from '@/Components/AdminForms/MultiLocaleInput.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormCheckboxRow, FormPanel } from '@/Components/Patterns';
import { Input, InputWithIcon } from '@/Components/ui/input';
import { MultiSelect } from '@/Components/ui/multi-select';
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import type { ImageData } from '@/Types/media';
import { useDuplicateUserCheck } from '@/Components/AdminForms/useDuplicateUserCheck';
import { ModelEnum } from '@/Types/enums';

import FormFieldWrapper from './FormFieldWrapper.vue';
import DuplicateUserWarning, { type DuplicateUserMatch } from './DuplicateUserWarning.vue';

import ISimpleIconsFacebook from '~icons/simple-icons/facebook';

const props = withDefaults(defineProps<{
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
}>(), {
  existingDuplicates: () => [],
  tenantsWithDuties: () => [],
  permissableTenants: () => [],
  canUpdateIdentity: true,
});

const emit = defineEmits<{
  'submit:form': [form: unknown];
  'merge': [match: DuplicateUserMatch];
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
  profile_photo_media: ((props.user as unknown as Record<string, unknown>).profile_photo_media ?? null) as ImageData | null,
  pronouns: (Array.isArray(props.user.pronouns) || !props.user.pronouns
    ? { lt: '', en: '' }
    : { lt: '', en: '', ...(props.user.pronouns as Record<string, string>) }) as Record<'lt' | 'en', string>,
  show_pronouns: Boolean(props.user.show_pronouns),
  ...(isCreating.value ? { current_duties: [] as string[] } : {}),
});

const form = props.rememberKey ? useForm(props.rememberKey, initial()) : useForm(initial());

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

/** Only the tenants the actor may create people in, flattened so a duty is named with its institution. */
const dutyOptions = computed(() => props.tenantsWithDuties
  .filter(tenant => props.permissableTenants.some(permissable => permissable.id === tenant.id))
  .flatMap(tenant => (tenant.institutions ?? []).flatMap(institution =>
    (institution.duties ?? []).map(duty => ({
      label: `${duty.name} · ${institution.name} (${tenant.shortname})`,
      value: String(duty.id),
    })))));

const selectedDuties = computed({
  get: () => dutyOptions.value.filter(option => (form as unknown as { current_duties: string[] }).current_duties?.includes(option.value)),
  set: (items: { label: string; value: string }[]) => {
    (form as unknown as { current_duties: string[] }).current_duties = items.map(item => item.value);
  },
});

// Only the create form can produce a duplicate; on edit the record already exists.
const { matches: duplicateMatches } = useDuplicateUserCheck(
  () => (isCreating.value ? String(form.name ?? '') : ''),
  () => (isCreating.value ? String(form.email ?? '') : ''),
);

// A @vusa.lt address usually belongs to a duty, not a person.
const isUserEmailMaybeDutyEmail = computed(() => (props.user.email ?? '').toLowerCase().endsWith('@vusa.lt'));

const currentDutiesWithVusaEmail = computed(() =>
  props.user.current_duties?.filter(duty => duty.email?.toLowerCase().endsWith('@vusa.lt')) ?? []);
</script>
