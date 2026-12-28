import type { ExternalToast } from 'vue-sonner';

import { usePersistentToast, type PersistentToastContent } from './usePersistentToast';

export interface PublicStagingState {
  isStaging: boolean;
  filesReadOnly: boolean;
  sharepointReadOnly: boolean;
}

export function useStagingToast(
  content: () => PersistentToastContent | null,
  appearance?: Pick<ExternalToast, 'class'>,
): void {
  usePersistentToast({ id: 'staging-status', content, type: 'warning', appearance });
}

/** In English whatever the locale: the public site doesn't load the admin translations. */
export function publicStagingToast(
  staging: PublicStagingState | null | undefined,
): PersistentToastContent | null {
  if (!staging?.isStaging) {
    return null;
  }

  return {
    title: 'STAGING ENVIRONMENT',
    description: [
      "Changes won't be saved — data is refreshed tomorrow",
      staging.filesReadOnly && 'File storage is shared with production (read-only)',
      staging.sharepointReadOnly && 'SharePoint is shared with production (read-only)',
    ]
      .filter(Boolean)
      .join(' · '),
  };
}
