import type Echo from 'laravel-echo';

/** Any channel call answers with itself, so subscribing works and nothing connects or arrives. */
const silent: unknown = new Proxy(() => silent, { get: (_target, key) => (key === 'then' ? undefined : silent) });

export const initEcho = () => silent as Echo<'reverb'>;
export const getEcho = () => silent as Echo<'reverb'>;
export const disconnectEcho = () => {};
