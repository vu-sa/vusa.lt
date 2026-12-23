import { trans as $t } from 'laravel-vue-i18n';
import type { Component } from 'vue';
import { Bell, BookA, BookOpen, BookOpenCheck, ChartNoAxesCombined, ChartNoAxesColumn, FileStack, Folder, Inbox, LayoutDashboard, ListTree, Mail, MailOpen, MailQuestion, MessagesSquare, PanelTop, Route, Settings2, Shapes, ShieldCheck, Tags, UserRoundPen, Waypoints } from '@lucide/vue';

import type { NavigationTileItem } from '@/Components/Patterns/NavigationTiles.vue';
import { sectionHref, type AdminMenuItem, type AdminSection } from '@/Composables/useAdminNavigation';
import { FAMILY, familyColor, getEntityTypeDefinition, type EntityCategory } from '@/Constants/entityTypes';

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

/** Pages that share a record type with their neighbour in the same entry. */
const ownIcons: Record<string, Component> = {
  institucijos_grafas: Waypoints,
  pareigybiu_atnaujinimas: UserRoundPen,
};

export const sectionIcon = (section: AdminSection): Component =>
  ownIcons[section.key] ?? getEntityTypeDefinition(section.entityType ?? '')?.icon ?? sectionIcons[section.key] ?? FileStack;

/** Pages without a record type that still belong to a family; overviews, statistics and settings stay grey. */
const sectionFamilies: Record<string, EntityCategory> = {
  kelias: FAMILY.tasks,
  wiki: FAMILY.tasks,
  wiki_mine: FAMILY.tasks,
  rodykle: FAMILY.tasks,
  wiki_graph: FAMILY.tasks,
  atsakomybes: FAMILY.people,
  veiklos_uzklausos: FAMILY.messages,
  mano_uzklausos: FAMILY.messages,
  pagalbos_uzklausos: FAMILY.messages,
  laisku_eile: FAMILY.messages,
  laisku_perziura: FAMILY.messages,
  problemu_kategorijos: FAMILY.representation,
  kategorijos: FAMILY.reservations,
  failai: FAMILY.documents,
};

export const sectionFamily = (section: AdminSection): EntityCategory | undefined =>
  getEntityTypeDefinition(section.entityType ?? '')?.category ?? sectionFamilies[section.key];

export const sectionColor = (section: AdminSection): string => {
  const family = sectionFamily(section);

  return family ? familyColor(family) : 'var(--muted-foreground)';
};

/** Entries whose first page would misrepresent the rest. */
const menuIcons: Record<string, Component> = {
  uzklausos: Inbox,
  stebesena: ChartNoAxesColumn,
  meniu_ir_nuorodos: PanelTop,
};

export const menuItemIcon = (item: AdminMenuItem): Component => menuIcons[item.key] ?? sectionIcon(item.pages[0]!);

export const menuItemColor = (item: AdminMenuItem): string => sectionColor(item.pages[0]!);

export const sectionTile = (section: AdminSection): NavigationTileItem => ({
  key: section.key,
  href: sectionHref(section),
  label: $t(section.label),
  description: section.description ? $t(section.description) : null,
  icon: sectionIcon(section),
});
