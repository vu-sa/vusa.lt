import { createElement } from 'react';
import { Select } from 'storybook/internal/components';
import { addons, types, useGlobals } from 'storybook/manager-api';

addons.setConfig({
  sidebar: {
    showRoots: true,
  },
});

/** `Public/` and `Admin/` stories pin their surface, so only `Shared/` ones have a choice to offer. */
function SurfaceSelect() {
  const [globals, updateGlobals, storyGlobals] = useGlobals();

  return createElement(Select, {
    ariaLabel: 'Surface',
    size: 'small',
    disabled: 'surface' in storyGlobals,
    defaultOptions: globals.surface as string,
    options: [
      { value: 'public', title: 'Public' },
      { value: 'admin', title: 'Admin' },
    ],
    onSelect: (surface: unknown) => updateGlobals({ surface }),
  });
}

addons.register('vusa/surface', () => {
  addons.add('vusa/surface/select', {
    type: types.TOOL,
    title: 'Surface',
    match: ({ storyId, viewMode }) => Boolean(storyId?.startsWith('shared-') && viewMode?.match(/^(story|docs)$/)),
    render: SurfaceSelect,
  });
});
