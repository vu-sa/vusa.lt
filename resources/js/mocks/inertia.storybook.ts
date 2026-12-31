import { fn } from 'storybook/test';
import { computed, shallowRef } from 'vue';

import { createInertiaMock } from './createInertiaMock';
import { defaultMockPage } from './defaultPageProps';
import { otherStoryLocale, storyLocale } from './storyLocale';

const mock = createInertiaMock((implementation) => fn(implementation));

export const {
  useRemember,
  usePoll,
  router,
  http,
  useHttp,
  Head,
  Link,
  Deferred,
  WhenVisible,
  InfiniteScroll,
} = mock;

export const usePage = fn(
  (): { props: Record<string, unknown>; url?: string; component?: string } => {
    const page = defaultMockPage();

    return {
      ...page,
      url: `/${storyLocale.value}`,
      props: {
        ...page.props,
        app: { ...page.props.app, path: storyLocale.value },
        otherLangURL: `/${otherStoryLocale()}`,
        typesenseConfig: {
          apiKey: 'storybook-api-key',
          nodes: [{ protocol: 'http', host: 'localhost', port: 8108 }],
        },
      },
    };
  },
);

type FormData = Record<string, unknown>;

const isPlainRecord = (value: unknown): value is FormData =>
  value !== null && typeof value === 'object' && Object.getPrototypeOf(value) === Object.prototype;

const copy = <T>(value: T): T => {
  if (Array.isArray(value)) {
    return value.map(copy) as T;
  }
  return isPlainRecord(value)
    ? (Object.fromEntries(Object.entries(value).map(([key, entry]) => [key, copy(entry)])) as T)
    : value;
};

function sameFormValue(left: unknown, right: unknown): boolean {
  if (Object.is(left, right)) {
    return true;
  }
  if (left instanceof Date && right instanceof Date) {
    return Object.is(left.getTime(), right.getTime());
  }
  if (Array.isArray(left) && Array.isArray(right)) {
    return (
      left.length === right.length &&
      Array.from(left).every((entry, index) => sameFormValue(entry, right[index]))
    );
  }
  return (
    isPlainRecord(left) &&
    isPlainRecord(right) &&
    Object.keys(left).length === Object.keys(right).length &&
    Object.entries(left).every(
      ([key, entry]) => Object.hasOwn(right, key) && sameFormValue(entry, right[key]),
    )
  );
}

export const useForm = fn((keyOrData: string | FormData = {}, rememberedData?: FormData) => {
  const data = typeof keyOrData === 'string' ? (rememberedData ?? {}) : keyOrData;
  const form = mock.useForm(copy(data)) as unknown as FormData;
  const defaults = shallowRef(copy(data));
  const current = () =>
    Object.fromEntries(Object.keys(defaults.value).map((key) => [key, copy(form[key])]));

  return Object.assign(form, {
    data: current,
    isDirty: computed(() => !sameFormValue(current(), defaults.value)),
    defaults: fn((values?: string | FormData, value?: unknown) => {
      defaults.value = {
        ...defaults.value,
        ...(typeof values === 'string' ? { [values]: copy(value) } : copy(values ?? current())),
      };
    }),
    reset: fn((...keys: string[]) => {
      const next = copy(defaults.value);
      Object.assign(
        form,
        keys.length ? Object.fromEntries(keys.map((key) => [key, next[key]])) : next,
      );
    }),
    setError: fn((errors: string | Record<string, string>, message?: string) => {
      form.errors = {
        ...(form.errors as object),
        ...(typeof errors === 'string' ? { [errors]: message } : errors),
      };
      form.hasErrors = true;
    }),
    clearErrors: fn(() => {
      form.errors = {};
      form.hasErrors = false;
    }),
    validator: () => ({ validate: fn() }),
  });
});

export default { ...mock, useForm, usePage };
