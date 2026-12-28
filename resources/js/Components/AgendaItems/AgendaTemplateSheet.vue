<template>
  <Sheet :open @update:open="emit('update:open', $event)">
    <SheetContent
      class="flex w-full flex-col gap-0 p-0 sm:max-w-lg"
      data-slot="agenda-template-sheet"
    >
      <SheetHeader class="border-b border-border px-6 py-4">
        <SheetTitle class="text-xl font-semibold tracking-tight">
          {{ schema.label }}
        </SheetTitle>
      </SheetHeader>

      <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-6 py-5">
        <dl class="space-y-4 text-sm">
          <div>
            <dt class="text-muted-foreground">
              {{ $t('agenda_templates.ui.view_title') }}
            </dt>
            <dd class="mt-0.5 text-foreground">
              {{ schema.title_example }}
            </dd>
            <dd class="mt-0.5 text-xs text-muted-foreground">
              {{ schema.title_hint }}
            </dd>
          </div>
          <div>
            <dt class="text-muted-foreground">
              {{ $t('agenda_templates.ui.view_privacy') }}
            </dt>
            <dd
              class="mt-0.5 flex items-center gap-1.5 text-foreground"
              data-testid="agenda-template-privacy"
            >
              <component
                :is="schema.always_private ? Lock : Eye"
                class="size-4 shrink-0"
                aria-hidden="true"
              />
              {{
                $t(
                  schema.always_private
                    ? 'agenda_templates.ui.private_short'
                    : 'agenda_templates.ui.private_optional',
                )
              }}
            </dd>
          </div>
          <div data-testid="agenda-template-types">
            <dt class="text-muted-foreground">
              {{ $t('meetings.item.type') }}
            </dt>
            <dd v-if="defaultTypeLabel" class="mt-0.5 text-foreground">
              {{ defaultTypeLabel }}
            </dd>
            <dd class="mt-0.5 text-xs text-muted-foreground">
              {{ typeOptions.map((option) => option.label).join(' · ') }}
            </dd>
          </div>
          <div v-if="'brought_by_students' in schema.fixed" data-testid="agenda-template-fixed">
            <dt class="text-muted-foreground">
              {{ $t('meetings.item.brought_by_students') }}
            </dt>
            <dd class="mt-0.5 text-foreground">
              {{
                $t(
                  schema.fixed.brought_by_students
                    ? 'agenda_templates.ui.always_yes'
                    : 'agenda_templates.ui.always_no',
                )
              }}
            </dd>
          </div>
          <div data-testid="agenda-template-confirmation">
            <dt class="text-muted-foreground">
              {{ $t('agenda_confirmation.template_setting') }}
            </dt>
            <dd class="mt-0.5 text-foreground">
              {{
                $t(
                  schema.requires_confirmation
                    ? 'agenda_confirmation.template_required'
                    : 'agenda_confirmation.template_not_required',
                )
              }}
            </dd>
          </div>
        </dl>

        <section v-for="section in sections" :key="section.key" class="border-t border-border pt-4">
          <h3 class="text-sm font-semibold text-foreground">
            {{ section.label }}
          </h3>
          <ul class="divide-y divide-border">
            <li
              v-for="field in section.fields"
              :key="field.key"
              class="py-3 text-sm"
              data-testid="agenda-template-field"
            >
              <p class="font-medium text-foreground">
                {{ field.label
                }}<span v-if="field.required" class="text-destructive" aria-hidden="true"> *</span>
                <span v-if="field.required" class="sr-only"
                  >({{ $t('agenda_templates.ui.required') }})</span
                >
              </p>
              <p v-if="field.help" class="mt-0.5 text-xs text-muted-foreground">
                {{ field.help }}
              </p>
              <p v-if="field.options.length" class="mt-0.5 text-xs text-muted-foreground">
                {{ field.options.map((option) => option.label).join(' · ') }}
              </p>
            </li>
          </ul>
        </section>
      </div>
    </SheetContent>
  </Sheet>
</template>

<script setup lang="ts">
import { Eye, Lock } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/Components/ui/sheet';

import { agendaItemTypeOptions } from './agendaItemTypes';
import { templateFieldGroups, type AgendaTemplateSchema } from './agendaTemplates';

/** What a template asks for. Read-only: templates are defined in code. */
const props = defineProps<{
  open: boolean;
  schema: AgendaTemplateSchema;
}>();

const emit = defineEmits<{
  'update:open': [value: boolean];
}>();

const typeOptions = computed(() => agendaItemTypeOptions(props.schema.types));
const defaultTypeLabel = computed(
  () => typeOptions.value.find(({ value }) => value === props.schema.default_type)?.label,
);

const sections = computed(() => {
  const { identity, groups } = templateFieldGroups(props.schema);

  return [
    { key: 'identity', label: $t('agenda_templates.ui.view_fields'), fields: identity },
    ...groups.map((group) => ({ ...group, label: $t(`agenda_templates.groups.${group.key}`) })),
  ];
});
</script>
