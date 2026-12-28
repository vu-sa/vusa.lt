import { contentStatuses, type StatusPresentation } from '@/Constants/statusIcons';

/** A published article waits in "Suplanuota" until its publish time arrives. */
export function newsStatus(
  news: { draft?: boolean | number | null; publish_time?: string | number | null },
  now = Date.now(),
): StatusPresentation {
  if (news.draft || !news.publish_time) {
    return contentStatuses.draft;
  }

  const time =
    typeof news.publish_time === 'number'
      ? news.publish_time * 1000
      : Date.parse(news.publish_time);
  if (time > now) {
    return contentStatuses.scheduled;
  }

  return contentStatuses.published;
}
