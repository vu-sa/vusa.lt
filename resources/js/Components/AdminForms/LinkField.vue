<template>
  <FormFieldWrapper :id :label="label ?? $t('navigation.form.url')" :required :error :hint>
    <template #default="{ controlAttrs }">
      <div data-slot="link-field">
        <div class="flex gap-1.5">
          <Input
            :id
            :model-value="url ?? ''"
            type="text"
            inputmode="url"
            placeholder="https://"
            v-bind="controlAttrs"
            @update:model-value="(value) => (url = String(value))"
          />
          <Button
            v-if="openableUrl"
            variant="outline"
            size="icon-lg"
            as="a"
            :href="openableUrl"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="$t('Atidaryti nuorodą')"
            class="shrink-0"
          >
            <ExternalLink class="size-4" />
          </Button>
        </div>

        <!-- The elbow ties what the address opens to the address itself. -->
        <div class="ml-4 border-l border-border pt-2 pl-4">
          <div
            v-if="target || describing"
            class="flex min-h-9 items-center gap-2 text-sm"
            aria-live="polite"
            data-testid="link-target"
          >
            <Loader2 v-if="!target" class="size-4 animate-spin text-muted-foreground" />
            <template v-else>
              <component
                :is="targetView.icon"
                :class="[
                  'size-4 shrink-0',
                  targetView.attention ? 'text-status-attention' : 'text-muted-foreground',
                ]"
                aria-hidden="true"
              />
              <span class="min-w-0 truncate" :title="targetView.title">
                <span
                  :class="targetView.attention ? 'text-status-attention' : 'text-muted-foreground'"
                  >{{ targetView.kind }}</span
                >
                <template v-if="targetView.title">
                  ·
                  <span class="font-medium text-foreground">{{ targetView.title }}</span></template
                >
              </span>
              <Button
                v-if="!showPickers"
                type="button"
                variant="link"
                size="sm"
                class="ml-auto shrink-0"
                data-testid="link-change"
                @click="changing = true"
              >
                {{ $t('Pakeisti') }}
              </Button>
            </template>
          </div>

          <div v-if="showPickers" data-testid="link-pickers">
            <MultiCollectionSelectDialog
              v-model:open="pickerOpen"
              :collections
              :local-hits="topicHits"
              :title="$t('navigation.form.link_pick')"
              :confirm-label="$t('common.select')"
              :search-placeholder="$t('common.search_placeholder')"
              @confirm="onHitConfirm"
            >
              <template #trigger>
                <Button type="button" variant="field" class="w-full">
                  <span class="truncate text-muted-foreground">{{
                    $t('navigation.form.link_pick')
                  }}</span>
                  <ChevronsUpDown class="size-4 opacity-50" />
                </Button>
              </template>
            </MultiCollectionSelectDialog>
          </div>
        </div>
      </div>
    </template>
  </FormFieldWrapper>
</template>

<script setup lang="ts">
import {
  ChevronsUpDown,
  CircleSlash,
  ExternalLink,
  Globe,
  Link2,
  Loader2,
  TriangleAlert,
} from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch, type Component } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { MultiCollectionSelectDialog } from '@/Components/Pickers';
import {
  normalizeHit,
  type AdminSearchCollectionId,
  type NormalizedSearchHit,
} from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { apiRequest } from '@/Composables/useApi';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { safeHref } from '@/Utils/safeHref';

export interface LinkTopicOption {
  id: number;
  name: string;
  alias: string | null;
}

type LinkRecordType = 'pages' | 'news' | 'calendar' | 'institutions' | 'documents' | 'topics';

/** What `NavigationLinkApiController::describeUrl` recognises an address as. */
interface LinkTarget {
  kind: 'record' | 'internal' | 'external' | 'none';
  type: LinkRecordType | null;
  title: string | null;
  host: string | null;
  state: 'published' | 'unpublished' | 'missing' | null;
}

const ENTITY_TYPES: Record<LinkRecordType, string> = {
  pages: 'page',
  news: 'news',
  calendar: 'calendar',
  institutions: 'institution',
  documents: 'document',
  topics: 'tag',
};

/** The address is the only stored value; the line under it is always worked out from the address. */
const props = withDefaults(
  defineProps<{
    id?: string;
    label?: string;
    required?: boolean;
    error?: string;
    hint?: string;
    collections?: AdminSearchCollectionId[];
    topicOptions?: LinkTopicOption[];
  }>(),
  {
    id: 'url',
    label: undefined,
    error: undefined,
    hint: undefined,
    collections: () => ['pages', 'news', 'calendar', 'institutions', 'documents'],
    topicOptions: () => [],
  },
);

const url = defineModel<string | null>({ default: '' });

/** The title of a record the editor has just linked to; silent for the address the form opened with. */
const emit = defineEmits<{ linked: [title: string] }>();

const pickerOpen = ref(false);
const changing = ref(false);
const target = ref<LinkTarget | null>(null);
const describing = ref(false);
let latestLookup = 0;

const openableUrl = computed(() =>
  url.value && url.value !== '#' ? safeHref(url.value) : undefined,
);
const showPickers = computed(
  () => changing.value || (target.value ? target.value.kind === 'none' : !describing.value),
);

const targetView = computed<{ icon: Component; kind: string; title?: string; attention?: boolean }>(
  () => {
    const found = target.value;

    if (found?.kind === 'record' && found.type) {
      const entity = getEntityTypeDefinition(ENTITY_TYPES[found.type]);
      const kind =
        found.type === 'topics' ? $t('navigation.form.link_topic') : $t(entity?.label ?? '');

      if (found.state === 'published') {
        return { icon: entity?.icon ?? Link2, kind, title: found.title ?? undefined };
      }
      return {
        icon: TriangleAlert,
        kind,
        title: $t(
          found.state === 'missing'
            ? 'navigation.form.link_missing'
            : 'navigation.form.link_unpublished',
        ),
        attention: true,
      };
    }

    if (found?.kind === 'external') {
      return {
        icon: Globe,
        kind: $t('navigation.form.link_external'),
        title: found.host ?? undefined,
      };
    }
    if (found?.kind === 'none') {
      return { icon: CircleSlash, kind: $t('navigation.form.link_nowhere') };
    }
    return { icon: Link2, kind: $t('navigation.form.link_internal') };
  },
);

async function describe(address: string, opening = false): Promise<void> {
  const lookup = ++latestLookup;
  describing.value = true;

  const result = await apiRequest<LinkTarget>(route('api.v1.admin.navigation.describeUrl'), {
    method: 'POST',
    body: { url: address },
  });

  if (lookup === latestLookup) {
    target.value = result.ok ? (result.data ?? null) : null;
    describing.value = false;
    if (!opening && target.value?.title) {
      emit('linked', target.value.title);
    }
  }
}

const describeSoon = useDebounceFn((address: string) => {
  if (address === url.value?.trim()) {
    void describe(address);
  }
}, 400);

watch(
  url,
  (value, previous) => {
    const address = value?.trim() ?? '';

    // Any answer still on its way is about an older address.
    latestLookup++;
    target.value = null;
    changing.value = false;
    describing.value = address !== '';

    if (!address) {
      return;
    }
    if (previous === undefined) {
      void describe(address, true);
    } else {
      void describeSoon(address);
    }
  },
  { immediate: true },
);

/** Only the newest pick fills the address, and never over something typed meanwhile. */
async function pickRecord(collection: string, id: string | number): Promise<void> {
  const lookup = ++latestLookup;
  describing.value = true;

  const result = await apiRequest<{ url: string }>(route('api.v1.admin.navigation.resolveUrl'), {
    method: 'POST',
    body: { collection, id },
    showErrorToast: true,
  });

  if (lookup !== latestLookup) {
    return;
  }

  describing.value = false;
  if (result.ok && result.data?.url) {
    changing.value = false;
    url.value = result.data.url;
  } else if (!target.value && url.value?.trim()) {
    void describe(url.value.trim());
  }
}

function onHitConfirm([hit]: NormalizedSearchHit[]): void {
  if (hit) {
    void pickRecord(hit.collection, hit.recordId);
  }
}

const topicHits = computed(() => props.topicOptions.map((topic) => normalizeHit('topics', topic)));
</script>
