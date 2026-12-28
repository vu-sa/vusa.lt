import type { TrainingRow } from '@/Types/learning';

const fold = (text: string) =>
  text
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '')
    .toLowerCase();

/** Trainings matching every word of the query by name, unit or date, under their year; the server's order is kept. */
export function groupTrainingsByYear(
  trainings: TrainingRow[],
  query = '',
): { year: string; trainings: TrainingRow[] }[] {
  const words = fold(query).split(/\s+/).filter(Boolean);
  const years: { year: string; trainings: TrainingRow[] }[] = [];

  for (const training of trainings) {
    const text = fold(`${training.title} ${training.tenant ?? ''} ${training.date}`);
    if (!words.every((word) => text.includes(word))) continue;

    const year = training.date.slice(0, 4);
    if (years.at(-1)?.year !== year) years.push({ year, trainings: [] });
    years.at(-1)!.trainings.push(training);
  }

  return years;
}
