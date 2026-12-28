import { spyOn } from 'storybook/test';

/** Forms and panels fetch on their own (comments, files, duplicate checks); an empty answer keeps a story free of error states. */
export const EMPTY_API_BODY = {
  success: true,
  data: [] as unknown,
  meta: {
    capabilities: { layout: 'comments', topics: false, polls: true, images: false },
    me: { duties: [], default_dutiable_id: null },
  },
};

/** `httpStatus` turns the answer into a refusal, e.g. 422 with `errors`. */
type ApiAnswer = Record<string, unknown> & { httpStatus?: number };

/** Part of a URL → the body it answers with, a function that builds it from the request's JSON and URL, or a request that hangs or fails. */
export type ApiRoutes = Record<
  string,
  ApiAnswer | ((request: never, url: URL) => ApiAnswer) | 'pending' | 'failed'
>;

/** Answers every request with `data`, or with the matching entry of `routes`; call `mockRestore()` on the result when the story unmounts. */
export const stubApi = (data: unknown = EMPTY_API_BODY.data, routes: ApiRoutes = {}) =>
  spyOn(window, 'fetch').mockImplementation((input, init) => {
    const url = input instanceof Request ? input.url : String(input);
    const answer = Object.entries(routes).find(([part]) => url.includes(part))?.[1];
    if (answer === 'pending') {
      return new Promise<Response>(() => {});
    }
    if (answer === 'failed') {
      return Promise.resolve(
        new Response(JSON.stringify({ success: false, message: 'Server error' }), {
          status: 500,
          headers: { 'Content-Type': 'application/json' },
        }),
      );
    }
    const { httpStatus = 200, ...body } =
      (typeof answer === 'function'
        ? answer(
            JSON.parse(String(init?.body ?? '{}')) as never,
            new URL(url, window.location.origin),
          )
        : answer) ?? {};

    return Promise.resolve(
      new Response(
        JSON.stringify({ ...EMPTY_API_BODY, success: httpStatus < 400, data, ...body }),
        { status: httpStatus, headers: { 'Content-Type': 'application/json' } },
      ),
    );
  });
