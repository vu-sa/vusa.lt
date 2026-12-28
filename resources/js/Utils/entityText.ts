import { trans, transChoice } from 'laravel-vue-i18n';

export type EntityAction =
  | 'new'
  | 'all'
  | 'search'
  | 'empty'
  | 'empty_trash'
  | 'none'
  | 'not_found'
  | 'add'
  | 'choose'
  | 'edit'
  | 'open'
  | 'delete'
  | 'remove';

/** Lithuanian counts ten with the genitive plural ("10 naujienų"), the form "Ieškoti naujienų" needs. */
const GENITIVE_PLURAL_COUNT = 10;

/**
 * A text about any entity: `entityText('search', 'news')` is "Ieškoti naujienų". Name the entity
 * (a key in lang/admin/{locale}/entities.php), never its gender or case.
 * The backend counterpart for flash messages is `entityMessage()`.
 */
export function entityText(action: EntityAction, entity: string): string {
  const noun = `entities.${entity}.model`;
  const template =
    action === 'new' || action === 'all'
      ? `entity_actions.${action}.${trans(`entities.${entity}.gender`) === 'm' ? 'm' : 'f'}`
      : `entity_actions.${action}`;

  return trans(template, {
    one: transChoice(noun, 1),
    plural: transChoice(noun, 2),
    many: transChoice(noun, GENITIVE_PLURAL_COUNT),
    object: trans(`entities.${entity}.accusative`),
  });
}
