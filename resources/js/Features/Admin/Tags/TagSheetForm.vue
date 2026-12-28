<template>
  <SheetForm
    v-model:open="open"
    v-model:locale="locale"
    required-note
    :created-at="tag?.created_at"
    :updated-at="tag?.updated_at"
    :title="tag ? entityText('edit', 'tag') : entityText('new', 'tag')"
    :description="$t('Žyma padeda susieti panašų svetainės turinį.')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    @cancel="reset"
    @submit="submit"
  >
    <FormFieldWrapper
      id="tag-name"
      :label="$t('Pavadinimas')"
      required
      :error="form.errors[`name.${locale}`] ?? form.errors.name"
    >
      <Input id="tag-name" v-model="form.name[locale]" :placeholder="FIELD_EXAMPLES.tag[locale]" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="tag-alias"
      :label="$t('Alias')"
      :hint="$t('Trumpa nuorodos dalis naudojama ten, kur reikia pastovaus adreso.')"
      :error="form.errors.alias"
    >
      <Input
        id="tag-alias"
        :model-value="form.alias ?? ''"
        placeholder="stipendijos"
        @update:model-value="(value) => (form.alias = String(value) || null)"
      />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="tag-description"
      :label="$t('Aprašymas')"
      :error="form.errors[`description.${locale}`] ?? form.errors.description"
    >
      <TiptapEditor
        :key="locale"
        v-model="form.description[locale]"
        :lang="locale"
        tools="description"
        html
      />
    </FormFieldWrapper>

    <div class="flex items-center gap-2 border-y border-border py-3">
      <label for="tag-is-topic" class="flex min-h-11 flex-1 items-center gap-3 text-sm">
        <Checkbox id="tag-is-topic" v-model="form.is_topic" />
        <span>
          <span class="block font-medium">{{ $t('Teminė žyma') }}</span>
          <span class="block text-muted-foreground">{{
            $t('Rodoma kaip turinio tema svetainėje.')
          }}</span>
        </span>
      </label>
      <!-- The saved topic's page, so an unsaved tick never links to a page that does not exist yet. -->
      <Button
        v-if="tag?.public_url"
        as="a"
        :href="tag.public_url"
        target="_blank"
        rel="noopener"
        variant="ghost"
        size="icon"
        class="shrink-0"
        :aria-label="$t('svetaine.tags.open_topic')"
        :title="$t('svetaine.tags.open_topic')"
        data-testid="tag-topic-link"
      >
        <ExternalLink class="size-4" aria-hidden="true" />
      </Button>
    </div>

    <div v-if="tag?.id" class="space-y-4" data-slot="tag-usage">
      <h3 class="text-sm font-semibold text-foreground">
        {{ $t('svetaine.tags.usage') }}
      </h3>
      <p
        v-if="usage.data.value && usageGroups.every((group) => group.total === 0)"
        class="text-sm text-muted-foreground"
      >
        {{ $t('svetaine.tags.usage_empty') }}
      </p>
      <template v-else>
        <!-- Only the kinds that carry the tag; while loading, a skeleton per kind. -->
        <PreviewSection
          v-for="group in usageGroups.filter((group) => !usage.data.value || group.total > 0)"
          :key="group.key"
          :title="group.title"
          :count="usage.data.value ? group.total : undefined"
          :loading="!usage.data.value"
          :data-testid="`tag-usage-${group.key}`"
        >
          <CollectionRowList
            :items="group.items"
            frame="box"
            :item-key="(item: TagUsageItem) => item.id"
          >
            <template #default="{ item }">
              <div :class="ROW_PADDING_CLASS">
                <Link
                  v-if="item.edit_url"
                  :href="item.edit_url"
                  class="font-medium text-foreground hover:underline"
                >
                  {{ item.title }}
                </Link>
                <span v-else class="font-medium text-foreground">{{ item.title }}</span>
                <p class="text-xs text-muted-foreground">
                  {{
                    [
                      item.tenant,
                      item.lang?.toUpperCase(),
                      item.date ? formatRecordDate(item.date) : null,
                    ]
                      .filter(Boolean)
                      .join(' · ')
                  }}
                </p>
              </div>
            </template>
          </CollectionRowList>
          <p v-if="group.total > group.items.length" class="mt-2 text-xs text-muted-foreground">
            {{
              $t('svetaine.tags.usage_more', { count: String(group.total - group.items.length) })
            }}
          </p>
        </PreviewSection>
      </template>
    </div>
  </SheetForm>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import PreviewSection from '@/Components/Patterns/PreviewSection.vue';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { useApi } from '@/Composables/useApi';
import { useSheetCrudForm } from '@/Composables/useSheetCrudForm';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';
import { formatRecordDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

interface TagInput {
  created_at?: string | null;
  updated_at?: string | null;
  id?: string | number;
  name: { lt: string; en: string };
  description: { lt: string; en: string } | null;
  alias: string | null;
  is_topic: boolean;
  public_url?: string | null;
}

interface TagUsageItem {
  id: number;
  title: string;
  tenant: string | null;
  lang: string | null;
  date: string | null;
  edit_url: string | null;
}
interface TagUsageGroup {
  total: number;
  items: TagUsageItem[];
}
interface TagUsage {
  news: TagUsageGroup;
  pages: TagUsageGroup;
  calendar: TagUsageGroup;
}

interface TagFormData {
  id?: string | number;
  name: { lt: string; en: string };
  description: { lt: string; en: string };
  alias: string | null;
  is_topic: boolean;
}

const props = defineProps<{ open: boolean; tag?: TagInput | null }>();
const emit = defineEmits<{ 'update:open': [value: boolean]; saved: [] }>();

const { open, form, reset, submit, locale, missingLocaleCounts } = useSheetCrudForm<
  TagFormData,
  TagInput
>({
  open: () => props.open,
  onUpdateOpen: (value) => emit('update:open', value),
  onSaved: () => emit('saved'),
  record: () => props.tag,
  blank: () => ({
    name: { lt: '', en: '' },
    description: { lt: '', en: '' },
    alias: null,
    is_topic: false,
  }),
  fromRecord: (raw) => ({
    id: raw.id,
    name: { ...raw.name },
    description: { lt: raw.description?.lt ?? '', en: raw.description?.en ?? '' },
    alias: raw.alias,
    is_topic: raw.is_topic,
  }),
  translatableFields: ['name', 'description'],
  storeUrl: () => route('tags.store'),
  updateUrl: (id) => route('tags.update', id),
});

const usage = useApi<TagUsage>(
  computed(() => (props.tag?.id ? route('api.v1.admin.tags.usage', props.tag.id) : '')),
  { immediate: false },
);

watch(
  () => [props.open, props.tag?.id] as const,
  ([isOpen, id]) => {
    if (isOpen && id) {
      usage.execute();
    }
  },
  { immediate: true },
);

const usageGroups = computed(() =>
  (
    [
      { key: 'news', title: $t('svetaine.tags.usage_news') },
      { key: 'pages', title: $t('svetaine.tags.usage_pages') },
      { key: 'calendar', title: $t('svetaine.tags.usage_calendar') },
    ] as const
  ).map((group) => ({
    ...group,
    total: usage.data.value?.[group.key].total ?? 0,
    items: usage.data.value?.[group.key].items ?? [],
  })),
);
</script>
