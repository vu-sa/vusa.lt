import { http, router } from '@inertiajs/vue3';

import { onApiMutation } from '@/Composables/apiRequest';
import { onLiveUpdate } from '@/Plugins/inertiaLive';

const MAX_TRACKED_URLS = 200;

let mutationEpoch = 0;
const freshEpochByUrl = new Map<string, number>();

function recordFreshUrl(url: string, epoch: number): void {
  if (freshEpochByUrl.has(url)) {
    freshEpochByUrl.delete(url);
  } else if (freshEpochByUrl.size >= MAX_TRACKED_URLS) {
    const oldest = freshEpochByUrl.keys().next().value;
    if (oldest !== undefined) {
      freshEpochByUrl.delete(oldest);
    }
  }

  freshEpochByUrl.set(url, epoch);
}

/** Drops cached Inertia prefetches and marks earlier browser history entries as stale. */
export function markAdminDataMutated(): void {
  mutationEpoch += 1;
  router.flushAll();
}

function isMutatingMethod(method: string | undefined): boolean {
  return Boolean(method) && method!.toLowerCase() !== 'get';
}

function hasInertiaHeader(headers: Record<string, unknown> | undefined): boolean {
  if (!headers) {
    return false;
  }

  return Object.keys(headers).some((key) => key.toLowerCase() === 'x-inertia');
}

/**
 * Keeps Inertia's prefetch cache and Back/Forward history entries fresh after any admin write
 * (Inertia forms, `apiRequest`, `useHttp`, or Reverb live updates).
 */
export function initAdminClientCache(): () => void {
  const pendingVisitMutations = new Set<string>();
  let pendingHttpMutations = 0;

  const stopStart = router.on('start', ({ detail: { visit } }) => {
    if (isMutatingMethod(visit.method)) {
      pendingVisitMutations.add(visit.id);
    }
  });

  const stopSuccess = router.on('success', ({ detail: { page, visitId } }) => {
    if (visitId && pendingVisitMutations.delete(visitId)) {
      markAdminDataMutated();
      // The redirect response that triggered `success` already reflects this write.
      recordFreshUrl(page.url, mutationEpoch);
    }
  });

  const stopFinish = router.on('finish', ({ detail: { visit } }) => {
    if (!pendingVisitMutations.delete(visit.id)) {
      return;
    }

    // Covers non-Inertia redirects (e.g. X-Inertia-Redirect) that skip `success` on the original visit.
    if (!visit.cancelled && !visit.interrupted && isMutatingMethod(visit.method)) {
      router.flushAll();
    }
  });

  const stopNavigate = router.on('navigate', ({ detail: { page, type } }) => {
    if (type !== 'history') {
      recordFreshUrl(page.url, mutationEpoch);
      return;
    }

    if ((freshEpochByUrl.get(page.url) ?? -1) < mutationEpoch) {
      recordFreshUrl(page.url, mutationEpoch);
      router.reload();
    }
  });

  const stopHttpRequest = http.onRequest((config) => {
    if (isMutatingMethod(config.method) && !hasInertiaHeader(config.headers)) {
      pendingHttpMutations += 1;
    }

    return config;
  });

  const stopHttpResponse = http.onResponse((response) => {
    if (pendingHttpMutations > 0) {
      pendingHttpMutations -= 1;
      markAdminDataMutated();
    }

    return response;
  });

  const stopHttpError = http.onError(() => {
    if (pendingHttpMutations > 0) {
      pendingHttpMutations -= 1;
    }
  });

  const stopApiMutation = onApiMutation(markAdminDataMutated);
  const stopLiveUpdate = onLiveUpdate(markAdminDataMutated);

  return () => {
    stopStart();
    stopSuccess();
    stopFinish();
    stopNavigate();
    stopHttpRequest();
    stopHttpResponse();
    stopHttpError();
    stopApiMutation();
    stopLiveUpdate();
    pendingVisitMutations.clear();
    pendingHttpMutations = 0;
  };
}

/** @internal Exposed for unit tests to isolate state between cases. */
export function resetAdminClientCacheState(): void {
  mutationEpoch = 0;
  freshEpochByUrl.clear();
}
