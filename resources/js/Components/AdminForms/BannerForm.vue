<template>
  <FormPage
    :title="form.title || (isCreate ? $t('Naujas baneris') : $t('Baneris'))"
    :bar-title
    entity-type="banner"
    :required-note="true"
    :available-locales="[]"
    :back-href="route('banners.index')"
    :back-label="$t('Baneriai')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="isCreate ? 'create' : 'edit'"
    :activity-subject="banner?.id ? { type: 'banner', id: banner.id } : undefined"
    :created-at="isCreate ? undefined : (banner?.created_at as string | undefined)"
    :updated-at="isCreate ? undefined : (banner?.updated_at as string | undefined)"
    @submit="emit('submit:form', form)"
  >
    <template v-if="!isCreate" #title-status>
      <StatusBadge :status="currentStatusPresentation" />
    </template>

    <div class="space-y-6">
      <FormFieldWrapper
        id="title"
        :label="$t('forms.fields.title')"
        required
        :error="form.errors.title"
      >
        <Input
          id="title"
          v-model="form.title"
          type="text"
          :placeholder="$t('forms.placeholders.banner_title')"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="link_url"
        :label="$t('forms.fields.banner_link_url')"
        :hint="$t('Nuoroda, kuri bus atidaroma paspaudus ant banerio.')"
        :error="form.errors.link_url"
      >
        <div class="flex gap-1.5">
          <Input
            id="link_url"
            v-model="form.link_url"
            type="text"
            placeholder="https://vu.lt"
          />
          <Button
            v-if="form.link_url"
            variant="outline"
            size="icon"
            as-child
            class="size-11 shrink-0"
          >
            <a :href="safeHref(form.link_url)" target="_blank" rel="noopener noreferrer" :aria-label="$t('Atidaryti nuorodą')">
              <ExternalLink class="size-4" />
            </a>
          </Button>
        </div>
      </FormFieldWrapper>

      <TenantSelectField
        v-if="assignableTenants.length > 1"
        id="tenant_id"
        v-model="form.tenant_id"
        :tenants="assignableTenants"
        :hint="isMainTenant ? $t('Rodomas visų padalinių svetainėse.') : undefined"
        :error="form.errors.tenant_id"
      />

      <FormFieldWrapper
        id="image_media"
        :label="$t('forms.fields.banner_logo')"
        :hint="$t('forms.fields.banner_logo_help')"
        :error="form.errors['image_media.id']"
      >
        <ImageUpload
          v-model:image="form.image_media"
          mode="media"
          cropper
          preview-aspect="logo"
        />
      </FormFieldWrapper>
    </div>

    <template #aside>
      <ContentPublishPanel
        :published="Boolean(form.is_active)"
        hide-publish-time
        :callout="statusCallout"
        test-id-prefix="banner"
        @update:published="form.is_active = $event ? 1 : 0"
      />
    </template>

    <template v-if="enableDelete && !isCreate" #danger-zone>
      <FormDangerZone
        :label="$t('Ištrinti banerį')"
        :title="$t('Ištrinti banerį?')"
        :description="$t('Ar tikrai nori perkelti šį banerį į šiukšliadėžę?')"
        @confirm="emit('delete')"
      />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import { ExternalLink } from '@lucide/vue';

import ContentPublishPanel from '@/Components/AdminForms/ContentPublishPanel.vue';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import TenantSelectField, { pickDefaultTenantId } from '@/Components/AdminForms/TenantSelectField.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormDangerZone, StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import { contentStatuses, type StatusPresentation } from '@/Constants/statusIcons';
import type { ImageData } from '@/Types/media';
import { safeHref } from '@/Utils/safeHref';

const props = withDefaults(defineProps<{
  banner: Partial<App.Entities.Banner> & Record<string, unknown>;
  /** Units the banner may belong to; with a single one there is nothing to choose. */
  assignableTenants?: Pick<App.Entities.Tenant, 'id' | 'shortname' | 'type'>[];
  rememberKey?: string;
  enableDelete?: boolean;
}>(), {
  assignableTenants: () => [],
  rememberKey: undefined,
});

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const isCreate = computed(() => !props.banner?.id || props.rememberKey === 'CreateBanner');

interface BannerFormData {
  title: string;
  link_url: string;
  is_active: number;
  tenant_id: number | null;
  image_media: ImageData | null;
}

const initial: BannerFormData = {
  title: props.banner.title ?? '',
  link_url: props.banner.link_url ?? '',
  is_active: Number(props.banner.is_active ?? 0),
  tenant_id: props.banner.tenant_id ?? pickDefaultTenantId(props.assignableTenants),
  image_media: (props.banner.image_media ?? null) as ImageData | null,
};

const form = props.rememberKey
  ? useForm<BannerFormData>(props.rememberKey, initial)
  : useForm<BannerFormData>(initial);

const isMainTenant = computed(() =>
  props.assignableTenants.find(tenant => tenant.id === form.tenant_id)?.type === 'pagrindinis');

const fieldIds = { title: 'title', link_url: 'link_url', tenant_id: 'tenant_id', is_active: 'is_active', image_media: 'image_media' };

const barTitle = computed(() =>
  isCreate.value ? $t('Naujas baneris') : (props.banner.title?.trim() || $t('Baneris')));

const currentStatusPresentation = computed<StatusPresentation>(() =>
  props.banner.is_active ? contentStatuses.published : contentStatuses.draft);

const statusCallout = computed(() =>
  form.is_active
    ? $t('Aktyvus baneris rodomas viešoje svetainėje.')
    : $t('Neaktyvus baneris paslėptas nuo lankytojų.'));

defineExpose({
  form,
});
</script>
