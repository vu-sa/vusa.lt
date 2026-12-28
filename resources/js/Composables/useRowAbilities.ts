import { useBatchedAbilities } from '@/Composables/useBatchedAbilities';

export type RowAbilityType =
  | 'institutions'
  | 'meetings'
  | 'agenda_items'
  | 'resources'
  | 'documents'
  | 'users'
  | 'responsibilities'
  | 'mailingLists'
  | 'supportRequests'
  | 'news'
  | 'pages'
  | 'quickLinks'
  | 'banners'
  | 'studySets'
  | 'studyPrograms'
  | 'dutyTypes'
  | 'institutionTypes'
  | 'calendar';

export function useRowAbilities(type: RowAbilityType, visibleIds: () => (string | number)[]) {
  return useBatchedAbilities<
    'update' | 'delete' | 'unarchive' | 'recordMeeting' | 'reportActivity' | 'isInternal'
  >((ids) => route('api.v1.admin.recordAbilities', { type, ids }), visibleIds);
}
