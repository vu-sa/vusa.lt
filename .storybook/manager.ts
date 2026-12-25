import { createElement } from 'react';
import { Select } from 'storybook/internal/components';
import { addons, types, useGlobals } from 'storybook/manager-api';

addons.setConfig({
  sidebar: {
    showRoots: true,
  },
});

interface GlobalSelectOptions {
  key: string;
  label: string;
  options: { value: string; title: string }[];
  /** Start of the story ids it is shown on. */
  root: string;
}

/** A toolbar select for one global, shown only where changing it does something. */
function addGlobalSelect({ key, label, options, root }: GlobalSelectOptions) {
  const id = `vusa/${key}`;

  function GlobalSelect() {
    const [globals, updateGlobals, storyGlobals] = useGlobals();

    return createElement(Select, {
      ariaLabel: label,
      size: 'small',
      disabled: key in storyGlobals,
      defaultOptions: globals[key] as string,
      options,
      onSelect: (value: unknown) => updateGlobals({ [key]: value }),
    });
  }

  addons.register(id, () => {
    addons.add(`${id}/select`, {
      type: types.TOOL,
      title: label,
      match: ({ storyId, viewMode }) => Boolean(storyId?.startsWith(root) && viewMode?.match(/^(story|docs)$/)),
      render: GlobalSelect,
    });
  });
}

// `Public/` and `Admin/` stories pin their surface, so only `Shared/` ones have a choice to offer.
addGlobalSelect({
  key: 'surface',
  label: 'Surface',
  root: 'shared-',
  options: [
    { value: 'public', title: 'Public' },
    { value: 'admin', title: 'Admin' },
  ],
});

addGlobalSelect({
  key: 'background',
  label: 'Background',
  root: 'admin-',
  options: [
    { value: 'plain', title: 'Plain' },
    { value: 'winter', title: 'Winter sky' },
    { value: 'snow', title: 'Winter sky, snowing' },
    { value: 'rain', title: 'Winter sky, raining' },
  ],
});
