import { describe, expect, it } from 'vite-plus/test';

import { groupIcons, searchIcons } from '@/Utils/fluentIconCatalogue';

const icons = groupIcons([
  'calendar-16-regular',
  'calendar-20-regular',
  'calendar-24-filled',
  'calendar-clock-20-regular',
  'home-24-regular',
  'home-48-filled',
  'home-28-filled',
  'something-odd',
]);

describe('fluentIconCatalogue', () => {
  it('folds sizes and styles into one entry, at the size closest to the menu', () => {
    expect(icons.map((icon) => icon.base)).toEqual(['calendar', 'calendar-clock', 'home']);
    expect(icons[0]!.names).toEqual({
      regular: 'calendar-20-regular',
      filled: 'calendar-24-filled',
    });
    expect(icons[2]!.names.filled).toBe('home-28-filled');
  });

  it('finds common icons by Lithuanian words, with or without diacritics', () => {
    expect(searchIcons(icons, 'kalendorius').map((icon) => icon.base)).toEqual(['calendar']);
    expect(searchIcons(icons, 'pradzia').map((icon) => icon.base)).toEqual(['home']);
  });

  it('puts the exact name first and lists every icon for a blank search, common ones first', () => {
    expect(searchIcons(icons, 'calendar').map((icon) => icon.base)).toEqual([
      'calendar',
      'calendar-clock',
    ]);
    expect(searchIcons(icons, '').map((icon) => icon.base)).toEqual([
      'home',
      'calendar',
      'calendar-clock',
    ]);
  });
});
