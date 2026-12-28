import type Echo from 'laravel-echo';

/** Any channel call answers with itself, so subscribing works and nothing connects or arrives. */
const silent: unknown = new Proxy(() => silent, {
  get: (_target, key) => (key === 'then' ? undefined : silent),
});
let current = silent;

/** Puts a story's own Echo in place; returns how to take it back. */
export const useStoryEcho = (echo: unknown) => {
  current = echo;

  return () => {
    current = silent;
  };
};

export const initEcho = () => current as Echo<'reverb'>;
export const getEcho = () => current as Echo<'reverb'>;
export const disconnectEcho = () => {};
