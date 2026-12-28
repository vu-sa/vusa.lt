import * as icons from '@storybook/icons';
import { createElement } from 'react';
import { Select } from 'storybook/internal/components';
import { addons, types, useGlobals } from 'storybook/manager-api';

import { taxonomy } from './taxonomy';

/** Storybook's own id for a title: `Admin UI/Form fields` → `admin-ui-form-fields`. */
const titleId = (title: string) => title.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, '-');

const groupIcons = new Map(
  Object.entries(taxonomy).flatMap(([root, groups]) =>
    Object.entries(groups).map(([group, { icon }]) => [titleId(`${root}/${group}`), icon] as const),
  ),
);

interface SidebarItem {
  id: string;
  type: string;
  name: string;
  tags?: string[];
  exportName?: string;
}

function sidebarIcon({ id, type, name, tags, exportName }: SidebarItem): string | undefined {
  if (type === 'group') return groupIcons.get(id);
  if (type === 'component') {
    if (name.endsWith(' list')) return 'ListUnorderedIcon';
    if (name.endsWith(' form')) return 'FormIcon';
  }
  if (type === 'story') {
    if (exportName?.endsWith('Phone')) return 'MobileIcon';
    if (tags?.includes('play-fn')) return 'PlayHollowIcon';
  }
  return undefined;
}

addons.setConfig({
  sidebar: {
    showRoots: true,
    // `manager-head.html` hides Storybook's own icon beside a `data-story-icon`.
    renderLabel: (item) => {
      const icon = sidebarIcon(item as SidebarItem);
      if (!icon) return item.name;

      return createElement(
        'span',
        { 'data-story-icon': item.type },
        createElement(icons[icon as keyof typeof icons], { size: 14, 'aria-hidden': true }),
        item.name,
      );
    },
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
      match: ({ storyId, viewMode }) =>
        Boolean(storyId?.startsWith(root) && viewMode?.match(/^(story|docs)$/)),
      render: GlobalSelect,
    });
  });
}

// Every other root pins its surface, so only `Shared/` stories have a choice to offer.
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
  // Covers `admin-ui-` too.
  root: 'admin-',
  options: [
    { value: 'plain', title: 'Plain' },
    { value: 'winter', title: 'Winter sky' },
    { value: 'snow', title: 'Winter sky, snowing' },
    { value: 'rain', title: 'Winter sky, raining' },
  ],
});
