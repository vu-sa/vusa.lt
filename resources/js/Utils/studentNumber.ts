/** Seven digits starting with the entry year, as in `App\Rules\NoStudentNumber`. */
export function hasStudentNumber(...texts: Array<string | null | undefined>): boolean {
  return texts.some((text) => /(?<!\d)[12]\d{6}(?!\d)/.test(text ?? ''));
}
