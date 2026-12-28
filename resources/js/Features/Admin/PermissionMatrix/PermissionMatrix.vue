<template>
  <div class="space-y-5" data-slot="permission-matrix">
    <div class="flex flex-wrap items-center gap-2">
      <SearchField
        v-model="search"
        :placeholder="$t('responsibilities.matrix.search')"
        class="min-w-56 flex-1 sm:max-w-xs"
        data-testid="matrix-search"
      />
      <button
        type="button"
        :class="controlVariants({ size: 'sm', active: onlyGranted, voice: 'sentence' })"
        :aria-pressed="onlyGranted"
        data-testid="matrix-only-granted"
        @click="onlyGranted = !onlyGranted"
      >
        {{ $t('responsibilities.matrix.only_granted') }}
        <span :class="controlCountClass">{{ grantedResourceCount }}</span>
      </button>
      <button
        v-for="area in catalog.areas"
        v-show="areaHasRows(area)"
        :key="area"
        type="button"
        :class="controlVariants({ size: 'sm', active: activeArea === area, voice: 'sentence' })"
        :aria-pressed="activeArea === area"
        @click="activeArea = activeArea === area ? null : area"
      >
        {{ $t(`shell.workspaces.${area}.title`) }}
      </button>
    </div>

    <EmptyState
      v-if="!visibleAreas.length"
      mode="no-results"
      :title="$t('responsibilities.matrix.nothing_found')"
      @clear="clearFilters"
    />

    <div v-if="visibleAreas.length" class="hidden space-y-4 xl:block" data-testid="matrix-table">
      <TableFrame v-for="area in visibleAreas" :key="area.key" page-sticky>
        <Table class="table-fixed">
          <TableHeader class="sticky top-[var(--shell-chrome-height,0px)] z-20 bg-background">
            <TableRow class="border-b border-border">
              <TableHead scope="col" class="w-[30%]">
                {{ $t(`shell.workspaces.${area.key}.title`) }}
              </TableHead>
              <TableHead v-for="ability in ABILITIES" :key="ability" scope="col" class="px-1">
                {{ abilityLabel(ability) }}
              </TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow
              v-for="resource in area.resources"
              :key="resource.key"
              class="border-b border-border/70 align-top"
              :data-resource="resource.key"
            >
              <TableHead
                scope="row"
                class="h-auto px-4 py-2.5 align-top font-normal whitespace-normal"
              >
                <span class="flex items-center gap-2 font-medium text-foreground">
                  <component
                    :is="resourceIcon(resource.key, resource.model)"
                    class="size-4 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                  />
                  {{ resourceLabel(resource.key, resource.model) }}
                </span>
                <span v-if="resource.baseline" class="mt-0.5 block text-xs text-muted-foreground">
                  <Lock class="mr-1 inline size-3 align-[-1px]" aria-hidden="true" />
                  <template v-if="resource.baselineSegments?.length">
                    <template v-for="(segment, index) in resource.baselineSegments" :key="index">
                      <strong v-if="segment.strong" class="font-semibold text-foreground">{{
                        segment.text
                      }}</strong><template v-else>{{ segment.text }}</template>
                    </template>
                  </template>
                  <template v-else>{{ resource.baseline }}</template>
                </span>
              </TableHead>
              <TableCell
                v-for="ability in ABILITIES"
                :key="ability"
                class="px-1 py-2 align-top whitespace-normal last:pr-3"
              >
                <PermissionCell
                  :resource
                  :ability
                  :value="draft.scopeOf(resource.key, ability)"
                  :changed="isChanged(resource.key, ability)"
                  :retired="retiredScopes(resource.key, ability)"
                  :readonly
                  @update="(scope) => draft.setScope(resource.key, ability, scope)"
                />
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </TableFrame>
    </div>

    <!-- Phone and narrow tablet: one block per resource, abilities as rows. -->
    <div v-if="visibleAreas.length" class="space-y-8 xl:hidden">
      <section v-for="area in visibleAreas" :key="area.key" class="space-y-4">
        <h3 class="text-2xs font-semibold tracking-wide text-brand uppercase">
          {{ $t(`shell.workspaces.${area.key}.title`) }}
        </h3>
        <div v-for="resource in area.resources" :key="resource.key" :class="[PANEL_CLASS, 'p-3']">
          <p class="flex items-center gap-2 text-sm font-medium text-foreground">
            <component
              :is="resourceIcon(resource.key, resource.model)"
              class="size-4 shrink-0 text-muted-foreground"
              aria-hidden="true"
            />
            {{ resourceLabel(resource.key, resource.model) }}
          </p>
          <p v-if="resource.baseline" class="mt-0.5 text-xs text-muted-foreground">
            <template v-if="resource.baselineSegments?.length">
              <template v-for="(segment, index) in resource.baselineSegments" :key="index">
                <strong v-if="segment.strong" class="font-semibold text-foreground">{{
                  segment.text
                }}</strong>
                <template v-else>
                  {{ segment.text }}
                </template>
              </template>
            </template>
            <template v-else>
              {{ resource.baseline }}
            </template>
          </p>
          <dl class="mt-2">
            <div
              v-for="ability in ABILITIES"
              :key="ability"
              class="grid min-h-11 gap-2 py-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]"
            >
              <dt class="text-sm text-muted-foreground sm:pt-2">
                {{ abilityLabel(ability, resource.softDeletes) }}
              </dt>
              <dd class="min-w-0">
                <PermissionCell
                  :resource
                  :ability
                  :value="draft.scopeOf(resource.key, ability)"
                  :changed="isChanged(resource.key, ability)"
                  :retired="retiredScopes(resource.key, ability)"
                  :readonly
                  @update="(scope) => draft.setScope(resource.key, ability, scope)"
                />
              </dd>
            </div>
          </dl>
        </div>
      </section>
    </div>

    <div
      v-if="!readonly && draft.isDirty.value"
      class="sticky bottom-0 z-10 -mx-5 flex flex-wrap items-center gap-3 border-t border-border bg-background/95 px-5 py-3 backdrop-blur sm:mx-0 sm:px-0"
      data-dirty
      data-testid="matrix-save-bar"
    >
      <p class="min-w-0 flex-1 text-sm">
        <span class="font-medium text-foreground">{{ changeSummary }}</span>
        <span class="block truncate text-xs text-muted-foreground" :title="changeDetail">{{
          changeDetail
        }}</span>
      </p>
      <Button variant="outline" voice="sentence" :disabled="processing" @click="draft.reset()">
        {{ $t('responsibilities.matrix.discard') }}
      </Button>
      <Button
        variant="brand"
        :disabled="processing"
        data-testid="matrix-save"
        @click="emit('save', draft.names.value)"
      >
        {{ $t('common.save') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Lock } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, toRef } from 'vue';

import TableFrame from '@/Components/Collection/TableFrame.vue';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Button } from '@/Components/ui/button';
import { controlCountClass, controlVariants } from '@/Components/ui/control';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/Components/ui/table';

import PermissionCell from './PermissionCell.vue';
import {
  ABILITIES,
  abilityLabel,
  permissionLabel,
  resourceIcon,
  resourceLabel,
} from './permissionLabels';
import type {
  CatalogResource,
  PermissionAbility,
  PermissionCatalog,
  PermissionScope,
} from './types';
import { usePermissionDraft } from './usePermissionDraft';

const props = defineProps<{
  catalog: PermissionCatalog;
  /** Catalog permissions the responsibility holds now. */
  granted: string[];
  readonly?: boolean;
  processing?: boolean;
}>();

const emit = defineEmits<{ save: [permissions: string[]] }>();

const draft = usePermissionDraft(toRef(props, 'granted'));
const search = ref('');
const onlyGranted = ref(props.granted.length > 0 && props.readonly);
const activeArea = ref<string | null>(null);

function clearFilters(): void {
  search.value = '';
  onlyGranted.value = false;
  activeArea.value = null;
}

const holdsAny = (resource: CatalogResource) =>
  draft.names.value.some((name) => name.startsWith(`${resource.key}.`));

const grantedResourceCount = computed(() => props.catalog.resources.filter(holdsAny).length);

const matches = (resource: CatalogResource) => {
  const query = search.value.trim().toLocaleLowerCase();

  return (
    (!query ||
      resourceLabel(resource.key, resource.model).toLocaleLowerCase().includes(query) ||
      resource.key.toLowerCase().includes(query)) &&
    (!onlyGranted.value || holdsAny(resource))
  );
};

const areaHasRows = (area: string) =>
  props.catalog.resources.some((resource) => resource.area === area);

const visibleAreas = computed(() =>
  props.catalog.areas
    .filter((area) => !activeArea.value || activeArea.value === area)
    .map((area) => ({
      key: area,
      resources: props.catalog.resources.filter(
        (resource) => resource.area === area && matches(resource),
      ),
    }))
    .filter((area) => area.resources.length > 0),
);

function retiredScopes(resource: string, ability: PermissionAbility): PermissionScope[] {
  const prefix = `${resource}.${ability}.`;

  return props.catalog.retired
    .filter((name) => name.startsWith(prefix))
    .map((name) => name.slice(prefix.length) as PermissionScope);
}

const isChanged = (resource: string, ability: PermissionAbility) =>
  [...draft.added.value, ...draft.removed.value].some((name) =>
    name.startsWith(`${resource}.${ability}.`),
  );

const changeSummary = computed(() =>
  $tChoice(
    'responsibilities.matrix.changes',
    draft.added.value.length + draft.removed.value.length,
    { added: draft.added.value.length, removed: draft.removed.value.length },
  ),
);

const changeDetail = computed(() =>
  [
    ...draft.added.value.map((name) => `+ ${permissionLabel(name)}`),
    ...draft.removed.value.map((name) => `− ${permissionLabel(name)}`),
  ].join(', '),
);

defineExpose({ draft });
</script>
