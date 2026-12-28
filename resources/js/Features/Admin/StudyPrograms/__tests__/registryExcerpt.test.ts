import { describe, expect, it } from 'vite-plus/test';

import { registryExcerpt } from '../registryExcerpt';

describe('registryExcerpt', () => {
  it('keeps the header and VU rows, including cells with line breaks', () => {
    expect(
      registryExcerpt(
        [
          'code,name,institution',
          '6211CX003,"Taikomoji',
          'chemija",211950810',
          '6211AX001,Matematika,111950396',
          '6121BX009,"Programų ""sistemos""",111951345',
          '',
        ].join('\n'),
      ),
    ).toBe(
      'code,name,institution\n6211CX003,"Taikomoji\nchemija",211950810\n6121BX009,"Programų ""sistemos""",111951345',
    );
  });
});
