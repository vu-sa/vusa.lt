import { ref, watch, type Ref } from 'vue';

import { apiRequest } from '@/Composables/useApi';

import type { OrnamentKind } from '../tree/ornament/types';
import type { OrnamentFinish } from '../tree/ornament/premium';

export interface OrnamentBadge {
  kind: OrnamentKind;
  color: string | null;
  second_color: string | null;
  finish: OrnamentFinish;
}

/** Matches the server's cache; the map is shared by every avatar on the page. */
const REFRESH_MS = 10 * 60 * 1000;

const badges = ref<Record<string, OrnamentBadge>>({});
let loadedAt = 0;
let loading: Promise<void> | null = null;

const load = () => {
  if (loading || Date.now() - loadedAt < REFRESH_MS) {
    return;
  }
  loading = apiRequest<Record<string, OrnamentBadge>>(route('api.v1.admin.seasonTree.badges'))
    .then((result) => {
      if (result.ok && result.data) {
        badges.value = result.data;
      }
      loadedAt = Date.now();
    })
    .catch(() => {})
    .finally(() => {
      loading = null;
    });
};

/** Who hung what this season, loaded once a badge is actually wanted. */
export function useOrnamentBadges(enabled: Ref<boolean>) {
  watch(enabled, (on) => {
    if (on) {
      load();
    }
  }, { immediate: true });

  return badges;
}

/** For tests: forget what was loaded. */
export function resetOrnamentBadges() {
  badges.value = {};
  loadedAt = 0;
  loading = null;
}
