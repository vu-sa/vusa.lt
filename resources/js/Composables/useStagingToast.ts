import type { ExternalToast } from 'vue-sonner';

import { todayIso } from '@/Utils/dateTime';

import { usePersistentToast, type PersistentToastContent } from './usePersistentToast';

export interface PublicStagingState {
  isStaging: boolean;
  filesReadOnly: boolean;
  sharepointReadOnly: boolean;
}

/** Closed for the day: staging data is replaced every night. Both surfaces share the closed mark. */
export function useStagingToast(content: () => PersistentToastContent | null, appearance?: Pick<ExternalToast, 'class'>): void {
  usePersistentToast({ id: 'staging-status', content, closedUntilChanged: () => todayIso(), appearance });
}

/** In English whatever the locale: the public site doesn't load the admin translations. */
export function publicStagingToast(staging: PublicStagingState | null | undefined): PersistentToastContent | null {
  if (!staging?.isStaging) {
    return null;
  }

  return {
    title: 'STAGING ENVIRONMENT',
    description: [
      'Changes won\'t be saved — data is refreshed tomorrow',
      staging.filesReadOnly && 'File storage is shared with production (read-only)',
      staging.sharepointReadOnly && 'SharePoint is shared with production (read-only)',
    ].filter(Boolean).join(' · '),
  };
}
