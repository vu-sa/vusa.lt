import { describe, expect, it } from 'vite-plus/test';

import { deleteDialog } from '@/Utils/deleteDialog';

describe('deleteDialog', () => {
  it('asks by the name of the record and says it can be restored', () => {
    expect(deleteDialog('Stovykla')).toEqual({
      title: 'trash.delete_named',
      description: 'trash.moves_to_trash',
      confirmLabel: 'common.delete',
      destructive: true,
    });
  });

  it('never promises a trash for a record that has none', () => {
    expect(deleteDialog('Rezervacija', { irreversible: true })).toMatchObject({
      title: 'trash.delete_named',
      description: 'trash.irreversible',
    });
  });

  it('asks about the kind of record only while it has no name', () => {
    expect(deleteDialog('', { entity: 'banner' }).title).toBe('entity_actions.delete:banner?');
    expect(deleteDialog('Mugė', { entity: 'banner' }).title).toBe('trash.delete_named');
  });

  it('adds the consequence the reader cannot guess when deleting for good', () => {
    expect(deleteDialog('Anketa', { forever: true, note: 'Ir atsakymai.' })).toMatchObject({
      title: 'trash.delete_named_forever',
      description: 'trash.irreversible Ir atsakymai.',
      confirmLabel: 'trash.delete_forever',
    });
  });
});
