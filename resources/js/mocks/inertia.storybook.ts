import { fn } from 'storybook/test';

import { createInertiaMock } from './createInertiaMock';
import { defaultMockPage } from './defaultPageProps';

const mock = createInertiaMock(implementation => fn(implementation));

export const { useRemember, router, useHttp, Head, Link, Deferred, WhenVisible, InfiniteScroll } = mock;

export const usePage = fn((): { props: Record<string, unknown>; url?: string; component?: string } => {
  const page = defaultMockPage();

  return {
    ...page,
    url: '/lt',
    props: {
      ...page.props,
      app: { ...page.props.app, path: 'lt' },
      otherLangURL: '/en',
      typesenseConfig: {
        apiKey: 'storybook-api-key',
        nodes: [{ protocol: 'http', host: 'localhost', port: 8108 }],
      },
    },
  };
});

type FormData = Record<string, unknown>;

const copy = <T>(value: T): T => {
  if (Array.isArray(value)) {
    return value.map(copy) as T;
  }
  return value !== null && typeof value === 'object' && Object.getPrototypeOf(value) === Object.prototype
    ? Object.fromEntries(Object.entries(value).map(([key, entry]) => [key, copy(entry)])) as T
    : value;
};

/** Sheets fill themselves with `defaults(record)` + `reset()` when they open, so here both really work. */
export const useForm = fn((keyOrData: string | FormData = {}, rememberedData?: FormData) => {
  const data = typeof keyOrData === 'string' ? rememberedData ?? {} : keyOrData;
  const form = mock.useForm(keyOrData, rememberedData) as unknown as FormData;
  let defaults = copy(data);
  const current = () => Object.fromEntries(Object.keys(defaults).map(key => [key, copy(form[key])]));

  return Object.assign(form, {
    data: current,
    defaults: fn((values?: string | FormData, value?: unknown) => {
      defaults = { ...defaults, ...(typeof values === 'string' ? { [values]: value } : copy(values ?? current())) };
    }),
    reset: fn((...keys: string[]) => {
      const next = copy(defaults);
      Object.assign(form, keys.length ? Object.fromEntries(keys.map(key => [key, next[key]])) : next);
    }),
    validator: () => ({ validate: fn() }),
  });
});

export default { ...mock, useForm, usePage };
