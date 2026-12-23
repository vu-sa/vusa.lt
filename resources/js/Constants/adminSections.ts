import { trans as $t } from 'laravel-vue-i18n';
import type { Component } from 'vue';
import { Bell, BookA, BookOpen, BookOpenCheck, ChartNoAxesCombined, ChartNoAxesColumn, FileStack, Folder, Inbox, LayoutDashboard, ListTree, Mail, MailOpen, MailQuestion, MessagesSquare, PanelTop, Route, Settings2, Shapes, ShieldCheck, Tags, Waypoints } from '@lucide/vue';

import type { NavigationTileItem } from '@/Components/Patterns/NavigationTiles.vue';
import { sectionHref, type AdminMenuItem, type AdminSection } from '@/Composables/useAdminNavigation';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';

const sectionIcons: Record<string, Component> = {
  apzvalga: LayoutDashboard,
  kelias: Route,
  wiki: BookOpen,
  wiki_graph: Waypoints,
  wiki_mine: BookOpenCheck,
  rodykle: BookA,
  padaliniu_apzvalga: ChartNoAxesColumn,
  pranesimai: Bell,
  atsakomybes: ShieldCheck,
  veiklos_uzklausos: MailQuestion,
  mano_uzklausos: MessagesSquare,
  kategorijos: Tags,
  problemu_kategorijos: Tags,
  tipai: Shapes,
  failai: Folder,
  nustatymai: Settings2,
  sistemos_busena: ChartNoAxesCombined,
  laisku_eile: Mail,
  laisku_perziura: MailOpen,
  pagalbos_uzklausos: ListTree,
};

export const sectionIcon = (section: AdminSection): Component =>
  getEntityTypeDefinition(section.entityType ?? '')?.icon ?? sectionIcons[section.key] ?? FileStack;

/** Entries whose first page would misrepresent the rest. */
const menuIcons: Record<string, Component> = {
  uzklausos: Inbox,
  stebesena: ChartNoAxesColumn,
  meniu_ir_nuorodos: PanelTop,
};

export const menuItemIcon = (item: AdminMenuItem): Component => menuIcons[item.key] ?? sectionIcon(item.pages[0]!);

/** The colour its records carry elsewhere; entries without a record type stay muted. */
export const menuItemColor = (item: AdminMenuItem): string => {
  const category = getEntityTypeDefinition(item.pages[0]?.entityType ?? '')?.category;

  return category ? `var(--cat-${category})` : 'var(--muted-foreground)';
};

export const sectionTile = (section: AdminSection): NavigationTileItem => ({
  key: section.key,
  href: sectionHref(section),
  label: $t(section.label),
  description: section.description ? $t(section.description) : null,
  icon: sectionIcon(section),
});
