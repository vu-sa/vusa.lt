<template>
  <FormPage
    :title="userTitle"
    :bar-title="userTitle"
    :head-title="userHeadTitle"
    :entity-type="ModelEnum.USER"
    :required-note="true"
    :back-href="route('dashboard')"
    :back-label="$t('Pradžia')"
    :save-label="$t('Išsaugoti nustatymus')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    mode="edit"
    :available-locales="[]"
    :created-at="user?.created_at"
    :updated-at="user?.updated_at"
    @submit="handleSubmit"
  >
    <!-- Asmens duomenys ir kontaktai -->
    <div class="space-y-6">
      <FormFieldWrapper id="user-name" :label="$t('forms.fields.name_and_surname')" required>
        <Input id="user-name" :model-value="user.name" disabled />
        <p class="flex items-start gap-1.5 text-xs text-muted-foreground">
          <Lock class="mt-0.5 size-3 shrink-0" aria-hidden="true" />
          {{ $t('Jei vardas ar pavardė neteisingi, kreipkis į administratorių.') }}
        </p>
      </FormFieldWrapper>

      <FormFieldWrapper id="user-email" :label="$t('El. paštas')" required>
        <Input id="user-email" :model-value="user.email" disabled />
        <p class="flex items-start gap-1.5 text-xs text-muted-foreground">
          <Lock class="mt-0.5 size-3 shrink-0" aria-hidden="true" />
          {{ $t('users.identity_locked_hint') }}
        </p>
      </FormFieldWrapper>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <FormFieldWrapper
          id="user-phone"
          :label="$t('forms.fields.phone')"
          :error="form.errors.phone"
        >
          <Input id="user-phone" v-model="form.phone" placeholder="+370 612 34 567" />
        </FormFieldWrapper>

        <FormFieldWrapper
          id="user-facebook"
          :label="$t('forms.fields.facebook_url')"
          :error="form.errors.facebook_url"
        >
          <Input
            id="user-facebook"
            v-model="form.facebook_url"
            placeholder="https://www.facebook.com/..."
          />
        </FormFieldWrapper>
      </div>

      <FormFieldWrapper
        id="user-picture"
        :label="$t('forms.fields.picture')"
        :error="form.errors['profile_photo_media.id']"
      >
        <PersonPhotoField v-model:image="form.profile_photo_media" :user-id="user.id" />
      </FormFieldWrapper>
    </div>

    <PersonPhotoLibrary
      :user-id="user.id"
      :profile-photo="savedPhoto"
      :terms="photoTerms"
      @deleted="forgetPhoto"
    />

    <!-- Slaptažodžio keitimas -->
    <div v-if="user.has_password" ref="passwordSection" data-slot="profile-password">
      <FillActionButton
        v-if="!passwordOpen"
        :label="$t('Keisti slaptažodį')"
        :icon="Lock"
        data-slot="password-reveal-button"
        @click="openPasswordSection"
      />

      <FormSection v-else :title="$t('Slaptažodžio keitimas')">
        <FormFieldWrapper
          id="current-password"
          :label="$t('Dabartinis slaptažodis')"
          required
          :error="passwordForm.errors.current_password"
        >
          <Input
            id="current-password"
            v-model="passwordForm.current_password"
            type="password"
            autocomplete="current-password"
            @keydown.enter.prevent="handlePasswordUpdate"
          />
        </FormFieldWrapper>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <FormFieldWrapper
            id="new-password"
            :label="$t('Naujas slaptažodis')"
            required
            :error="passwordForm.errors.password"
          >
            <Input
              id="new-password"
              v-model="passwordForm.password"
              type="password"
              autocomplete="new-password"
              @keydown.enter.prevent="handlePasswordUpdate"
            />
          </FormFieldWrapper>

          <FormFieldWrapper
            id="password-confirmation"
            :label="$t('Pakartok naują slaptažodį')"
            required
            :error="passwordForm.errors.password_confirmation"
          >
            <Input
              id="password-confirmation"
              v-model="passwordForm.password_confirmation"
              type="password"
              autocomplete="new-password"
              @keydown.enter.prevent="handlePasswordUpdate"
            />
          </FormFieldWrapper>
        </div>

        <div class="flex flex-wrap items-center gap-2 pt-2">
          <Button
            type="button"
            :disabled="passwordForm.processing"
            variant="outline"
            voice="sentence"
            data-slot="password-submit-button"
            @click="handlePasswordUpdate"
          >
            <Loader2 v-if="passwordForm.processing" class="mr-1.5 size-4 animate-spin" />
            <Lock v-else class="mr-1.5 size-4" />
            {{ $t('Keisti slaptažodį') }}
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="sm"
            voice="sentence"
            @click="closePasswordSection"
          >
            {{ $t('common.cancel') }}
          </Button>
        </div>
      </FormSection>
    </div>

    <template #aside>
      <!-- Įvardžiai ir kreipinys -->
      <FormPanel :title="$t('Kreipinys ir įvardžiai')" :icon="UserCheck">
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

        <div class="flex items-start gap-2.5 pt-1">
          <Checkbox
            id="user-show-pronouns"
            class="mt-0.5"
            :model-value="Boolean(form.show_pronouns)"
            :disabled="!hasPronouns"
            @update:model-value="form.show_pronouns = $event === true"
          />
          <div class="space-y-0.5">
            <Label for="user-show-pronouns" class="cursor-pointer text-sm font-normal">
              {{ $t('forms.fields.show_pronouns') }}
            </Label>
            <p class="text-xs text-muted-foreground">
              {{ $t('Įvardžiai rodomi prie asmens vardo ir pavardės.') }}
            </p>
          </div>
        </div>
      </FormPanel>

      <!-- Prieinamumas -->
      <Dialog v-model:open="accessibilityOpen">
        <FormPanel :title="$t('accessibility.menu_title')" :icon="Eye">
          <p class="text-xs leading-relaxed text-muted-foreground">
            {{ $t('accessibility.settings_description') }}
          </p>

          <div class="pt-1">
            <DialogTrigger as-child>
              <Button
                type="button"
                variant="outline"
                size="sm"
                voice="sentence"
                data-slot="profile-accessibility-trigger"
              >
                <Eye class="mr-1.5 size-3.5" />
                {{ $t('accessibility.manage_settings') }}
              </Button>
            </DialogTrigger>
          </div>
        </FormPanel>

        <DialogContent
          close-at="corner"
          class="w-80 gap-0 p-0"
          data-slot="admin-accessibility-dialog"
        >
          <DialogTitle class="sr-only">
            {{ $t('accessibility.menu_title') }}
          </DialogTitle>
          <AccessibilitySettings />
        </DialogContent>
      </Dialog>

      <!-- Vadovų nustatymai -->
      <FormPanel :title="$t('Vadovų nustatymai')" :icon="RefreshCw">
        <p class="text-xs leading-relaxed text-muted-foreground">
          {{
            $t(
              'Gali iš naujo peržiūrėti interaktyvius vadovus, kurie padeda susipažinti su sistema.',
            )
          }}
        </p>

        <div class="flex items-center gap-3 pt-1">
          <Button
            type="button"
            :disabled="tutorialResetLoading"
            variant="outline"
            size="sm"
            voice="sentence"
            @click="handleResetTutorials"
          >
            <RefreshCw class="mr-1.5 size-3.5" :class="{ 'animate-spin': tutorialResetLoading }" />
            {{ $t('Atstatyti vadovus') }}
          </Button>
          <span v-if="tutorialResetSuccess" class="text-xs font-medium text-status-success">
            {{ $t('Vadovai atstatyti!') }}
          </span>
        </div>
      </FormPanel>

      <!-- Susiję puslapiai -->
      <FormPanel :title="$t('Susiję puslapiai')" :icon="Settings" flush>
        <CollectionRowList :items="relatedPages" frame="flush" :item-key="(item) => item.href">
          <template #default="{ item }">
            <Link
              :href="item.href"
              :class="cn(ROW_LINK_CLASS, 'group items-center justify-between text-sm')"
              :data-slot="item.slot"
            >
              <span
                class="flex items-center gap-2.5 font-medium text-foreground group-hover:text-brand"
              >
                <component
                  :is="item.icon"
                  class="size-4 shrink-0 text-muted-foreground transition-colors group-hover:text-brand"
                  aria-hidden="true"
                />
                <span>{{ item.label }}</span>
              </span>
              <ChevronRight
                class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-data-loading:invisible"
                aria-hidden="true"
              />
            </Link>
          </template>
        </CollectionRowList>
      </FormPanel>
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
  Bell,
  ChevronRight,
  Eye,
  Loader2,
  Lock,
  Palette,
  RefreshCw,
  Settings,
  ShieldCheck,
  UserCheck,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import MultiLocaleInput from '@/Components/AdminForms/MultiLocaleInput.vue';
import PersonPhotoField from '@/Components/AdminForms/PersonPhotoField.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FillActionButton, FormPanel, FormSection } from '@/Components/Patterns';
import AccessibilitySettings from '@/Components/Shared/AccessibilitySettings.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Dialog, DialogContent, DialogTitle, DialogTrigger } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { useApiMutation } from '@/Composables/useApi';
import { refreshPersonPhotos } from '@/Composables/usePersonPhotos';
import { resetInitialization } from '@/Composables/useTutorialProgress';
import PersonPhotoLibrary from '@/Features/Admin/Photos/PersonPhotoLibrary.vue';
import { ModelEnum } from '@/Types/enums';
import { imageFromCachedUrl, type ImageData, type PhotoTerm } from '@/Types/media';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{
  user: App.Entities.User & { profile_photo_media?: ImageData | null };
  /** The person's own current and upcoming duties. */
  photoTerms: PhotoTerm[];
}>();

const savedPhoto = computed(
  () =>
    props.user.profile_photo_media ??
    imageFromCachedUrl(props.user.profile_photo_path, props.user.profile_photo_focal_point),
);

const userTitle = computed(() => props.user.name || $t('Profilis'));
const userHeadTitle = computed(() =>
  props.user.name ? `${props.user.name} · ${$t('Profilis')}` : $t('Profilis'),
);

const tutorialResetLoading = ref(false);
const tutorialResetSuccess = ref(false);
const accessibilityOpen = ref(false);
const passwordSection = useTemplateRef<HTMLElement>('passwordSection');

const relatedPages = computed(() => [
  {
    href: route('profile.appearance'),
    label: $t('appearance.title'),
    icon: Palette,
    slot: 'profile-appearance-link',
  },
  {
    href: route('profile.notifications'),
    label: $t('shell.account.notifications'),
    icon: Bell,
    slot: 'profile-notifications-link',
  },
  {
    href: route('profile.roles'),
    label: $t('shell.account.roles'),
    icon: ShieldCheck,
    slot: 'profile-roles-link',
  },
]);

const form = useForm({
  phone: (props.user.phone ?? null) as string | null,
  facebook_url: (props.user.facebook_url ?? null) as string | null,
  profile_photo_media: savedPhoto.value as ImageData | null,
  pronouns: (Array.isArray(props.user.pronouns) || !props.user.pronouns
    ? { lt: '', en: '' }
    : { lt: '', en: '', ...(props.user.pronouns as Record<string, string>) }) as Record<
    'lt' | 'en',
    string
  >,
  show_pronouns: Boolean(props.user.show_pronouns),
});

/** A deleted photo still picked in the unsaved form would be refused on save. */
const forgetPhoto = (id: number) => {
  if (form.profile_photo_media?.id === id) {
    form.defaults('profile_photo_media', null);
    form.profile_photo_media = null;
  }
};

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});

const hasPasswordErrors = computed(() => Object.keys(passwordForm.errors).length > 0);
const passwordOpen = ref(hasPasswordErrors.value);

watch(hasPasswordErrors, (hasErrors) => {
  if (hasErrors) {
    passwordOpen.value = true;
  }
});

const openPasswordSection = async () => {
  passwordOpen.value = true;
  await nextTick();
  passwordSection.value?.querySelector<HTMLInputElement>('#current-password')?.focus();
};

const closePasswordSection = () => {
  passwordForm.reset();
  passwordForm.clearErrors();
  passwordOpen.value = false;
};

const fieldIds = {
  phone: 'user-phone',
  facebook_url: 'user-facebook',
  profile_photo_media: 'user-picture',
  pronouns: 'user-pronouns',
  show_pronouns: 'user-show-pronouns',
};

const hasPronouns = computed(() => Boolean(form.pronouns?.lt || form.pronouns?.en));

watch(hasPronouns, (has) => {
  if (!has) {
    form.show_pronouns = false;
  }
});

const handleSubmit = () => {
  form.patch(route('profile.update'), {
    preserveScroll: true,
    onSuccess: refreshPersonPhotos,
  });
};

const handlePasswordUpdate = () => {
  passwordForm.patch(route('profile.updatePassword'), {
    preserveScroll: true,
    onSuccess: () => {
      passwordForm.reset();
      passwordOpen.value = false;
    },
  });
};

const handleResetTutorials = async () => {
  tutorialResetLoading.value = true;
  tutorialResetSuccess.value = false;

  try {
    const { execute, isSuccess } = useApiMutation(
      route('api.v1.admin.tutorials.resetAll'),
      'POST',
      {},
      { showSuccessToast: false, showErrorToast: true },
    );

    await execute();

    if (isSuccess.value) {
      tutorialResetSuccess.value = true;

      // Reset the shared tutorial progress state
      resetInitialization();

      // Also clear localStorage (legacy)
      if (typeof window !== 'undefined') {
        localStorage.removeItem('vusa-tutorial-progress');
      }

      // Hide success message after 3 seconds
      setTimeout(() => {
        tutorialResetSuccess.value = false;
      }, 3000);
    }
  } finally {
    tutorialResetLoading.value = false;
  }
};
</script>
