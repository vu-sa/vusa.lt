<template>
  <OverviewPage
    :eyebrow="$t('shell.workspaces.sistema.title')"
    :title="$t('settings.pages.cadences.title')"
    :lead="$t('settings.pages.cadences.description')"
  >
    <template #actions>
      <Button as-child variant="outline" size="sm">
        <Link :href="route('settings.index')">
          <ArrowLeft class="size-4" aria-hidden="true" />
          {{ $t('settings.title') }}
        </Link>
      </Button>
    </template>

    <div class="flex flex-col gap-8">
      <FormPanel
        :title="$t('cadences.defaults.title')"
        :description="$t('cadences.defaults.description')"
        :icon="CalendarRange"
        data-testid="cadence-defaults"
      >
        <template v-if="canEdit" #action>
          <Button type="button" size="xs" variant="outline" @click="defaultsOpen = true">
            <Pencil class="size-3.5" aria-hidden="true" />
            {{ $t('common.edit') }}
          </Button>
        </template>

        <p class="text-sm text-muted-foreground">
          {{ $t('cadences.defaults.preview') }}:
          <span class="text-foreground tabular-nums">{{ preview(settings) }}</span>
        </p>
      </FormPanel>

      <FormPanel
        :title="$t('cadences.global.title')"
        :description="$t('cadences.global.description')"
        :count="globalCadences.length"
        :icon="Globe"
      >
        <template v-if="canEdit" #action>
          <Button
            type="button"
            size="xs"
            variant="outline"
            :disabled="crud.processing.value"
            @click="startAdding"
          >
            <Plus class="size-3.5" aria-hidden="true" />
            {{ entityText('add', 'cadence') }}
          </Button>
        </template>

        <CadenceList
          :cadences="globalCadences"
          :empty-message="entityText('empty', 'cadence')"
          :editing-id="crud.editingId.value"
          :adding="crud.adding.value"
          :processing="crud.processing.value"
          :errors="crud.errors.value"
          :readonly="!canEdit"
          :prefill
          @edit="crud.startEditing"
          @cancel-edit="crud.reset"
          @cancel-add="crud.reset"
          @create="(value) => crud.create(value, null)"
          @update="crud.update"
          @delete="crud.destroy"
        />
      </FormPanel>

      <!--
        Read-only on purpose: an override belongs to the institution that uses it, so it is
        created and edited there. This is the roll-up that tells you which bodies have one.
      -->
      <FormPanel
        :title="$t('cadences.overrides.title')"
        :description="$t('cadences.overrides.description')"
        :count="overrideGroups.length"
        :icon="Building2"
      >
        <p v-if="overrideGroups.length === 0" class="text-sm text-muted-foreground">
          {{ $t('cadences.overrides.empty') }}
        </p>

        <ul v-else class="divide-y divide-border border-y border-border">
          <li
            v-for="group in overrideGroups"
            :key="group.institutionId"
            class="flex flex-wrap items-center justify-between gap-2 py-3"
          >
            <div class="min-w-0">
              <p class="truncate text-sm font-medium">
                {{ group.institutionName }}
              </p>
              <p class="truncate text-xs text-muted-foreground">
                {{ $t('cadences.overrides.count', { count: group.cadences.length }) }} ·
                {{ group.span }}
              </p>
            </div>

            <Button as-child size="xs" variant="ghost">
              <Link :href="route('institutions.edit', group.institutionId)">
                {{ entityText('open', 'institution') }}
                <ExternalLink class="size-3.5" />
              </Link>
            </Button>
          </li>
        </ul>
      </FormPanel>
    </div>

    <SheetForm
      v-model:open="defaultsOpen"
      :title="$t('cadences.defaults.title')"
      :description="$t('cadences.defaults.description')"
      :processing="defaultsForm.processing"
      :dirty="defaultsForm.isDirty"
      @submit="submitDefaults"
      @cancel="defaultsForm.reset()"
    >
      <FormFieldWrapper
        id="default_start_month_day"
        :label="$t('cadences.defaults.start_month_day')"
        :hint="$t('Mėnuo ir diena, pvz., 07-01.')"
        :error="defaultsForm.errors.default_start_month_day"
      >
        <Input
          id="default_start_month_day"
          v-model="defaultsForm.default_start_month_day"
          placeholder="07-01"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="default_end_month_day"
        :label="$t('cadences.defaults.end_month_day')"
        :hint="$t('Mėnuo ir diena, pvz., 07-01.')"
        :error="defaultsForm.errors.default_end_month_day"
      >
        <Input
          id="default_end_month_day"
          v-model="defaultsForm.default_end_month_day"
          placeholder="06-30"
        />
      </FormFieldWrapper>

      <p class="text-sm text-muted-foreground">
        {{ $t('cadences.defaults.preview') }}:
        <span class="tabular-nums">{{ preview(defaultsForm) }}</span>
      </p>
    </SheetForm>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
  ArrowLeft,
  Building2,
  CalendarRange,
  ExternalLink,
  Globe,
  Pencil,
  Plus,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import {
  CadenceList,
  prefillFrom,
  useCadenceCrud,
  type CadenceDraft,
  type CadenceRow,
} from '@/Components/Cadences';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { FormPanel, SheetForm } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { entityText } from '@/Utils/entityText';

interface CadenceDefaults {
  default_start_month_day: string;
  default_end_month_day: string;
}

const props = defineProps<{
  canEdit: boolean;
  cadences: CadenceRow[];
  settings: CadenceDefaults;
}>();

const defaultsForm = useForm({ ...props.settings });
const crud = useCadenceCrud(null);
const prefill = ref<CadenceDraft | null>(null);

const globalCadences = computed(() =>
  props.cadences.filter((cadence) => cadence.institution_id === null),
);

const overrideGroups = computed(() => {
  const groups = new Map<
    string,
    { institutionId: string; institutionName: string; cadences: CadenceRow[] }
  >();

  for (const cadence of props.cadences) {
    if (cadence.institution_id === null) continue;

    const existing = groups.get(cadence.institution_id);

    if (existing) {
      existing.cadences.push(cadence);
    } else {
      groups.set(cadence.institution_id, {
        institutionId: cadence.institution_id,
        institutionName: cadence.institution_name ?? cadence.institution_id,
        cadences: [cadence],
      });
    }
  }

  return [...groups.values()].map((group) => ({
    ...group,
    span: `${group.cadences[0].start_date} — ${group.cadences[group.cadences.length - 1].end_date}`,
  }));
});

/** Mirrors CadenceSettings::windowFor() so the preview matches what "Add" prefills. */
function preview(defaults: CadenceDefaults): string {
  const year = new Date().getFullYear();
  const start = `${year}-${defaults.default_start_month_day}`;
  const sameYearEnd = `${year}-${defaults.default_end_month_day}`;
  const end = sameYearEnd <= start ? `${year + 1}-${defaults.default_end_month_day}` : sameYearEnd;

  return `${start} → ${end}`;
}

const defaultsOpen = ref(false);

const submitDefaults = () =>
  defaultsForm.post(route('settings.cadences.defaults'), {
    preserveScroll: true,
    onSuccess: () => {
      defaultsOpen.value = false;
    },
  });

function startAdding(): void {
  prefill.value = prefillFrom(globalCadences.value, defaultsForm.data());
  crud.startAdding();
}
</script>
