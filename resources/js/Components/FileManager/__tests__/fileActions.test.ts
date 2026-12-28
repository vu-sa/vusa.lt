import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { downloadPaths } from '../fileActions';

describe('downloadPaths', () => {
  const clicked: { href: string; download: string }[] = [];

  beforeEach(() => {
    clicked.length = 0;
    vi.stubGlobal('route', (name: string) => `/mock/${name}`);
    vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(function (
      this: HTMLAnchorElement,
    ) {
      clicked.push({ href: this.href, download: this.download });
    });
    URL.createObjectURL = vi.fn(() => 'blob:zip');
    URL.revokeObjectURL = vi.fn();
  });

  afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
  });

  it('downloads a single file as it is', async () => {
    const request = vi.fn();
    vi.stubGlobal('fetch', request);

    await downloadPaths(['public/files/tvarka.pdf']);

    expect(request).not.toHaveBeenCalled();
    expect(clicked).toMatchObject([{ download: 'tvarka.pdf' }]);
  });

  it('downloads several files once, as the zip the server names', async () => {
    const request = vi.fn().mockResolvedValue(
      new Response('zip', {
        headers: { 'Content-Disposition': 'attachment; filename=failai-2026-12-25-1430.zip' },
      }),
    );
    vi.stubGlobal('fetch', request);

    await downloadPaths(['public/files/a.pdf', 'public/files/b.pdf']);

    expect(JSON.parse(request.mock.calls[0]![1].body)).toEqual({
      paths: ['public/files/a.pdf', 'public/files/b.pdf'],
    });
    expect(clicked).toEqual([{ href: 'blob:zip', download: 'failai-2026-12-25-1430.zip' }]);
  });

  it('passes on why the server refused', async () => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValue(new Response(JSON.stringify({ message: 'Per daug' }), { status: 422 })),
    );

    await expect(downloadPaths(['public/files/a.pdf', 'public/files/b.pdf'])).rejects.toThrow(
      'Per daug',
    );
    expect(clicked).toEqual([]);
  });
});
