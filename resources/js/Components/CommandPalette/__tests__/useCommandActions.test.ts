import { usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { useCommandActions } from '@/Components/CommandPalette/useCommandActions';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useStartFm } from '@/Composables/useStartFm';
import { FAMILY } from '@/Constants/entityTypes';
import { createMockPage } from '@/tests/helpers/createMockPage';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useActionWindow', () => ({ useActionWindow: vi.fn() }));
vi.mock('@/Composables/useStartFm', () => ({ useStartFm: vi.fn() }));

const section = (key: string, routeName: string, entityType: string | null = null) => ({
  key,
  label: `shell.sections.${key}`,
  routeName,
  routeParams: {},
  entityType,
  collectionActions: [],
  matches: [routeName.endsWith('.index') ? `${routeName.slice(0, -5)}*` : routeName],
});

const workspace = (
  key: string,
  sections: ReturnType<typeof section>[],
  createActions: unknown[] = [],
) => ({
  key,
  label: `shell.workspaces.${key}.title`,
  description: '',
  sections,
  createActions,
});

const commandActions = (...workspaces: ReturnType<typeof workspace>[]) =>
  workspaces.flatMap((workspace) =>
    workspace.createActions.map((action) => ({
      ...(action as object),
      workspaceKey: workspace.key,
      workspaceLabel: workspace.label,
      createsRecord: true,
    })),
  );

const resolve = () => {
  let resolved!: ReturnType<typeof useCommandActions>;
  mount(
    defineComponent({
      setup() {
        resolved = useCommandActions();

        return () => h('div');
      },
    }),
  );

  return resolved;
};

const open = vi.fn();
const openStartFm = vi.fn();

beforeEach(() => {
  open.mockClear();
  openStartFm.mockClear();
  vi.mocked(useActionWindow).mockReturnValue({ open } as unknown as ReturnType<
    typeof useActionWindow
  >);
  vi.mocked(useStartFm).mockReturnValue({ open: openStartFm } as unknown as ReturnType<
    typeof useStartFm
  >);
});

describe('useCommandActions', () => {
  it('uses navigation and create entries supplied by the catalog', () => {
    const organization = workspace(
      'organizacija',
      [section('nariai', 'users.index', 'user')],
      [
        {
          key: 'new_duty',
          label: 'shell.actions.new_duty.title',
          description: null,
          entityType: 'duty',
          target: { kind: 'route', routeName: 'duties.create' },
        },
      ],
    );
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        adminNavigation: {
          workspaces: [organization],
          commandActions: commandActions(organization),
        },
      }),
    );

    expect(resolve().actions.value.map((action) => action.id)).toEqual(
      expect.arrayContaining(['nav-organizacija-nariai', 'create-new_duty', 'nav-profile']),
    );
    expect(resolve().filterActions('naujas')).toEqual([
      expect.objectContaining({ id: 'create-new_duty', icon: Plus }),
    ]);
  });

  it('gives a page its colour family, and leaves overviews without one', () => {
    const organization = workspace('organizacija', [
      section('apzvalga', 'dashboard.organizacija'),
      section('nariai', 'users.index', 'user'),
    ]);
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ adminNavigation: { workspaces: [organization], commandActions: [] } }),
    );

    const family = (id: string) =>
      resolve().actions.value.find((action) => action.id === id)?.family;
    expect(family('nav-organizacija-nariai')).toBe(FAMILY.people);
    expect(family('nav-organizacija-apzvalga')).toBeUndefined();
  });

  it('keeps only global exclusions when the catalog is empty', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ adminNavigation: { workspaces: [] } }));

    expect(resolve().actions.value.map((action) => action.id)).toEqual([
      'nav-profile',
      'nav-roles',
      'nav-profile-notifications',
      'action-start-fm',
    ]);
  });

  it('opens the docked START FM player from the palette', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ adminNavigation: { workspaces: [] } }));

    resolve()
      .actions.value.find((action) => action.id === 'action-start-fm')
      ?.action();

    expect(openStartFm).toHaveBeenCalledOnce();
  });

  it('gives sections that share a label distinct ids and their workspace as a secondary label', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        adminNavigation: {
          workspaces: [
            workspace('pradzia', [section('apzvalga', 'dashboard')]),
            workspace('svetaine', [section('apzvalga', 'dashboard.svetaine')]),
          ],
        },
      }),
    );

    const overviews = resolve().actions.value.filter((action) => action.id.endsWith('-apzvalga'));

    expect(overviews.map((action) => action.id)).toEqual([
      'nav-pradzia-apzvalga',
      'nav-svetaine-apzvalga',
    ]);
    expect(overviews.map((action) => action.workspaceKey)).toEqual(['pradzia', 'svetaine']);
  });

  // Every screen AdminNavigationCatalog emits; an unmapped one opens the bare persona screen.
  it.each([
    ['meeting.institution', 'meeting.create'],
    ['checkin.institution', 'check-in'],
    ['meeting.pick', 'meeting.complete'],
    ['activity.campaign', 'activity.request'],
  ])('opens the ActionWindow flow that starts at the %s screen', (screen, flow) => {
    const representation = workspace(
      'atstovavimas',
      [section('posedziai', 'meetings.index', 'meeting')],
      [
        {
          key: 'screen_action',
          label: 'shell.actions.new_meeting.title',
          description: null,
          entityType: 'meeting',
          target: { kind: 'screen', screen },
        },
      ],
    );
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        adminNavigation: {
          workspaces: [representation],
          commandActions: commandActions(representation),
        },
      }),
    );

    resolve()
      .actions.value.find((action) => action.id === 'create-screen_action')
      ?.action();

    expect(open).toHaveBeenCalledWith({ flow });
  });

  it('offers a page listed in two workspaces once', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        adminNavigation: {
          workspaces: [
            workspace('atstovavimas', [section('institucijos', 'institutions.index')]),
            workspace('organizacija', [
              section('pareigybes', 'duties.index'),
              section('institucijos', 'institutions.index'),
            ]),
          ],
          commandActions: [],
        },
      }),
    );

    expect(
      resolve()
        .actions.value.map((action) => action.id)
        .filter((id) => id.endsWith('-institucijos')),
    ).toHaveLength(1);
  });

  it('marks catalog sections as pinnable by their relative path', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        adminNavigation: {
          workspaces: [
            workspace('atstovavimas', [section('posedziai', 'meetings.index', 'meeting')]),
          ],
        },
      }),
    );

    const action = resolve().actions.value.find(
      (candidate) => candidate.id === 'nav-atstovavimas-posedziai',
    );

    expect(action?.page).toEqual({
      routeName: 'meetings.index',
      href: '/mocked-route/meetings.index',
      title: 'shell.sections.posedziai',
    });
  });

  it('ranks entries from the workspace the user is standing in first', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        adminNavigation: {
          workspaces: [
            workspace('pradzia', [section('uzduotys', 'tasks.index')]),
            workspace('svetaine', [section('naujienos', 'news.index', 'news')]),
          ],
        },
      }),
    );

    // `route().current()` is not part of the shared Ziggy mock, so the active workspace falls
    // back to the first one; ranking is exercised through rankByWorkspace directly.
    const { rankByWorkspace, activeWorkspace } = resolve();
    const items = [
      { workspaceKey: 'svetaine' },
      { workspaceKey: 'pradzia' },
      { workspaceKey: undefined },
    ];

    expect(activeWorkspace.value?.key).toBe('pradzia');
    expect(rankByWorkspace(items).map((item) => item.workspaceKey)).toEqual([
      'pradzia',
      'svetaine',
      undefined,
    ]);
  });

  it('filters by label, keyword and workspace title', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        adminNavigation: {
          workspaces: [workspace('svetaine', [section('naujienos', 'news.index', 'news')])],
        },
      }),
    );

    expect(
      resolve()
        .filterActions('naujienos')
        .map((action) => action.id),
    ).toEqual(['nav-svetaine-naujienos']);
    expect(resolve().filterActions('zzz')).toEqual([]);
  });
});
