import { describe, expect, it } from 'vite-plus/test';
import { ref } from 'vue';

import { useTitleFromLink } from '@/Composables/useTitleFromLink';

describe('useTitleFromLink', () => {
  it('fills an empty title and follows the link until the editor writes their own', () => {
    const title = ref('');
    const fill = useTitleFromLink(
      () => title.value,
      (value) => {
        title.value = value;
      },
    );

    fill('Stipendijos');
    expect(title.value).toBe('Stipendijos');
    fill('Paskolos');
    expect(title.value).toBe('Paskolos');

    title.value = 'Pinigai studentams';
    fill('Parama');
    expect(title.value).toBe('Pinigai studentams');
  });
});
