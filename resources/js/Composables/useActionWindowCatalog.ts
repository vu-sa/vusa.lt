import { usePage } from '@inertiajs/vue3';
import {
  Building2,
  CalendarOff,
  CalendarPlus,
  CalendarRange,
  GraduationCap,
  Landmark,
  LayoutGrid,
  MailQuestion,
  MessageSquareWarning,
  PencilLine,
  Settings2,
  Target,
  UserCog,
  type LucideIcon,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { SurveyIcon, SurveyTemplateIcon } from '@/Components/icons';
import type { ScreenId } from '@/Composables/useActionWindow';
import type { PageProps } from '@/Types/index';
import { changeDutyNameEndings } from '@/Utils/String';

export interface ActionWindowAction {
  key: string;
  title: string;
  /** Omitted when the title already says everything. */
  description?: string;
  icon: LucideIcon;
  /** Either push a screen inside the window, or leave for a page. */
  target:
    | { kind: 'screen'; screen: ScreenId }
    | { kind: 'route'; route: string; params?: Record<string, string> };
  /** Not a catalog create action: shown only beside a persona's catalog actions, never alone. */
  companion?: boolean;
}

export type PersonaKey = 'representative' | 'member' | 'coordinator';

export interface ActionWindowPersona {
  key: PersonaKey;
  title: string;
  description: string;
  icon: LucideIcon;
  actions: ActionWindowAction[];
}

interface PersonaDefinition {
  key: PersonaKey;
  titleKey: string;
  descriptionKey: string;
  icon: LucideIcon;
  actionKeys: string[];
  companion?: () => ActionWindowAction;
}

const ACTION_ICONS: Record<string, LucideIcon> = {
  new_meeting: CalendarPlus,
  no_meeting: CalendarOff,
  complete_meeting: PencilLine,
  new_problem: MessageSquareWarning,
  new_reservation: Building2,
  ask_activity: MailQuestion,
  new_goal: Target,
  duty_update: UserCog,
  curator_update: GraduationCap,
  duty_periods: CalendarRange,
  new_survey: SurveyIcon,
  new_survey_template: SurveyTemplateIcon,
};

const PERSONA_DEFINITIONS: PersonaDefinition[] = [
  {
    key: 'representative',
    titleKey: 'action_window.personas.representative.title',
    descriptionKey: 'action_window.personas.representative.description',
    icon: GraduationCap,
    // Reporting a problem sits under both representative and member personas on purpose.
    actionKeys: ['new_meeting', 'no_meeting', 'complete_meeting', 'new_problem'],
  },
  {
    key: 'member',
    titleKey: 'action_window.personas.member.title',
    descriptionKey: 'action_window.personas.member.description',
    icon: Landmark,
    actionKeys: ['new_reservation', 'new_problem'],
  },
  {
    key: 'coordinator',
    titleKey: 'action_window.personas.coordinator.title',
    descriptionKey: 'action_window.personas.coordinator.description',
    icon: Settings2,
    actionKeys: [
      'ask_activity',
      'new_goal',
      'duty_update',
      'curator_update',
      'duty_periods',
      'new_survey',
      'new_survey_template',
    ],
    companion: () => ({
      key: 'manage_info',
      title: $t('action_window.actions.manage_info.title'),
      description: $t('action_window.actions.manage_info.description'),
      icon: LayoutGrid,
      target: { kind: 'route', route: 'administration' },
      companion: true,
    }),
  },
];

/** Personas and actions the current user may actually use. */
export function useActionWindowCatalog() {
  const page = usePage<PageProps>();

  const catalogActions = computed(
    () =>
      new Map(
        (page.props.adminNavigation?.workspaces ?? [])
          .flatMap((workspace) => workspace.createActions)
          .map((action) => [action.key, action]),
      ),
  );

  const personas = computed<ActionWindowPersona[]>(() =>
    PERSONA_DEFINITIONS.flatMap((persona) => {
      const actions = persona.actionKeys.flatMap((key): ActionWindowAction[] => {
        const catalogAction = catalogActions.value.get(key);

        if (!catalogAction) {
          return [];
        }

        return [
          {
            key: catalogAction.key,
            title: $t(catalogAction.label),
            description: catalogAction.description ? $t(catalogAction.description) : undefined,
            icon: ACTION_ICONS[catalogAction.key] ?? LayoutGrid,
            target:
              catalogAction.target.kind === 'route'
                ? {
                    kind: 'route' as const,
                    route: catalogAction.target.routeName,
                    ...(catalogAction.target.routeParams && {
                      params: catalogAction.target.routeParams,
                    }),
                  }
                : { kind: 'screen' as const, screen: catalogAction.target.screen as ScreenId },
          },
        ];
      });

      if (actions.length === 0) {
        return [];
      }

      return [
        {
          key: persona.key,
          title: changeDutyNameEndings(
            page.props.auth?.user,
            $t(persona.titleKey),
            page.props.app.locale,
          ),
          description: $t(persona.descriptionKey),
          icon: persona.icon,
          actions: persona.companion ? [...actions, persona.companion()] : actions,
        },
      ];
    }),
  );

  const hasAnyAction = computed(() => personas.value.length > 0);

  const findPersona = (key: PersonaKey) => personas.value.find((persona) => persona.key === key);

  return { personas, hasAnyAction, findPersona };
}
