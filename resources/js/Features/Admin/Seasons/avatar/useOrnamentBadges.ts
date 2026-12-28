import { ref, watch, type Ref } from 'vue';

import { apiRequest } from '@/Composables/useApi';

import type { OrnamentFinish } from '../tree/ornament/premium';
import type { OrnamentKind } from '../tree/ornament/types';

export interface OrnamentBadge {
  kind: OrnamentKind;
  color: string | null;
  second_color: string | null;
  finish: OrnamentFinish;
}

/** Matches the server's cache; the map is shared by every avatar on the page. */
const REFRESH_MS = 5 * 60 * 1000;

const badges = ref<Record<string, OrnamentBadge>>({});
let loadedAt: number | null = null;
let changesWhileLoading: Map<string, OrnamentBadge | null> | null = null;

export function setOrnamentBadge(userId: string, badge: OrnamentBadge | null): void {
  if (badge) {
    badges.value[userId] = badge;
  } else {
    delete badges.value[userId];
  }
  changesWhileLoading?.set(userId, badge);
}

const load = () => {
  if (changesWhileLoading || (loadedAt !== null && Date.now() - loadedAt < REFRESH_MS)) {
    return;
  }
  const changes = new Map<string, OrnamentBadge | null>();
  changesWhileLoading = changes;
  void apiRequest<Record<string, OrnamentBadge>>(route('api.v1.admin.seasonTree.badges'))
    .then((result) => {
      if (changesWhileLoading !== changes) {
        return;
      }
      changesWhileLoading = null;
      if (result.ok && result.data) {
        badges.value = result.data;
        for (const [userId, badge] of changes) {
          setOrnamentBadge(userId, badge);
        }
        loadedAt = Date.now();
      }
    })
    .catch(() => {
      if (changesWhileLoading === changes) {
        changesWhileLoading = null;
      }
    });
};

/** Who hung what this season, loaded once a badge is actually wanted. */
export function useOrnamentBadges(enabled: Ref<boolean>) {
  watch(
    enabled,
    (on) => {
      if (on) {
        load();
      }
    },
    { immediate: true },
  );

  return badges;
}

/** For tests: forget what was loaded. */
export function resetOrnamentBadges() {
  badges.value = {};
  loadedAt = null;
  changesWhileLoading = null;
}
