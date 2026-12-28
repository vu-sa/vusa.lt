import { people } from '@/Pages/Admin/recordPageFixtures';
import type { CommentData, DiscussionMeta } from '@/Types/discussions';

import type { ApiRoutes } from './emptyApi';

/** One comment by the person at `index`. */
export const comment = (
  index: number,
  body: string,
  date: string,
  overrides: Partial<CommentData> = {},
): CommentData => ({
  id: `comment-${index}`,
  parent_id: null,
  thread_root_id: null,
  kind: 'comment',
  body: `<p>${body}</p>`,
  is_erased: false,
  metadata: null,
  user: { ...people(4)[index]!, id: `user-${index}` },
  created_at: date,
  edited_at: null,
  resolved_at: null,
  resolved_by: null,
  mentioned_user_ids: [],
  reactions: [],
  can: { update: false, delete: false, resolve: false },
  ...overrides,
});

const meta: DiscussionMeta = {
  capabilities: { layout: 'comments', topics: false, polls: true, images: true },
  me: { duties: [], default_dutiable_id: null, can_moderate: false, can_comment: true },
};

/** A question on an agenda item and the answer to it. */
export const agendaItemComments: ApiRoutes = {
  'comments.index?commentableType=agendaItem&commentableId=item-2': {
    data: [
      comment(1, 'Ar pakeitimai galios ir jau studijuojantiems?', '2026-11-26T09:10:00Z', {
        reactions: [
          {
            emoji: '👍',
            count: 2,
            reacted_by_me: false,
            users: [
              { id: 'user-0', name: people(4)[0]!.name },
              { id: 'user-2', name: people(4)[2]!.name },
            ],
          },
        ],
        replies: [
          comment(2, 'Ne, tik įstojusiems nuo kito rudens.', '2026-11-26T10:25:00Z', {
            parent_id: 'comment-1',
            thread_root_id: 'comment-1',
          }),
        ],
      }),
    ],
    meta,
  },
};
