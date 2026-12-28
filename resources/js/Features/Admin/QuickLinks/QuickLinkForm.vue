<template>
  <FormPage
    :title="form.text || (isCreate ? entityText('new', 'quickLink') : $t('Greitoji nuoroda'))"
    :bar-title
    entity-type="quick_link"
    required-note
    sticky-aside
    :back-href="route('quickLinks.index')"
    :back-label="$t('Greitosios nuorodos')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :mode="isCreate ? 'create' : 'edit'"
    :activity-subject="quickLink?.id ? { type: 'quick_link', id: quickLink.id } : undefined"
    :created-at="isCreate ? undefined : quickLink?.created_at"
    :updated-at="isCreate ? undefined : quickLink?.updated_at"
    @submit="emit('submit:form', form)"
  >
    <template
      v-if="!isCreate && (quickLink.is_important || quickLink.is_active === false)"
      #title-status
    >
      <StatusBadge v-if="quickLink.is_active === false" :status="quickLinkStatuses.inactive" />
      <StatusBadge v-if="quickLink.is_important" :status="importantStatus" />
    </template>

    <div class="space-y-6">
      <QuickLinkPreview v-if="!isWide" :quick-link="form" :tenant-name />

      <LinkField
        id="link"
        v-model="form.link"
        :label="$t('Nuoroda')"
        required
        :error="form.errors.link"
        :topic-options
        @linked="fillTitle"
      />

      <FormFieldWrapper id="text" :label="$t('Mygtuko tekstas')" required :error="form.errors.text">
        <Input
          id="text"
          v-model="form.text"
          type="text"
          :placeholder="$t('navigation.placeholders.quick_link')"
        />
      </FormFieldWrapper>

      <FormFieldWrapper id="icon" :label="$t('Ikona')" :error="form.errors.icon">
        <IconPicker
          id="icon"
          :icon="form.icon || null"
          @update:icon="(value) => (form.icon = value)"
        />
      </FormFieldWrapper>
    </div>

    <template #aside>
      <QuickLinkPreview v-if="isWide" :quick-link="form" :tenant-name />

      <FormPanel :title="$t('Rodymas')" :icon="LayoutGrid" flush>
        <div class="space-y-5 border-b border-border p-4">
          <TenantSelectField
            v-model="form.tenant_id"
            :tenants="tenantList"
            :error="form.errors.tenant_id"
          />

          <FormFieldWrapper id="lang" :label="$t('Kalba')" required :error="form.errors.lang">
            <FormSegmentedControl v-model="form.lang" :options="langOptions" :label="$t('Kalba')">
              <template #option="{ option }">
                <LocaleFlag :locale="option.value" />
              </template>
            </FormSegmentedControl>
          </FormFieldWrapper>
        </div>

        <FormCheckboxRow
          v-model="form.is_active"
          :label="$t('navigation.quick_link.active')"
          :hint="$t('navigation.quick_link.active_hint')"
          data-testid="toggle-active"
        />

        <FormCheckboxRow
          v-model="form.is_important"
          :label="$t('Svarbi nuoroda')"
          :hint="$t('Paryškinama pradiniame puslapyje.')"
          data-testid="toggle-important"
        />
      </FormPanel>
    </template>

    <template v-if="enableDelete && !isCreate" #danger-zone>
      <FormDangerZone entity="quickLink" :name="form.text" @confirm="emit('delete')" />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm, type InertiaForm } from '@inertiajs/vue3';
import { LayoutGrid, Star } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import IconPicker from '@/Components/AdminForms/IconPicker.vue';
import LinkField, { type LinkTopicOption } from '@/Components/AdminForms/LinkField.vue';
import TenantSelectField from '@/Components/AdminForms/TenantSelectField.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import {
  FormCheckboxRow,
  FormDangerZone,
  FormPanel,
  FormSegmentedControl,
  StatusBadge,
  type FormSegmentOption,
} from '@/Components/Patterns';
import LocaleFlag from '@/Components/Shared/LocaleFlag.vue';
import { Input } from '@/Components/ui/input';
import { useAtLeast } from '@/Composables/useAtLeast';
import { useTitleFromLink } from '@/Composables/useTitleFromLink';
import { quickLinkStatuses, type StatusPresentation } from '@/Constants/statusIcons';
import { entityText } from '@/Utils/entityText';

import QuickLinkPreview from './QuickLinkPreview.vue';

const props = withDefaults(
  defineProps<{
    quickLink: Partial<
      Pick<
        App.Entities.QuickLink,
        | 'id'
        | 'text'
        | 'link'
        | 'lang'
        | 'icon'
        | 'is_active'
        | 'is_important'
        | 'created_at'
        | 'updated_at'
      >
    > & { tenant_id?: number | null };
    tenantOptions: Record<string, unknown>[];
    topicOptions?: LinkTopicOption[];
    rememberKey?: string;
    enableDelete?: boolean;
  }>(),
  {
    topicOptions: () => [],
    rememberKey: undefined,
  },
);

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const isCreate = computed(() => !props.quickLink?.id || props.rememberKey === 'CreateQuickLink');

type QuickLinkFormData = Pick<
  App.Entities.QuickLink,
  'icon' | 'is_active' | 'is_important' | 'tenant_id'
> & { text: string; link: string; lang: string };

const createForm = useForm as unknown as (...args: unknown[]) => InertiaForm<QuickLinkFormData>;
const form = props.rememberKey
  ? createForm(props.rememberKey, props.quickLink)
  : createForm(props.quickLink);

const barTitle = computed(() =>
  isCreate.value
    ? entityText('new', 'quickLink')
    : props.quickLink.text?.trim() || $t('Greitoji nuoroda'),
);

const importantStatus: StatusPresentation = {
  label: $t('Svarbi'),
  role: 'attention',
  icon: Star,
};

const langOptions: FormSegmentOption<'lt' | 'en'>[] = [
  { value: 'lt', label: 'Lietuvių' },
  { value: 'en', label: 'English' },
];

const tenantList = computed(() => props.tenantOptions as unknown as App.Entities.Tenant[]);
const tenantName = computed(() =>
  $t(tenantList.value.find((tenant) => tenant.id === form.tenant_id)?.shortname ?? 'VU SA'),
);
const isWide = useAtLeast('lg');
const fillTitle = useTitleFromLink(
  () => form.text,
  (title) => {
    form.text = title;
  },
);

defineExpose({
  form,
});
</script>
