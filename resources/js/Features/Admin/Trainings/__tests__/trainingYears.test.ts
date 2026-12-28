import { describe, expect, it } from 'vite-plus/test';

import { trainings } from '@/mocks/learningFixtures';

import { groupTrainingsByYear } from '../trainingYears';

const ids = (query?: string) =>
  groupTrainingsByYear(trainings, query).map((group) => [
    group.year,
    group.trainings.map((training) => training.id),
  ]);

describe('groupTrainingsByYear', () => {
  it('puts trainings under their year in the given order', () => {
    expect(ids()).toEqual([
      ['2026', ['training-autumn', 'training-mif']],
      ['2025', ['training-spring']],
    ]);
  });

  it('matches every word by name, unit or date, ignoring accents', () => {
    expect(ids('atstovu 2026')).toEqual([['2026', ['training-autumn', 'training-mif']]]);
    expect(ids('mif')).toEqual([['2026', ['training-mif']]]);
    expect(ids('derybu 2026')).toEqual([]);
  });
});
