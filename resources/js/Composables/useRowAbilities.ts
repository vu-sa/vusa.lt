import { useBatchedAbilities } from '@/Composables/useBatchedAbilities';

export type RowAbilityType = 'institutions' | 'meetings' | 'agenda_items' | 'resources' | 'documents'
  | 'users' | 'responsibilities' | 'mailingLists' | 'supportRequests' | 'news' | 'pages';

export function useRowAbilities(type: RowAbilityType, visibleIds: () => (string | number)[]) {
  return useBatchedAbilities<'update' | 'delete'>(ids => route('api.v1.admin.recordAbilities', { type, ids }), visibleIds);
}
