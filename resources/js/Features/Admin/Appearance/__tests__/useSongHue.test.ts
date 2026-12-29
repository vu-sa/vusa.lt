import { expect, it } from 'vite-plus/test';

import { createSongTurn, hueOf, SONG_HUES } from '../useSongHue';

const songs = Array.from({ length: 60 }, (_, i) => `Artist ${i * 7} - Song ${i}`);

it('gives a song its own colour, and uses all of them', () => {
  expect(hueOf('Wu-Tang Clan - Tearz')).toBe(hueOf('Wu-Tang Clan - Tearz'));
  expect(new Set(songs.map((song) => hueOf(song))).size).toBe(SONG_HUES.length);
});

it('never keeps the colour of the song before', () => {
  let hue: number | undefined;
  for (const song of songs) {
    const next = hueOf(song, hue);
    expect(next).not.toBe(hue);
    hue = next;
  }
});

/** The second in which the colour turns, for a song named at `named` and a beat known as `nods` says. */
const turnsAt = (named: number, nods: (second: number) => boolean) => {
  const turn = createSongTurn();
  const due: number[] = [];
  for (let second = 0; second < 120; second++) {
    if (second === named) turn.name(second * 1000);
    if (turn.isDue(nods(second), second * 1000)) due.push(second);
  }
  return due;
};

it('turns when the beat of the new song is learnt', () => {
  expect(turnsAt(50, (second) => second < 54 || second >= 61)).toEqual([61]);
});

it('turns at once when the beat was learnt just before the station named the song', () => {
  expect(turnsAt(50, (second) => second < 35 || second >= 42)).toEqual([50]);
});

it('does not wait for ever when there is no new beat', () => {
  expect(turnsAt(50, () => true)).toEqual([70]);
  expect(turnsAt(5, () => true)).toEqual([25]);
  expect(turnsAt(50, () => false)).toEqual([70]);
});
