import { trans as $t } from 'laravel-vue-i18n';

import {
  apiRequest,
  jsonHeaders,
  notifySessionExpired,
  SESSION_EXPIRED_STATUS,
  SessionExpiredError,
} from '@/Composables/apiRequest';

/** @throws Error carrying the server message on any non-success response. */
export async function getFilesJson<T>(
  url: string,
): Promise<{ data: T | null; meta: Record<string, unknown> }> {
  const result = await apiRequest<T>(url);
  if (result.status === 0) throw new TypeError(result.message ?? 'Network error');
  if (!result.ok || result.body === null) {
    throw new Error(result.message || `Request failed (${result.status})`);
  }

  return { data: result.data, meta: result.meta ?? {} };
}

/** @throws Error carrying the server message. */
export async function getFilesArchive(paths: string[]): Promise<{ blob: Blob; name: string }> {
  // oxlint-disable-next-line no-restricted-globals -- the answer is a file, not JSON
  const response = await fetch(route('api.v1.admin.files.archive'), {
    method: 'POST',
    credentials: 'same-origin',
    headers: jsonHeaders(true),
    body: JSON.stringify({ paths }),
  });

  if (response.status === SESSION_EXPIRED_STATUS) {
    notifySessionExpired();
    throw new SessionExpiredError();
  }
  if (!response.ok) {
    const body = (await response.json().catch(() => null)) as { message?: string } | null;
    throw new Error(body?.message || $t('files.errors.archive_failed'));
  }

  const name = /filename="?([^";]+)"?/.exec(response.headers.get('Content-Disposition') ?? '')?.[1];

  return { blob: await response.blob(), name: name ?? 'failai.zip' };
}
