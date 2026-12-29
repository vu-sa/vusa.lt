import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import type { PageProps } from '@/Types/index';

type Catalog = NonNullable<PageProps['adminNavigation']>;
export type AdminWorkspace = Catalog['workspaces'][number];
export type AdminSection = AdminWorkspace['sections'][number];
export type AdminMenuItem = Omit<AdminWorkspace['menu'][number], 'sections'> & {
  /** Never empty; the entry opens the first one. */
  pages: AdminSection[];
};

export interface ActiveNavigation {
  workspace: AdminWorkspace | undefined;
  section: AdminSection | undefined;
}

export const SHELL_PREFETCH_CACHE_FOR: [string, string] = ['15s', '1m'];

export const sectionHref = (section: AdminSection): string =>
  route(section.routeName, Array.isArray(section.routeParams) ? undefined : section.routeParams);

/** What every shell menu lists, so the tabs, the picker and the phone menus cannot disagree. */
export const menuItems = (workspace: AdminWorkspace): AdminMenuItem[] =>
  workspace.menu.map(({ sections, ...item }) => ({
    ...item,
    pages: workspace.sections
      .filter((section) => sections.includes(section.key))
      .sort((a, b) => sections.indexOf(a.key) - sections.indexOf(b.key)),
  }));

export const menuItemHref = (item: AdminMenuItem): string => sectionHref(item.pages[0]!);

export const holdsSection = (item: AdminMenuItem, section: AdminSection | undefined): boolean =>
  item.pages.some((page) => page.key === section?.key);

/** The pages to list under an entry's own row, which already stands for a first page of the same name. */
export const innerPages = (item: AdminMenuItem): AdminSection[] =>
  item.pages[0]?.label === item.label ? item.pages.slice(1) : item.pages;

/** Where a workspace opens: its first section, which is always its overview. */
export const workspaceHref = (workspace: AdminWorkspace): string | undefined =>
  workspace.sections[0] ? sectionHref(workspace.sections[0]) : undefined;

const escapeRegExp = (value: string): string => value.replace(/[.+?^$()|{}[\]\\]/g, '\\$&');

const patternMatches = (pattern: string, routeName: string): boolean =>
  new RegExp(`^${pattern.split('*').map(escapeRegExp).join('.*')}$`).test(routeName);

/**
 * Which workspace and section a route belongs to, so a record page keeps its tab lit. A section
 * carrying `routeParams` claims a route only when every param agrees (that is what tells the
 * registration forms from Formos on `forms.show`), and an exact route name beats a wildcard.
 * Mirrors `catalogCandidates()` in AdminNavigationCatalogTest. A section listed in two
 * workspaces (Dokumentai) resolves to `preferredWorkspaceKey` on a tie, so it never jumps, and
 * otherwise to the workspace that did not borrow it.
 */
export function resolveActive(
  workspaces: AdminWorkspace[],
  routeName: string | undefined,
  params: Record<string, unknown> = {},
  preferredWorkspaceKey?: string,
): ActiveNavigation {
  if (!routeName) {
    return { workspace: undefined, section: undefined };
  }

  const candidates = workspaces.flatMap((workspace) =>
    workspace.sections.flatMap((section) => {
      const pattern = (section.matches ?? []).find((candidate) =>
        patternMatches(candidate, routeName),
      );
      const paramsAgree = Object.entries(section.routeParams).every(
        ([key, value]) => String(params[key] ?? '') === String(value),
      );

      return pattern !== undefined && paramsAgree
        ? [
            {
              workspace,
              section,
              withParams: Object.keys(section.routeParams).length > 0,
              exact: pattern === routeName,
            },
          ]
        : [];
    }),
  );

  const best = candidates.reduce<(typeof candidates)[number] | undefined>((winner, candidate) => {
    if (!winner) {
      return candidate;
    }

    const rank = (item: typeof candidate) =>
      Number(item.withParams) * 4 +
      Number(item.exact) * 2 +
      Number(item.workspace.key === preferredWorkspaceKey) -
      Number(item.section.borrowed ?? false) / 2;

    return rank(candidate) > rank(winner) ? candidate : winner;
  }, undefined);

  return { workspace: best?.workspace, section: best?.section };
}

// Pages outside every section (profile, Visi skyriai) keep the last workspace instead of
// snapping back to Pradžia mid-task.
const lastWorkspaceKey = ref<string>();

function currentRoute(): { name: string | undefined; params: Record<string, unknown> } {
  try {
    const current = route();

    return { name: current.current(), params: current.params ?? {} };
  } catch {
    return { name: undefined, params: {} };
  }
}

export function useAdminNavigation() {
  const page = usePage<PageProps>();
  const workspaces = computed(() => page.props.adminNavigation?.workspaces ?? []);
  const sections = computed(() => workspaces.value.flatMap((workspace) => workspace.sections));

  const sectionForRoute = (routeName: string): AdminSection | undefined =>
    sections.value.find((section) => section.routeName === routeName);
  const hasCollectionAction = (routeName: string, key: string): boolean =>
    sectionForRoute(routeName)?.collectionActions.some((action) => action.key === key) ?? false;

  // `page.url` is read only to re-run on navigation; Ziggy's `route()` is not reactive.
  const resolved = computed(() => {
    void page.url;
    const { name, params } = currentRoute();

    return resolveActive(workspaces.value, name, params, lastWorkspaceKey.value);
  });

  watch(
    resolved,
    (active) => {
      if (active.workspace) {
        lastWorkspaceKey.value = active.workspace.key;
      }
    },
    { immediate: true },
  );

  const activeWorkspace = computed(
    () =>
      resolved.value.workspace ??
      workspaces.value.find((workspace) => workspace.key === lastWorkspaceKey.value) ??
      workspaces.value[0],
  );
  const activeSection = computed(() => resolved.value.section);

  return {
    workspaces,
    sections,
    sectionForRoute,
    hasCollectionAction,
    activeWorkspace,
    activeSection,
  };
}
