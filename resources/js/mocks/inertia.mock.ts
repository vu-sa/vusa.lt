import { vi } from 'vite-plus/test';

import { createInertiaMock } from './createInertiaMock';
import { defaultMockPage } from './defaultPageProps';

const mock = createInertiaMock((implementation) => vi.fn(implementation));

export const {
  useRemember,
  usePoll,
  router,
  http,
  useForm,
  useHttp,
  Head,
  Link,
  Deferred,
  WhenVisible,
  InfiniteScroll,
} = mock;

export const usePage = vi.fn(defaultMockPage);

export default { ...mock, usePage };
