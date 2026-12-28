import { describe, expect, it } from 'vite-plus/test';

import { dropExpiredNotes } from '../../changelogEntries.ts';

const note = (date: string, title: string) =>
  `<ChangelogNote date="${date}" title="${title}">\n\nNaujiena.\n\n</ChangelogNote>`;

describe('dropExpiredNotes', () => {
  const now = new Date('2026-12-28T12:00:00Z');

  it('keeps a note for 60 days and drops it on the next', () => {
    const page = [
      'Prieš.',
      note('2026-10-28', 'Sena'),
      'Tarp.',
      note('2026-10-29', 'Nauja'),
      'Po.',
    ].join('\n\n');

    expect(dropExpiredNotes(page, now)).toBe(
      ['Prieš.', '', 'Tarp.', note('2026-10-29', 'Nauja'), 'Po.'].join('\n\n'),
    );
  });

  it('stops at the end of a self-closing note', () => {
    const page = [
      '<ChangelogNote date="2026-10-01" title="Sena" />',
      'Taisyklė.',
      note('2026-12-01', 'Nauja'),
    ].join('\n\n');

    expect(dropExpiredNotes(page, now)).toBe(
      ['', 'Taisyklė.', note('2026-12-01', 'Nauja')].join('\n\n'),
    );
  });
});
