/** VU, the former Šiauliai University and VU Business School; RegistryCsv reads the same three. */
const INSTITUTION_CODES = ['211950810', '111951345', '111966429'];

/** Keeps the header and VU's rows: the national file is 4 MB and web servers often refuse more than 1 MB. */
export function registryExcerpt(csv: string): string {
  const records: string[] = [];
  let open = '';

  for (const line of csv.split('\n')) {
    open = open === '' ? line : `${open}\n${line}`;
    // An odd number of quotes means the line break is inside a cell.
    if ((open.split('"').length - 1) % 2 === 0) {
      records.push(open);
      open = '';
    }
  }

  return records
    .filter(
      (record, index) => index === 0 || INSTITUTION_CODES.some((code) => record.includes(code)),
    )
    .join('\n');
}
