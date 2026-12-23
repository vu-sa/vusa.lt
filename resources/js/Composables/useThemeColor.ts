/** `--background` of each theme (surface-palette.css) as hex; also inlined in app.blade.php. Any other colour shows as a band above the page. */
const DARK_THEME_COLOR = '#090807';
const LIGHT_THEME_COLOR = '#f5f3ef';

function syncThemeColor(isDark = document.documentElement.classList.contains('dark')): void {
  const themeColor = document.querySelector<HTMLMetaElement>('meta[name="theme-color"]');

  if (!themeColor) {
    return;
  }

  const content = isDark ? DARK_THEME_COLOR : LIGHT_THEME_COLOR;

  if (themeColor.content === content) {
    return;
  }

  // Reinsertion makes mobile browsers re-evaluate their surrounding UI in the same interaction.
  const replacement = themeColor.cloneNode() as HTMLMetaElement;
  replacement.content = content;
  themeColor.replaceWith(replacement);
}

export function applyThemeImmediately(isDark: boolean): void {
  document.documentElement.classList.toggle('dark', isDark);
  syncThemeColor(isDark);
}

export function initThemeColor(): void {
  syncThemeColor();

  new MutationObserver(() => syncThemeColor()).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['class'],
  });
}
