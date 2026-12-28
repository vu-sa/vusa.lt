const STORYBOOK_PARAMETERS = ['id', 'viewMode', 'args', 'globals'];

/**
 * Lists write their filters into the address, which would follow the reader to the next story or state.
 * Call at setup; the result puts the page's parameters back as they were and leaves Storybook's own alone.
 */
export function trackPageAddress(): () => void {
  const original = new URL(window.location.href).searchParams;

  return () => {
    const url = new URL(window.location.href);
    const pageParameters = (parameters: URLSearchParams) =>
      [...parameters].filter(([key]) => !STORYBOOK_PARAMETERS.includes(key));

    pageParameters(url.searchParams).forEach(([key]) => url.searchParams.delete(key));
    pageParameters(original).forEach(([key, value]) => url.searchParams.append(key, value));
    window.history.replaceState(window.history.state, '', url);
  };
}
