import { spyOn } from 'storybook/test';

/** Forms and panels fetch on their own (comments, files, duplicate checks); an empty answer keeps a story free of error states. */
export const EMPTY_API_BODY = {
  success: true,
  data: [] as unknown,
  meta: { capabilities: { layout: 'comments', topics: false, polls: true, images: false }, me: { duties: [], default_dutiable_id: null } },
};

/** Answers every request with `data`; call `mockRestore()` on the result when the story unmounts. */
export const stubApi = (data: unknown = EMPTY_API_BODY.data) => spyOn(window, 'fetch').mockImplementation(() => Promise.resolve(new Response(
  JSON.stringify({ ...EMPTY_API_BODY, data }),
  { status: 200, headers: { 'Content-Type': 'application/json' } },
)));
