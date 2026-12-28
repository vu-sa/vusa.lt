import { describe, expect, it } from 'vite-plus/test';

import { pageLayoutText, type PdfTextItem } from '../pdfLayoutText';

const item = (str: string, x: number, y: number, width = str.length * 5): PdfTextItem => ({
  str,
  transform: [10, 0, 0, 10, x, y],
  width,
  height: 10,
});

describe('pageLayoutText', () => {
  it('puts a heading drawn last back above the rows it heads', () => {
    expect(
      pageLayoutText([
        item('1', 20, 700),
        item('6211CX003 Chemija', 40, 700),
        item('NL (D)', 300, 700),
        item('CHEMIJOS IR GEOMOKSLŲ FAKULTETAS', 20, 714),
      ]),
    ).toBe('CHEMIJOS IR GEOMOKSLŲ FAKULTETAS\n1   6211CX003 Chemija   NL (D)');
  });

  it('keeps a code centred between two wrapped name lines on its own line', () => {
    expect(
      pageLayoutText([
        item('Socialinis darbas (jungtinė', 100, 706),
        item('6281JX006', 40, 700),
        item('programa)', 100, 694),
      ]),
    ).toBe('Socialinis darbas (jungtinė\n6281JX006\nprograma)');
  });

  it('marks a heading row the list left blank', () => {
    expect(
      pageLayoutText([
        item('Viešasis valdymas', 40, 700),
        item('Politika ir medijos', 40, 665),
        item('Teisė', 40, 648),
      ]),
    ).toBe('Viešasis valdymas\n---\nPolitika ir medijos\nTeisė');
  });

  it('joins fragments of one word and separates words', () => {
    expect(
      pageLayoutText([
        item('Che', 40, 700, 15),
        item('mija', 55, 700, 20),
        item('MA', 78, 700, 10),
      ]),
    ).toBe('Chemija MA');
  });
});
