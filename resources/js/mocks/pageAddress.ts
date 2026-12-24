const STORYBOOK_PARAMETERS = ['id', 'viewMode', 'args', 'globals'];

/**
 * Lists write their filters into the address, which would follow the reader to the next story or state.
 * Call at setup; the result removes whatever the page added and leaves Storybook's own parameters alone.
 */
export function trackPageAddress(): () => void {
  const own = new Set([...new URL(window.location.href).searchParams.keys(), ...STORYBOOK_PARAMETERS]);

  return () => {
    const url = new URL(window.location.href);
    [...url.searchParams.keys()].filter(key => !own.has(key)).forEach(key => url.searchParams.delete(key));
    window.history.replaceState(window.history.state, '', url);
  };
}
