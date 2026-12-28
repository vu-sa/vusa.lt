import { describe, expect, it } from 'vite-plus/test';
// @vitest-environment node
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';

import TableOfContents from '../TableOfContents.vue';

// The SSR server has no `window`; reading it in setup sent every page with a contents list back to client rendering.
describe('TableOfContents without a window', () => {
  it('renders its links on the server', async () => {
    expect(typeof window).toBe('undefined');

    const app = createSSRApp({
      render: () => h(TableOfContents, { links: [{ title: 'Section one', href: '#one' }] }),
    });
    app.config.globalProperties.$t = (key: string) => key;

    expect(await renderToString(app)).toContain('href="#one"');
  });
});
