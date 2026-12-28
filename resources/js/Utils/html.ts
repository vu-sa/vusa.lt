export function stripHtml(html?: string | null): string {
  if (!html) return '';

  const template = document.createElement('template');
  template.innerHTML = html;
  template.content.querySelectorAll('script,style').forEach((element) => element.remove());
  return template.content.textContent ?? '';
}

/** Whether a reader would see anything: an emptied editor still holds `<p></p>`. */
export function hasVisibleContent(html?: string | null): boolean {
  return /<(?:img|iframe)\b/i.test(html ?? '') || stripHtml(html).trim() !== '';
}
