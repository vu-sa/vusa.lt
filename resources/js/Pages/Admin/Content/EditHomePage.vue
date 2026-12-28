<template>
  <FormPage
    :title="$t('Redaguoti pagrindinį puslapį')"
    :bar-title="$t('Redaguoti pagrindinį puslapį')"
    :head-title="$t('Redaguoti pagrindinį puslapį')"
    :lead="tenant.shortname"
    :back-href="route('pages.index')"
    :back-label="$t('Puslapiai')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    mode="edit"
    :locale
    :available-locales="['lt', 'en']"
    :public-url
    :created-at="content?.created_at"
    :updated-at="content?.updated_at"
    :activity-subject="{ type: 'tenant', id: tenant.id }"
    @update:locale="switchLocale"
    @submit="handleFormSubmit"
  >
    <FormSection :title="$t('Turinys')">
      <RichContentFormElement
        v-model="form.parts"
        :tenant-id="tenant.id"
        @save="handleFormSubmit"
      />
    </FormSection>

    <template #aside>
      <FormPanel :title="$t('forms.fields.tenant')" :icon="Building2">
        <div class="space-y-3 text-sm">
          <div class="flex items-start justify-between gap-3 border-b border-border/60 pb-2">
            <span class="text-muted-foreground">{{ $t('Pavadinimas') }}</span>
            <span class="min-w-0 text-right font-medium wrap-anywhere text-foreground">{{
              tenant.fullname
            }}</span>
          </div>
          <div class="flex items-start justify-between gap-3 border-b border-border/60 pb-2">
            <span class="text-muted-foreground">{{ $t('Trumpinys') }}</span>
            <span class="min-w-0 text-right font-medium wrap-anywhere text-foreground">{{
              tenant.shortname
            }}</span>
          </div>
          <div v-if="tenant.alias" class="flex items-start justify-between gap-3">
            <span class="text-muted-foreground">{{ $t('Svetainės adresas') }}</span>
            <span class="min-w-0 text-right font-mono text-xs wrap-anywhere text-foreground"
              >{{ subdomain }}.vusa.lt</span
            >
          </div>
        </div>
      </FormPanel>
    </template>

    <ConfirmDialog
      :open="pendingLocale !== null"
      :title="$t('Palikti neišsaugojus?')"
      :description="$t('common.form_input_lost')"
      :cancel-label="$t('common.stay_on_page')"
      :confirm-label="$t('Palikti neišsaugojus')"
      destructive
      @update:open="!$event && (pendingLocale = null)"
      @confirm="confirmSwitchLocale"
    />
  </FormPage>
</template>

<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Building2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormPage from '@/Components/Layouts/FormPage.vue';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import FormSection from '@/Components/Patterns/FormSection.vue';
import RichContentFormElement from '@/Components/RichContent/RichContentFormElement.vue';

const props = defineProps<{
  tenant: App.Entities.Tenant;
  content: App.Entities.Content | null;
  locale: 'lt' | 'en';
}>();

const subdomain = computed(() => (props.tenant.alias === 'vusa' ? 'www' : props.tenant.alias));
const publicUrl = computed(() => {
  try {
    return route('home', { subdomain: subdomain.value, lang: props.locale });
  } catch {
    return undefined;
  }
});

const form = useForm({
  locale: props.locale,
  parts: props.content?.parts ?? [],
});

const pendingLocale = ref<string | null>(null);

function visitLocale(nextLocale: string): void {
  router.get(
    route('tenants.editMainPage', props.tenant.id),
    { locale: nextLocale },
    { preserveScroll: true },
  );
}

function switchLocale(nextLocale: string): void {
  if (!nextLocale || nextLocale === props.locale) {
    return;
  }

  if (form.isDirty) {
    pendingLocale.value = nextLocale;
    return;
  }

  visitLocale(nextLocale);
}

function confirmSwitchLocale(): void {
  const nextLocale = pendingLocale.value;
  pendingLocale.value = null;

  if (nextLocale) {
    visitLocale(nextLocale);
  }
}

function handleFormSubmit(): void {
  form.post(route('tenants.updateMainPage', props.tenant.id), {
    preserveScroll: true,
    onSuccess: () => {
      form.defaults();
    },
  });
}
</script>
