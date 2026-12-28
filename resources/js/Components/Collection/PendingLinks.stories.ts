import { Calendar, FileText, Users } from '@lucide/vue';
import { onMounted, onUnmounted, ref, type ConcreteComponent } from 'vue';

import preview from '#storybook/preview';
import { EntityLinkCard, NavigationTiles, SectionHeaderAction } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { phoneStory } from '@/mocks/phoneStory';
import { cn } from '@/Utils/Shadcn/utils';

import CollectionPrimaryCell from './CollectionPrimaryCell.vue';
import CollectionRow from './CollectionRow.vue';
import CollectionRowList from './CollectionRowList.vue';
import { ROW_LINK_CLASS, ROW_PADDING_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from './rowList';

/** Links whose page is still loading: the row stays tinted and a ring stands at its end. Click any link to preview the pending state. */
const meta = preview.meta({
  title: 'Admin UI/Lists and tables/Pending links',
  component: CollectionRowList as unknown as ConcreteComponent,
  subcomponents: { CollectionPrimaryCell, NavigationTiles, EntityLinkCard, SectionHeaderAction },
  globals: { surface: 'admin' },
  render: () => ({
    components: {
      Button,
      Calendar,
      CollectionPrimaryCell,
      CollectionRow,
      CollectionRowList,
      EntityLinkCard,
      NavigationTiles,
      SectionHeaderAction,
    },
    setup() {
      const root = ref<HTMLElement | null>(null);
      onMounted(() => {
        // Inertia marks the actual link, which is nested inside these components.
        for (const selector of ['[data-row="2"] a', '[data-tile="b"]']) {
          const pendingLink = root.value?.querySelector(selector);
          if (!pendingLink) {
            throw new Error(`Missing pending story link: ${selector}`);
          }
          pendingLink.setAttribute('data-loading', '');
        }
      });

      const timers = new Map<HTMLElement, ReturnType<typeof setTimeout>>();

      function onLinkClick(event: MouseEvent): void {
        const link = (event.target as Element | null)?.closest<HTMLAnchorElement>('a');
        if (!link) return;
        event.preventDefault();
        const existing = timers.get(link);
        if (existing) clearTimeout(existing);
        link.setAttribute('data-loading', '');
        timers.set(
          link,
          setTimeout(() => {
            link.removeAttribute('data-loading');
            timers.delete(link);
          }, 2000),
        );
      }

      onUnmounted(() => {
        timers.forEach((timer) => clearTimeout(timer));
        timers.clear();
      });

      return {
        root,
        cn,
        onLinkClick,
        ROW_LINK_CLASS,
        ROW_PADDING_CLASS,
        ROW_SUB_CLASS,
        ROW_TITLE_CLASS,
        Users,
        rows: [
          { id: 1, title: 'Ramybės būsena' },
          { id: 2, title: 'Atidaroma', pending: '' },
        ],
        actions: [
          { key: 'open', label: 'Atidaryti', role: 'open', primary: true },
          { key: 'edit', label: 'Redaguoti' },
        ],
        tiles: [
          { key: 'a', href: '#', label: 'Naujienos', icon: FileText },
          { key: 'b', href: '#', label: 'Kalendorius', icon: Calendar },
        ],
      };
    },
    template: `
      <div ref="root" class="flex max-w-3xl flex-col gap-8 bg-background p-6 text-foreground" @click="onLinkClick">
        <CollectionRowList :items="rows" frame="box">
          <template #default="{ item }">
            <a href="#" :class="cn(ROW_LINK_CLASS, 'items-center')" :data-loading="item.pending">
              <span :class="[ROW_TITLE_CLASS, 'min-w-0 flex-1 truncate']">{{ item.title }}</span>
              <time :class="ROW_SUB_CLASS">vakar</time>
            </a>
          </template>
        </CollectionRowList>
        <CollectionRowList :items="rows" frame="box">
          <template #default="{ item }">
            <CollectionRow :actions :class="ROW_PADDING_CLASS">
              <CollectionPrimaryCell :title="item.title" href="#" sub="VU SA" :data-row="item.id" />
            </CollectionRow>
          </template>
        </CollectionRowList>
        <NavigationTiles :items="tiles" :columns="2" />
        <EntityLinkCard href="#" title="Senato posėdis" subtitle="VU Senatas" :icon="Users" data-loading />
        <div class="flex items-center gap-6">
          <SectionHeaderAction label="Visi posėdžiai" href="#" trailing-chevron data-loading />
          <Button as-child variant="brand"><a href="#" data-loading><Calendar />Naujas posėdis</a></Button>
        </div>
      </div>
    `,
  }),
});

export default meta;

export const Pending = meta.story();
export const PendingDarkCheck = Pending.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
export const Phone = Pending.extend({ ...phoneStory, tags: ['variant'] });
