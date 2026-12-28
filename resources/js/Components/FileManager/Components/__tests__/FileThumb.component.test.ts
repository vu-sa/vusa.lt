import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import FileThumb from '../FileThumb.vue';

const render = (name: string) =>
  mount(FileThumb, { props: { path: `public/files/${name}`, name } });

describe('FileThumb', () => {
  it('shows a PDF by its first page, and by its icon when the server has no page', async () => {
    const wrapper = render('tvarka.pdf');
    expect(wrapper.get('img').attributes('src')).toContain('files.thumbnail');

    await wrapper.get('img').trigger('error');

    expect(wrapper.find('img').exists()).toBe(false);
    expect(wrapper.find('svg').exists()).toBe(true);
  });

  it('retries the original image once before falling back to the icon', async () => {
    const wrapper = render('nuotrauka.jpg');

    await wrapper.get('img').trigger('error');
    expect(wrapper.get('img').attributes('src')).toBe('/uploads/files/nuotrauka.jpg');

    await wrapper.get('img').trigger('error');
    expect(wrapper.find('img').exists()).toBe(false);
  });
});
