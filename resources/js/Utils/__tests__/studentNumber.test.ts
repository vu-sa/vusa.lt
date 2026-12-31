import { describe, expect, it } from 'vite-plus/test';

import { hasStudentNumber } from '@/Utils/studentNumber';

describe('hasStudentNumber', () => {
  it.each(['Anglų kalba, 2099999', 'Fizika (1999999)'])('finds one in "%s"', (text) => {
    expect(hasStudentNumber(null, text)).toBe(true);
  });

  it.each(['Pagal nutarimą 150000-TP-7-1', 'Kursas 20250901', 'LT-10222', '+37060000000', ''])(
    'finds none in "%s"',
    (text) => {
      expect(hasStudentNumber(text, undefined)).toBe(false);
    },
  );
});
