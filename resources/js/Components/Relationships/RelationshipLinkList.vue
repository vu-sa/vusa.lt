<template>
  <OverviewSection
    variant="home"
    content-ruled
    :title
    :icon="Link2"
    :count="links.length"
    data-slot="relationship-link-list"
  >
    <template v-if="canManage && links.length" #actions>
      <Button
        size="sm"
        variant="outline"
        voice="sentence"
        class="u-touch"
        data-testid="relationship-link-add"
        @click="openCreate"
      >
        <Plus class="size-4" aria-hidden="true" />
        {{ entityText('add', 'relationship') }}
      </Button>
    </template>

    <p v-if="links.length" class="text-xs text-muted-foreground">
      {{ description }}
    </p>
    <CollectionRowList
      v-if="links.length"
      :items="links"
      :item-key="(link) => link.id"
      frame="panel"
    >
      <template #default="{ item: link }">
        <CollectionRow :class="ROW_PADDING_CLASS" data-testid="relationship-link-row">
          <div class="flex min-h-8 flex-wrap items-center gap-3">
            <component
              :is="
                link.mutual
                  ? ArrowLeftRight
                  : link.direction === 'outgoing'
                    ? ArrowRight
                    : ArrowLeft
              "
              class="size-4 shrink-0 text-muted-foreground"
              :aria-label="directionLabel(link)"
            />
            <span class="min-w-0 flex-1">
              <InstitutionName
                v-if="subject === 'institution'"
                :name="otherName(link)"
                :archived="link.other.is_active === false"
                :href="otherHref(link)"
                class="text-sm font-medium text-foreground"
              />
              <Link
                v-else
                :href="otherHref(link)"
                class="block truncate text-sm font-medium text-foreground hover:underline"
              >
                {{ otherName(link) }}
              </Link>
              <span class="block text-xs text-muted-foreground">
                {{ link.kind_label }} · {{ directionLabel(link)
                }}<template v-if="link.scope && link.scope !== InstitutionTypeLinkScope.SameTenant">
                  · {{ link.scope_label }}</template
                >
              </span>
            </span>
            <template v-if="canManage">
              <Button
                variant="ghost"
                size="sm"
                voice="sentence"
                data-testid="relationship-link-edit"
                @click="openEdit(link)"
              >
                {{ $t('common.edit') }}
              </Button>
              <Button
                variant="ghost"
                size="sm"
                voice="sentence"
                data-testid="relationship-link-remove"
                @click="removeTarget = link"
              >
                {{ $t('common.remove') }}
              </Button>
            </template>
          </div>
        </CollectionRow>
      </template>
    </CollectionRowList>
    <EmptyState v-else :icon="Link2" :title="entityText('none', 'relationship')" :description>
      <template v-if="canManage" #action>
        <Button variant="brand" data-testid="relationship-link-add" @click="openCreate">
          <Plus class="size-4" aria-hidden="true" />
          {{ entityText('add', 'relationship') }}
        </Button>
      </template>
    </EmptyState>
  </OverviewSection>

  <RelationshipLinkSheet
    v-if="canManage"
    v-model:open="sheetOpen"
    :subject
    :record-id
    :record-name
    :link="editing"
    :kinds
    :pass-templates
    :type-options
  />

  <ConfirmDialog
    :open="removeTarget !== null"
    :title="`${entityText('remove', 'relationship')}?`"
    :description="$t('Susietų institucijų nariai gali nebematyti vieni kitų posėdžių.')"
    :confirm-label="$t('common.remove')"
    destructive
    @update:open="
      (value) => {
        if (!value) removeTarget = null;
      }
    "
    @confirm="remove"
  />
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, ArrowLeftRight, ArrowRight, Link2, Plus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import { ConfirmDialog, EmptyState, OverviewSection } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { InstitutionTypeLinkScope } from '@/Types/enums';
import { entityText } from '@/Utils/entityText';

import RelationshipLinkSheet from './RelationshipLinkSheet.vue';
import type {
  PassTemplateOption,
  RelationKindOption,
  RelationshipLinkRow,
  RelationshipSubject,
  RelationshipTypeOption,
} from './types';

const props = defineProps<{
  subject: RelationshipSubject;
  recordId: string;
  recordName: string;
  links: RelationshipLinkRow[];
  canManage: boolean;
  kinds: RelationKindOption[];
  passTemplates?: PassTemplateOption[];
  typeOptions?: RelationshipTypeOption[];
}>();

const title = computed(() =>
  props.subject === 'institution' ? $t('Tiesioginiai ryšiai') : $t('Tipų ryšiai'),
);
const description = computed(() =>
  props.subject === 'institution'
    ? $t('Ryšys leidžia vienos institucijos nariams matyti kitos posėdžius ir darbotvarkes.')
    : $t(
        'Tipų ryšys galioja visoms šių tipų institucijoms: padalinio viduje, tarp Centrinio biuro ir padalinių arba tarp visų padalinių.',
      ),
);

const sheetOpen = ref(false);
const editing = ref<RelationshipLinkRow | null>(null);
const removeTarget = ref<RelationshipLinkRow | null>(null);

function otherName(link: RelationshipLinkRow): string | null {
  return props.subject === 'type' && link.other.id === props.recordId
    ? $t('To paties tipo institucijos')
    : link.other.name;
}

function otherHref(link: RelationshipLinkRow): string {
  return props.subject === 'institution'
    ? route('institutions.show', link.other.id)
    : route('institutionTypes.show', link.other.id);
}

function directionLabel(link: RelationshipLinkRow): string {
  if (link.mutual) {
    return $t('Mato vieni kitus');
  }

  return link.direction === 'outgoing' ? $t('Ši mato kitą') : $t('Kita mato šią');
}

function openCreate(): void {
  editing.value = null;
  sheetOpen.value = true;
}

function openEdit(link: RelationshipLinkRow): void {
  editing.value = link;
  sheetOpen.value = true;
}

function remove(): void {
  const link = removeTarget.value;

  if (!link) {
    return;
  }

  router.delete(
    route(
      props.subject === 'institution' ? 'institutionLinks.destroy' : 'institutionTypeLinks.destroy',
      link.id,
    ),
    {
      preserveScroll: true,
      onFinish: () => {
        removeTarget.value = null;
      },
    },
  );
}
</script>
