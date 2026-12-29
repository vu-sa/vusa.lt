import { router, usePage } from '@inertiajs/vue3';
import { Bell, Play, Plus, Radio, Settings, ShieldCheck } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, type Component } from 'vue';

import { useActionWindow, type OpenOptions } from '@/Composables/useActionWindow';
import { sectionHref, useAdminNavigation } from '@/Composables/useAdminNavigation';
import { useStartFm } from '@/Composables/useStartFm';
import { sectionFamily, sectionIcon } from '@/Constants/adminSections';
import { getEntityTypeDefinition, type EntityCategory } from '@/Constants/entityTypes';
import type { PageProps } from '@/Types/index';

type NavigationCatalog = NonNullable<PageProps['adminNavigation']>;
type WorkspaceAction = NavigationCatalog['workspaces'][number]['createActions'][number];
type CatalogCommand = Omit<WorkspaceAction, 'target'> & {
  target: WorkspaceAction['target'] & { routeParams?: Record<string, string> };
  workspaceKey: string;
  workspaceLabel: string;
  createsRecord: boolean;
};
type PalettePageProps = PageProps & {
  adminNavigation: (NavigationCatalog & { commandActions?: CatalogCommand[] }) | null;
};

export type ActionCategory = 'navigation' | 'create' | 'action';

export interface CommandAction {
  id: string;
  label: string;
  keywords: string[];
  icon: Component;
  family?: EntityCategory;
  category: ActionCategory;
  action: () => void;
  shortcut?: string;
  /** The catalog workspace this entry lives in: its secondary label, and what ranks it first. */
  workspaceKey?: string;
  workspaceLabel?: string;
  /** Present on catalog sections, which can be pinned. */
  page?: { routeName: string; href: string; title: string };
}

/** Catalog `screen` targets are ActionWindow screens; each one is the first screen of a flow. */
export const flowForScreen: Record<string, OpenOptions['flow']> = {
  'meeting.institution': 'meeting.create',
  'checkin.institution': 'check-in',
  'meeting.pick': 'meeting.complete',
  'activity.campaign': 'activity.request',
};

export function useCommandActions() {
  const { workspaces, activeWorkspace } = useAdminNavigation();
  const page = usePage<PalettePageProps>();
  const actionWindow = useActionWindow();
  const startFm = useStartFm();

  const actions = computed<CommandAction[]>(() => {
    // A page listed in two workspaces (Institucijos, Dokumentai) is offered once, from the open one if it is there.
    const listedIn = new Map<string, string>();
    const borrowed = new Set<string>();
    for (const workspace of workspaces.value) {
      for (const section of workspace.sections) {
        const listed = listedIn.get(sectionHref(section));
        if (
          !listed ||
          workspace.key === activeWorkspace.value?.key ||
          (borrowed.has(sectionHref(section)) && listed !== activeWorkspace.value?.key)
        ) {
          listedIn.set(sectionHref(section), workspace.key);
          if (section.borrowed) borrowed.add(sectionHref(section));
          else borrowed.delete(sectionHref(section));
        }
      }
    }

    const navigation = workspaces.value.flatMap((workspace) =>
      workspace.sections
        .filter((section) => listedIn.get(sectionHref(section)) === workspace.key)
        .map((section): CommandAction => {
          const href = sectionHref(section);
          const label = $t(section.label);
          // Pins are stored by path (that is what visit tracking records), so pin by the relative URL.
          const pinHref = route(section.routeName, section.routeParams, false);

          return {
            id: `nav-${workspace.key}-${section.key}`,
            label,
            keywords: [section.key, section.routeName],
            icon: sectionIcon(section),
            family: sectionFamily(section),
            category: 'navigation',
            action: () => router.visit(href),
            workspaceKey: workspace.key,
            workspaceLabel: $t(workspace.label),
            page: { routeName: section.routeName, href: pinHref, title: label },
          };
        }),
    );

    const catalogActions = (page.props.adminNavigation?.commandActions ?? []).map(
      (action): CommandAction => ({
        id: `create-${action.key}`,
        label: $t(action.label),
        keywords: [
          action.key,
          action.target.kind === 'route' ? action.target.routeName : action.target.screen,
        ],
        icon: action.createsRecord
          ? Plus
          : (action.entityType && getEntityTypeDefinition(action.entityType)?.icon) || Play,
        family: getEntityTypeDefinition(action.entityType ?? '')?.category,
        category: action.createsRecord ? 'create' : 'action',
        action: () => {
          if (action.target.kind === 'route') {
            router.visit(route(action.target.routeName, action.target.routeParams));
          } else {
            actionWindow.open({ flow: flowForScreen[action.target.screen] });
          }
        },
        workspaceKey: action.workspaceKey,
        workspaceLabel: $t(action.workspaceLabel),
      }),
    );

    return [
      ...navigation,
      ...catalogActions,
      {
        id: 'nav-profile',
        label: $t('Profilis'),
        keywords: ['profile', 'profilis'],
        icon: Settings,
        category: 'navigation',
        action: () => router.visit(route('profile')),
      },
      {
        id: 'nav-roles',
        label: $t('shell.account.roles'),
        keywords: ['roles', 'duties', 'permissions', 'roles ir pareigybes', 'teises'],
        icon: ShieldCheck,
        category: 'navigation',
        action: () => router.visit(route('profile.roles')),
      },
      {
        id: 'nav-profile-notifications',
        label: $t('shell.account.notifications'),
        keywords: ['notifications', 'pranesimai', 'nustatymai'],
        icon: Bell,
        category: 'navigation',
        action: () => router.visit(route('profile.notifications')),
      },
      {
        id: 'action-start-fm',
        label: $t('Klausyti START FM'),
        keywords: ['start fm', 'radijas', 'radio'],
        icon: Radio,
        category: 'action',
        action: startFm.open,
      },
    ];
  });

  /** Entries in the workspace the user is standing in come first; order is otherwise the catalog's. */
  const rankByWorkspace = <T extends { workspaceKey?: string }>(items: T[]): T[] => {
    const current = activeWorkspace.value?.key;

    return [...items].sort(
      (a, b) => Number(b.workspaceKey === current) - Number(a.workspaceKey === current),
    );
  };

  const filterActions = (query: string): CommandAction[] => {
    const normalized = query.trim().toLowerCase();
    const creating = ['nauj', 'naujas', 'nauja', 'sukurti', 'kurti', 'new', 'create'].includes(
      normalized,
    );
    const matching = normalized
      ? actions.value.filter(
          (action) =>
            (creating && action.category === 'create') ||
            [action.label, action.workspaceLabel ?? '', ...action.keywords].some((value) =>
              value.toLowerCase().includes(normalized),
            ),
        )
      : actions.value;

    return rankByWorkspace(matching);
  };

  return { actions, filterActions, rankByWorkspace, activeWorkspace };
}
