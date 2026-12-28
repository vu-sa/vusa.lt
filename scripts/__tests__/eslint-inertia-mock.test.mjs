// @vitest-environment node

import { Linter } from 'eslint';
import { describe, expect, it } from 'vite-plus/test';

import { inertiaMockPlugin } from '../eslint-inertia-mock.mjs';

function lint(code) {
  return new Linter()
    .verify(code, {
      plugins: { 'inertia-mock': inertiaMockPlugin },
      rules: { 'inertia-mock/require-shared-factory': 'error' },
    })
    .map((message) => message.messageId ?? message.message);
}

describe('inertia-mock/require-shared-factory', () => {
  it('rejects custom factories for Inertia', () => {
    expect(lint("vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({}) }));")).toEqual([
      'sharedFactory',
    ]);
    expect(lint("vi.mock('@inertiajs/vue3', localFactory);")).toEqual(['sharedFactory']);
    expect(lint("vi.mock(import('@inertiajs/vue3'), () => import('./local.mock'));")).toEqual([
      'sharedFactory',
    ]);
  });

  it('accepts the shared factory and leaves other mocks alone', () => {
    expect(lint("vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));")).toEqual([]);
    expect(
      lint("vi.mock(import('@inertiajs/vue3'), () => import('@/mocks/inertia.mock'));"),
    ).toEqual([]);
    expect(lint("vi.mock('vue-sonner', () => ({}));")).toEqual([]);
  });
});
