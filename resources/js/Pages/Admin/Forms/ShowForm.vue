<template>
  <RecordPage
    v-model:section="currentSection"
    section-query-key="tab"
    :history-subject="{ type: 'form', id: form.id }"
    :title="localizedTitle"
    :entity-type="ModelEnum.FORM"
    :facts="recordFacts"
    :sections="tabs"
    :primary-action
    :overflow-actions
    @action="handleRecordAction"
  >
    <template #registracijos>
      <Deferred data="registrationPanel">
        <template #fallback>
          <CollectionSkeleton :rows="5" />
        </template>
        <RegistrationTable
          :form
          :registrations="registrationPanel?.registrations ?? []"
          :institutions="registrationPanel?.institutions ?? []"
          :can-delete="can.update"
        >
          <template #empty>
            <EmptyState
              :icon="Inbox"
              :title="$t('forms.registrations.none')"
              :description="$t('forms.registrations.none_hint')"
              :action-icon="null"
              :action-label="publicUrl ? $t('Atidaryti viešą formą') : undefined"
              @action="publicUrl && openPublicForm()"
            />
          </template>
        </RegistrationTable>
      </Deferred>
    </template>

    <template #laukai>
      <div class="max-w-3xl divide-y divide-border">
        <div
          v-for="(field, index) in form.form_fields"
          :key="field.id"
          class="py-4 first:pt-0"
        >
          <div class="flex items-start justify-between gap-4">
            <div class="space-y-1">
              <div class="flex items-center gap-2">
                <span class="text-xs tabular-nums text-muted-foreground">{{ index + 1 }}.</span>
                <h4 class="text-sm font-semibold text-foreground">
                  {{ field.label }}
                </h4>
                <Badge v-if="field.is_required" variant="destructive">
                  {{ $t('Privalomas') }}
                </Badge>
              </div>
              <p v-if="field.description" class="text-xs text-muted-foreground">
                {{ field.description }}
              </p>
            </div>
            <Badge variant="outline" class="shrink-0">
              {{ fieldTypeLabel(field.type) }}
            </Badge>
          </div>

          <div v-if="field.options && field.options.length > 0" class="mt-3">
            <span class="text-xs font-medium text-muted-foreground">{{ $t('Galimos reikšmės') }}:</span>
            <div class="mt-1.5 flex flex-wrap gap-1.5">
              <span
                v-for="opt in field.options"
                :key="opt.value"
                class="rounded-sm border border-border bg-secondary px-2 py-0.5 text-xs text-foreground"
              >
                {{ typeof opt.label === 'object' ? opt.label[$page.props.app.locale] : opt.label }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </template>

    <template #naudojama>
      <CollectionRowList :items="usages" :item-key="usage => `${usage.type}-${usage.id}-${usage.edit_url ?? ''}`" :row-hover="() => false" frame="box">
        <template #default="{ item }">
          <div :class="['flex items-center gap-3', ROW_PADDING_CLASS]">
            <div class="min-w-0 flex-1">
              <Link v-if="item.edit_url" :href="item.edit_url" :class="['block truncate hover:text-brand', ROW_TITLE_CLASS]">
                {{ item.title }}
              </Link>
              <span v-else :class="['block truncate', ROW_TITLE_CLASS]">{{ item.title }}</span>
              <span :class="ROW_SUB_CLASS">{{ formUsageType(item) }}</span>
            </div>
            <a
              v-if="item.public_url"
              :href="item.public_url"
              target="_blank"
              rel="noopener noreferrer"
              :class="buttonVariants({ variant: 'ghost', size: 'icon-sm' })"
              :aria-label="`${entityText('open', 'page')}: ${item.title}`"
            >
              <ExternalLink class="size-4" aria-hidden="true" />
            </a>
          </div>
        </template>
      </CollectionRowList>
    </template>

    <template #veikla>
      <div data-slot="record-activity">
        <RecordActivity v-if="showComments" commentable-type="form" :commentable-id="form.id" :landmark="false" @cancel-empty="hideComments" />
        <FillActionButton v-else :label="entityText('add', 'comment')" @click="revealComments" />
      </div>
    </template>
  </RecordPage>

  <ConfirmDialog
    v-model:open="showDeleteDialog"
    v-bind="deleteDialog(localizedTitle, { note: $t('forms.delete_notes.form') })"
    @confirm="handleDelete"
  />
</template>

<script setup lang="ts">
import { Deferred, Link, router } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { getActiveLanguage, trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { Copy, Download, Edit, ExternalLink, Inbox, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

import RecordPage, { type RecordAction, type RecordFact, type RecordPageSection } from '@/Components/Layouts/RecordPage.vue';
import { CollectionSkeleton, ConfirmDialog, EmptyState } from '@/Components/Patterns';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import { Badge } from '@/Components/ui/badge';
import { buttonVariants } from '@/Components/ui/button';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import { useRevealedComments } from '@/Composables/useRevealedComments';
import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import { ModelEnum } from '@/Types/enums';
import { formatDateTime } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import { deleteDialog } from '@/Utils/deleteDialog';

import RegistrationTable from './Components/RegistrationTable.vue';
import { formUsageType, type FormUsage } from './formUsages';

const props = defineProps<{
  commentsCount?: number;
  form: App.Entities.Form & { usages?: FormUsage[] };
  registrationPanel?: {
    registrations: App.Entities.Registration[];
    institutions: { id: string; name: string }[];
  };
  exportUrl: string | null;
  publicUrl: string | null;
  can: {
    update: boolean;
    delete: boolean;
    export: boolean;
  };
}>();
const { showComments, revealComments, hideComments } = useRevealedComments(() => props.commentsCount ?? 0);

const currentSection = ref('registracijos');
const showDeleteDialog = ref(false);
const usages = computed(() => props.form.usages ?? []);

const localizedTitle = computed(() => {
  if (!props.form.name) return '';
  if (typeof props.form.name === 'object') {
    const locale = getActiveLanguage() as 'lt' | 'en';
    return getTranslatedValue(props.form.name as unknown as Record<string, string>, locale);
  }
  return String(props.form.name);
});

const latestRegistrationDate = computed(() => {
  const latest = props.registrationPanel?.registrations[0]?.created_at;
  return latest ? formatDateTime(latest) : null;
});

const recordFacts = computed<RecordFact[]>(() => [
  { key: 'registrations', size: 'short', label: $t('Registracijos'), value: props.registrationPanel ? String(props.registrationPanel.registrations.length) : '—' },
  { key: 'latest', label: $t('Paskutinė registracija'), value: latestRegistrationDate.value ?? '—' },
  ...(props.form.tenant ? [{ key: 'tenant', size: 'short' as const, label: $tChoice('entities.tenant.model', 1), value: props.form.tenant.shortname }] : []),
  ...(props.form.close_time ? [{ key: 'close_time', label: $t('forms.fields.close_time'), value: formatDateTime(props.form.close_time) }] : []),
  ...(props.publicUrl ? [{ key: 'public', label: $t('Nuoroda'), value: $t('Vieša forma'), href: props.publicUrl, external: true }] : []),
]);

const tabs = computed<RecordPageSection[]>(() => [
  { value: 'registracijos', label: $t('Registracijos'), count: props.registrationPanel?.registrations.length },
  { value: 'laukai', label: $t('Formos laukai'), count: props.form.form_fields?.length ?? 0 },
  ...(usages.value.length ? [{ value: 'naudojama', label: $t('forms.fields.usages'), count: usages.value.length }] : []),
  { value: 'veikla', label: $t('Komentarai') },
]);

const primaryAction = computed<RecordAction | undefined>(() => {
  if (props.can.export && props.exportUrl) {
    return {
      key: 'export',
      label: $t('Atsisiųsti Excel'),
      icon: Download,
      href: props.exportUrl,
      external: true,
    };
  }
  return undefined;
});

const overflowActions = computed<RecordAction[]>(() => {
  const actions: RecordAction[] = [];

  if (props.can.update) {
    actions.push({
      key: 'edit',
      group: 'edit',
      label: entityText('edit', 'form'),
      icon: Edit,
      href: route('forms.edit', props.form.id),
    });
  }

  if (props.publicUrl) {
    actions.push({
      key: 'view-public',
      group: 'view',
      label: $t('Atidaryti viešą formą'),
      icon: ExternalLink,
      href: props.publicUrl,
      external: true,
    });
    actions.push({
      key: 'copy-link',
      group: 'view',
      label: $t('common.copy_link'),
      icon: Copy,
    });
  }

  if (props.can.delete) {
    actions.push({
      key: 'delete',
      group: 'delete',
      role: 'delete',
      label: entityText('delete', 'form'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

function handleRecordAction(key: string): void {
  if (key === 'copy-link') {
    copyPublicLink();
  }
  else if (key === 'delete') {
    showDeleteDialog.value = true;
  }
}

const { copy: copyUrl } = useClipboard({ legacy: true });

function copyPublicLink(): void {
  if (!props.publicUrl) return;
  void copyUrl(props.publicUrl).then(() => {
    toast.success($t('Nuoroda nukopijuota į iškarpinę.'));
  });
}

function openPublicForm(): void {
  if (!props.publicUrl) return;
  window.open(props.publicUrl, '_blank', 'noopener,noreferrer');
}

function fieldTypeLabel(type: string): string {
  const map: Record<string, string> = {
    string: $t('Tekstas'),
    boolean: $t('Taip / Ne'),
    enum: $t('Pasirinkimas'),
    number: $t('Skaičius'),
    date: $t('Data'),
  };
  return map[type] ?? type;
}

const handleDelete = () => {
  router.delete(route('forms.destroy', props.form.id), {
    except: ['registrationPanel'],
    onSuccess: () => {
      showDeleteDialog.value = false;
    },
  });
};

</script>
