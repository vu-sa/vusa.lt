import { expect, it } from 'vite-plus/test';

import { linkEnds } from '../linkSentence';

it('names the seeing side first, whichever way the arrow was drawn', () => {
  const sides = {
    subject: 'institution',
    recordName: 'Taryba',
    otherName: 'Senatas',
    mutual: false,
  } as const;

  expect(linkEnds({ ...sides, direction: 'outgoing' })).toEqual({
    seer: 'Taryba',
    seen: 'Senatas',
  });
  expect(linkEnds({ ...sides, direction: 'incoming' })).toEqual({
    seer: 'Senatas',
    seen: 'Taryba',
  });
});
