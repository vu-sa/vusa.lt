import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { SurveyIcon, SurveyTemplateIcon } from '@/Components/icons';
import { useActionWindowCatalog } from '@/Composables/useActionWindowCatalog';
import { createMockPage } from '@/tests/helpers/createMockPage';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('laravel-vue-i18n', () => import('@/mocks/i18n'));

const action = (
  key: string,
  target:
    | { kind: 'route'; routeName: string; routeParams?: Record<string, string> }
    | { kind: 'screen'; screen: string },
  overrides: { label?: string; description?: string | null } = {},
) => ({
  key,
  label: overrides.label ?? `shell.actions.${key}.title`,
  description: overrides.description ?? null,
  entityType: null,
  target,
});

const catalog = (
  actions: ReturnType<typeof action>[],
  commandActions: ReturnType<typeof action>[] = [],
) => ({
  workspaces: [
    {
      key: 'test',
      label: 'shell.workspaces.pradzia.title',
      description: '',
      sections: [],
      createActions: actions,
    },
  ],
  commandActions,
});

const resolveCatalog = () => {
  let resolved!: ReturnType<typeof useActionWindowCatalog>;
  mount(
    defineComponent({
      setup: () => {
        resolved = useActionWindowCatalog();
        return () => h('div');
      },
    }),
  );
  return resolved;
};

describe('useActionWindowCatalog', () => {
  it.each([
    [
      'ji / jos',
      'Jonas Jonaitis',
      ['Kaip studentų atstovė', 'Kaip VU SA narė', 'Kaip koordinatorė'],
    ],
    [
      'jis / jo',
      'Ieva Ievaitė',
      ['Kaip studentų atstovas', 'Kaip VU SA narys', 'Kaip koordinatorius'],
    ],
    [
      'they / them',
      'Jonas Jonaitis',
      ['Kaip studentų atstovai', 'Kaip VU SA nariai', 'Kaip koordinatoriai'],
    ],
    [
      { lt: '', en: 'she / her' },
      'Jonas Jonaitis',
      ['Kaip studentų atstovė', 'Kaip VU SA narė', 'Kaip koordinatorė'],
    ],
    [null, 'Ieva Ievaitė', ['Kaip studentų atstovė', 'Kaip VU SA narė', 'Kaip koordinatorė']],
  ])('uses %s and the user’s name for persona labels', (pronouns, name, titles) => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        auth: { user: { name, pronouns } },
        adminNavigation: catalog([
          action('new_meeting', { kind: 'screen', screen: 'meeting.institution' }),
          action('new_reservation', { kind: 'route', routeName: 'reservations.create' }),
          action('duty_update', { kind: 'route', routeName: 'duties.updateUsersWizard' }),
        ]),
      }),
    );

    expect(resolveCatalog().personas.value.map((persona) => persona.title)).toEqual(titles);
  });

  it('has no actions when the server supplies no create actions', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ adminNavigation: { workspaces: [] } }));
    expect(resolveCatalog().personas.value).toEqual([]);
  });

  it('keeps Wiki and learning creation out of the suggestions', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        adminNavigation: catalog([
          action('new_learning_step', { kind: 'route', routeName: 'learningSteps.create' }),
          action('new_knowledge_item', { kind: 'route', routeName: 'knowledgeItems.create' }),
        ]),
      }),
    );

    expect(resolveCatalog().hasAnyAction.value).toBe(false);
  });

  it('uses the server catalog to choose actions and preserves their targets', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        adminNavigation: catalog([
          action('new_meeting', { kind: 'screen', screen: 'meeting.institution' }),
          action('new_problem', { kind: 'route', routeName: 'problems.create' }),
          action('duty_periods', { kind: 'route', routeName: 'dutiables.timeline' }),
        ]),
      }),
    );

    const resolved = resolveCatalog();
    expect(resolved.personas.value.map((persona) => persona.key)).toEqual([
      'representative',
      'member',
      'coordinator',
    ]);
    expect(resolved.findPersona('representative')?.actions.map((item) => item.key)).toEqual([
      'new_meeting',
      'new_problem',
    ]);
    expect(resolved.findPersona('coordinator')?.actions.map((item) => item.key)).toEqual([
      'duty_periods',
      'manage_info',
    ]);
    expect(resolved.findPersona('coordinator')?.actions[0]?.target).toEqual({
      kind: 'route',
      route: 'dutiables.timeline',
    });
    expect(resolved.findPersona('coordinator')?.actions[1]?.target).toEqual({
      kind: 'route',
      route: 'administration',
    });
  });
});

it('opens the kuratorius update in its own mode of the duty wizard', () => {
  const target = {
    kind: 'route' as const,
    routeName: 'duties.updateUsersWizard',
    routeParams: { mode: 'curators' },
  };
  vi.mocked(usePage).mockReturnValue(
    createMockPage({ adminNavigation: catalog([action('curator_update', target)]) }),
  );

  expect(resolveCatalog().findPersona('coordinator')?.actions[0]?.target).toEqual({
    kind: 'route',
    route: 'duties.updateUsersWizard',
    params: { mode: 'curators' },
  });
});

it('shows the campaign chooser under the coordinator persona only when catalogued', () => {
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      adminNavigation: catalog([
        action('ask_activity', { kind: 'screen', screen: 'activity.campaign' }),
      ]),
    }),
  );
  const resolved = resolveCatalog();
  expect(resolved.findPersona('coordinator')?.actions[0]?.target).toEqual({
    kind: 'screen',
    screen: 'activity.campaign',
  });
  expect(resolved.findPersona('representative')).toBeUndefined();
});

it('uses server-supplied labels, descriptions and targets and omits actions absent from the payload', () => {
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      auth: { can: { create: { meeting: true, goal: true, duty: true }, index: { duty: true } } },
      adminNavigation: catalog(
        [
          action(
            'new_problem',
            {
              kind: 'route',
              routeName: 'problems.customCreate',
              routeParams: { source: 'window' },
            },
            {
              label: 'shell.actions.new_problem.title',
              description: 'shell.actions.new_problem.description',
            },
          ),
          action('new_goal', { kind: 'route', routeName: 'goals.create' }),
        ],
        [action('new_institution', { kind: 'route', routeName: 'institutions.create' })],
      ),
    }),
  );

  const resolved = resolveCatalog();
  expect(resolved.personas.value.map((persona) => persona.key)).toEqual([
    'representative',
    'member',
    'coordinator',
  ]);
  expect(resolved.findPersona('representative')?.actions.map((item) => item.key)).toEqual([
    'new_problem',
  ]);
  expect(resolved.findPersona('member')?.actions.map((item) => item.key)).toEqual(['new_problem']);
  expect(resolved.findPersona('member')?.actions[0]?.target).toEqual({
    kind: 'route',
    route: 'problems.customCreate',
    params: { source: 'window' },
  });
  expect(resolved.findPersona('member')?.actions[0]?.description).toBeTruthy();
  expect(resolved.findPersona('coordinator')?.actions.map((item) => item.key)).toEqual([
    'new_goal',
    'manage_info',
  ]);
});

it('does not show coordinator with only the companion link when no server coordinator actions exist', () => {
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      auth: { can: { create: { duty: true, goal: true }, index: { duty: true } } },
      adminNavigation: catalog([
        action('new_reservation', { kind: 'route', routeName: 'reservations.create' }),
      ]),
    }),
  );

  const resolved = resolveCatalog();
  expect(resolved.personas.value.map((persona) => persona.key)).toEqual(['member']);
  expect(resolved.findPersona('coordinator')).toBeUndefined();
});

it('groups survey and template creation under the coordinator persona with icons', () => {
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      adminNavigation: catalog([
        action('new_survey', { kind: 'route', routeName: 'surveys.create' }),
        action('new_survey_template', { kind: 'route', routeName: 'surveyTemplates.create' }),
      ]),
    }),
  );

  const resolved = resolveCatalog();
  const coordinator = resolved.findPersona('coordinator');

  expect(coordinator?.actions.map((item) => item.key)).toEqual([
    'new_survey',
    'new_survey_template',
    'manage_info',
  ]);
  expect(coordinator?.actions[0]).toMatchObject({
    key: 'new_survey',
    icon: SurveyIcon,
    target: { kind: 'route', route: 'surveys.create' },
  });
  expect(coordinator?.actions[1]).toMatchObject({
    key: 'new_survey_template',
    icon: SurveyTemplateIcon,
    target: { kind: 'route', route: 'surveyTemplates.create' },
  });
  expect(resolved.findPersona('representative')).toBeUndefined();
  expect(resolved.findPersona('member')).toBeUndefined();
});
