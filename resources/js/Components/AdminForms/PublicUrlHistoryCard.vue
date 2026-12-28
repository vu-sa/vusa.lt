<template>
  <div v-if="props.urls.length" class="mt-1">
    <FieldHistoryDisclosure :label="$t('Ankstesni vieši adresai')" :count="props.urls.length">
      <li
        v-for="row in props.urls"
        :key="row.id ?? row.url"
        class="flex items-center justify-between gap-3 px-3 py-2 text-xs"
      >
        <div class="flex min-w-0 items-center gap-2">
          <Badge variant="outline">
            {{ row.locale.toUpperCase() }}
          </Badge>
          <a
            v-if="!linksInactive"
            :href="row.url"
            target="_blank"
            rel="noopener noreferrer"
            class="truncate font-mono text-muted-foreground hover:text-foreground hover:underline"
          >
            {{ row.url }}
          </a>
          <span v-else class="truncate font-mono text-muted-foreground">{{ row.url }}</span>
        </div>
        <Button
          v-if="row.id"
          type="button"
          variant="ghost"
          size="icon"
          class="shrink-0 text-muted-foreground hover:text-destructive"
          :aria-label="$t('common.delete')"
          data-testid="delete-public-url"
          @click="confirmDelete(props.destroyRoute(row.id))"
        >
          <Trash2 class="size-3.5" />
        </Button>
        <span v-else class="shrink-0 text-xs text-muted-foreground italic">
          {{ $t('Pasenusi nuoroda') }}
        </span>
      </li>
    </FieldHistoryDisclosure>

    <ConfirmDialog
      v-model:open="isOpen"
      :title="$t('Ištrinti šį adresą?')"
      :description="
        $t(
          'Šis adresas nustos veikti ir nukreipti į dabartinį puslapį. Šio veiksmo negalima atšaukti.',
        )
      "
      :confirm-label="$t('common.delete')"
      destructive
      @confirm="executeDelete"
    />
  </div>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import { ConfirmDialog, FieldHistoryDisclosure } from '@/Components/Patterns';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';

export interface PublicUrlRow {
  id?: number;
  url: string;
  locale: string;
  created_at?: string;
}

const props = defineProps<{
  linksInactive?: boolean;
  /** Only retired permalinks are stored; the live URL is computed. */
  urls: PublicUrlRow[];
  /** Builds the destroy route for a given row id — kept caller-supplied so this stays entity-agnostic. */
  destroyRoute: (id: number) => string;
}>();

const isOpen = ref(false);
const targetDestroyUrl = ref<string | null>(null);

const confirmDelete = (url: string) => {
  targetDestroyUrl.value = url;
  isOpen.value = true;
};

const executeDelete = () => {
  if (targetDestroyUrl.value) {
    router.delete(targetDestroyUrl.value, {
      preserveScroll: true,
    });
    isOpen.value = false;
    targetDestroyUrl.value = null;
  }
};
</script>
