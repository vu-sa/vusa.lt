<template>
  <StatisticsPanel ref="panel" :title :icon :summary :footnote>
    <template #actions>
      <div class="flex max-w-full min-w-0 items-center gap-2" data-export="hide">
        <slot name="actions" :view="current" />
        <div class="min-w-0 overflow-x-auto [scrollbar-width:none]">
          <StatisticsModeSwitch :options :label="$t('charts.view_of', { title })" @toggle="current = $event" />
        </div>
        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button class="shrink-0 pointer-coarse:size-11" variant="ghost" size="icon" :aria-label="$t('charts.download_of', { title })">
              <Download class="size-4" aria-hidden="true" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end">
            <DropdownMenuItem @select="savePicture">
              <ImageIcon class="size-4" aria-hidden="true" /> {{ $t('charts.picture') }}
            </DropdownMenuItem>
            <DropdownMenuItem @select="saveFile(tableToCsv(table), `${title}.csv`)">
              <Table2 class="size-4" aria-hidden="true" /> {{ $t('charts.table_file') }}
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    </template>

    <div class="flex min-w-0 flex-col gap-4">
      <div v-if="current === 'table'" class="overflow-x-auto" tabindex="0" role="region" :aria-label="title">
        <table class="w-full text-sm tabular-nums">
          <thead>
            <tr class="border-b border-border text-left text-xs text-muted-foreground">
              <th v-for="(column, index) in table[0]" :key="index" scope="col" class="py-2 pr-4 font-medium">
                {{ column }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, line) in table.slice(1)" :key="line" class="border-b border-border/60">
              <td v-for="(cell, index) in row" :key="index" class="py-1.5 pr-4">
                {{ cell }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <slot v-else :view="current" />
    </div>

    <template v-if="$slots.footer" #footer>
      <slot name="footer" />
    </template>
  </StatisticsPanel>
</template>

<script setup lang="ts">
import { Download, Image as ImageIcon, Table2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch, type Component, type ComponentPublicInstance } from 'vue';
import { toast } from 'vue-sonner';

import { Button } from '@/Components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';

import { chartToPng, saveFile, tableToCsv, type ChartTable } from './charts/exportChart';
import StatisticsModeSwitch from './StatisticsModeSwitch.vue';
import StatisticsPanel from './StatisticsPanel.vue';

/** One question, several ways to look at it. The first view is the default and the table is always the last. */
const props = defineProps<{
  title: string;
  views: Array<{ id: string; label: string }>;
  /** The same numbers as the charts, headings first: shown as a view and saved as CSV. */
  table: ChartTable;
  icon?: Component;
  summary?: string;
  footnote?: string;
}>();

const panel = ref<ComponentPublicInstance>();
const current = ref(props.views[0]?.id ?? 'table');
watch(() => props.views, (views) => {
  if (current.value !== 'table' && !views.some(view => view.id === current.value)) {
    current.value = views[0]?.id ?? 'table';
  }
});
const options = computed(() => [...props.views, { id: 'table', label: $t('charts.table') }].map(view => ({ ...view, active: view.id === current.value })));

async function savePicture(): Promise<void> {
  try {
    saveFile(await chartToPng(panel.value!.$el as HTMLElement), `${props.title}.png`);
  }
  catch {
    toast.error($t('charts.picture_failed'));
  }
}
</script>
