import { expect, it } from 'vite-plus/test';

import { searchPaletteRecords, type PaletteRecord } from '../paletteRecords';

const record = (id: string, title: string, alt: string | null = null): PaletteRecord => ({
  id,
  key: 'tags',
  title,
  alt,
  url: `/${id}`,
});
const records = [
  record('1', 'Fakulteto taryba', 'Faculty council'),
  record('2', 'Tarybų žymos'),
  record('3', 'Studijų programa'),
];
const ids = (query: string, limit?: number) =>
  searchPaletteRecords(records, query, limit).map(({ id }) => id);

it('finds a record by either name, without diacritics, names that start with the query first', () => {
  expect(ids('taryb')).toEqual(['2', '1']);
  expect(ids('council')).toEqual(['1']);
  expect(ids('ZYMOS taryb')).toEqual(['2']);
  expect(ids('taryb', 1)).toEqual(['2']);
});

it('stays out of the way until two letters are typed', () => {
  expect(ids('t')).toEqual([]);
  expect(ids(' ')).toEqual([]);
});
