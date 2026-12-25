<template>
  <component
    :is="spotlight ? SpotlightPopover : 'span'"
    v-if="actions.length"
    v-bind="spotlight ? { title: menuLabel, description: $t('Kiti eilutės veiksmai yra šiame meniu.'), isDismissed: featureSpotlight.isDismissed.value } : {}"
    class="inline-flex shrink-0"
    data-slot="record-action-menu"
    @dismiss="dismissSpotlight"
  >
    <DropdownMenu @update:open="open => open && dismissSpotlight()">
      <DropdownMenuTrigger as-child>
        <Button
          variant="outline" size="icon" voice="sentence"
          :class="['hidden pointer-coarse:size-11 md:inline-flex', triggerSize === 'default' && 'size-11', triggerSize === 'row' && 'size-8']"
          :aria-label="menuLabel" :title="menuLabel" data-testid="record-overflow-trigger"
        >
          <MoreHorizontal class="size-4" aria-hidden="true" />
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end">
        <template v-for="(action, index) in sortedActions" :key="action.key">
          <DropdownMenuSeparator v-if="startsDangerous(index)" />
          <DropdownMenuItem
            :data-action="action.key"
            :disabled="action.disabled || action.loading"
            :aria-busy="action.loading || undefined"
            :aria-disabled="action.disabled || action.loading || undefined"
            :class="['pointer-coarse:min-h-11', action.destructive && 'text-destructive focus:text-destructive', (action.disabled || action.loading) && 'pointer-events-none opacity-50']"
            :as-child="Boolean(action.href)"
            @select="!action.href && select(action)"
          >
            <component
              :is="action.href ? (action.external || action.plain ? 'a' : Link) : 'span'"
              :href="safeHref(action.href)"
              :aria-disabled="action.disabled || action.loading || undefined"
              :tabindex="action.disabled || action.loading ? -1 : undefined"
              :target="action.external ? '_blank' : undefined"
              :rel="action.external ? 'noopener noreferrer' : undefined"
              class="flex items-center gap-2"
              @click="event => guardLink(action, event)"
            >
              <component :is="action.icon" v-if="action.icon" :class="['size-4', action.loading && 'animate-spin']" aria-hidden="true" />
              {{ action.label }}
            </component>
          </DropdownMenuItem>
        </template>
      </DropdownMenuContent>
    </DropdownMenu>
    <Sheet v-model:open="sheetOpen" @update:open="open => open && dismissSpotlight()">
      <SheetTrigger as-child>
        <Button
          variant="outline" size="icon" voice="sentence"
          :class="['pointer-coarse:size-11 md:hidden', triggerSize === 'default' && 'size-11', triggerSize === 'row' && 'size-8']"
          :aria-label="menuLabel" :title="menuLabel" data-testid="record-overflow-sheet-trigger"
        >
          <MoreHorizontal class="size-4" aria-hidden="true" />
        </Button>
      </SheetTrigger>
      <SheetContent side="bottom" class="max-h-[85vh] overflow-y-auto">
        <SheetHeader><SheetTitle>{{ menuLabel }}</SheetTitle></SheetHeader>
        <div class="grid px-4 pb-6">
          <template v-for="(action, index) in sortedActions" :key="action.key">
            <div v-if="startsDangerous(index)" class="my-2 border-t border-border" role="separator" />
            <Button
              :data-action="action.key" variant="ghost" voice="sentence"
              :as-child="Boolean(action.href)"
              :disabled="action.disabled || action.loading"
              :aria-busy="action.loading || undefined"
              :aria-disabled="action.disabled || action.loading || undefined"
              :class="['min-h-11 justify-start', action.destructive && 'text-destructive', (action.disabled || action.loading) && 'pointer-events-none opacity-50']"
              @click="select(action)"
            >
              <component
                :is="action.href ? (action.external || action.plain ? 'a' : Link) : 'span'"
                :href="safeHref(action.href)"
                :aria-disabled="action.disabled || action.loading || undefined"
                :tabindex="action.disabled || action.loading ? -1 : undefined"
                :target="action.external ? '_blank' : undefined"
                :rel="action.external ? 'noopener noreferrer' : undefined"
                class="flex items-center gap-2"
                @click="event => guardLink(action, event)"
              >
                <component :is="action.icon" v-if="action.icon" :class="['size-4', action.loading && 'animate-spin']" aria-hidden="true" />
                {{ action.label }}
              </component>
            </Button>
          </template>
        </div>
      </SheetContent>
    </Sheet>
  </component>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { MoreHorizontal } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import { useShareLink } from '@/Composables/useShareLink';
import { Button } from '@/Components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';
import { Sheet, SheetContent, SheetHeader, SheetTitle, SheetTrigger } from '@/Components/ui/sheet';
import { resolveActionGroup, type AdminRecordAction, type AdminRecordActionGroup } from '@/Types/AdminRecordAction';
import { safeHref } from '@/Utils/safeHref';

const props = defineProps<{ actions: AdminRecordAction[]; triggerSize?: 'compact' | 'default' | 'row'; label?: string; spotlight?: boolean }>();
const emit = defineEmits<{ select: [key: string]; navigate: [key: string] }>();
const sheetOpen = ref(false);
const featureSpotlight = useFeatureSpotlight('collection-row-actions-v1');
function dismissSpotlight(): void {
  if (props.spotlight) void featureSpotlight.dismiss();
}
const menuLabel = computed(() => props.label ?? $t('Daugiau veiksmų'));
const groups: AdminRecordActionGroup[] = ['edit', 'work', 'view', 'personal', 'change', 'delete'];
const sortedActions = computed(() => [...props.actions].sort((a, b) =>
  groups.indexOf(resolveActionGroup(a)) - groups.indexOf(resolveActionGroup(b))));
const isDangerous = (action: AdminRecordAction) => ['change', 'delete'].includes(resolveActionGroup(action));
const startsDangerous = (index: number) => index > 0
  && isDangerous(sortedActions.value[index]!) && !isDangerous(sortedActions.value[index - 1]!);
const { copy } = useShareLink();

function guardLink(action: AdminRecordAction, event: MouseEvent): void {
  if (action.disabled || action.loading) {
    event.preventDefault();
    event.stopPropagation();
  }
  else if (action.href) emit('navigate', action.key);
}

function select(action: AdminRecordAction): void {
  if (action.disabled || action.loading) return;
  sheetOpen.value = false;
  if (action.clipboard) {
    const { text, success, error } = action.clipboard;
    void copy(text, success, error);
  }
  else if (!action.href) emit('select', action.key);
}
</script>
