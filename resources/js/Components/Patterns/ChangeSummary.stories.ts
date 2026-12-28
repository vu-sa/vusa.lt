import preview from '#storybook/preview';

import ChangeSummary from './ChangeSummary.vue';

/**
 * What an action will and won't do, for one whose name could suggest more than it does.
 * For a yes or no before a single consequence, use the confirm dialog's description.
 */
const meta = preview.meta({
  title: 'Admin UI/Overlays/Change summary',
  component: ChangeSummary,
  globals: { surface: 'admin' },
  args: {
    changes: ['Abiejų institucijų puslapiuose matysis, kuri kurios veiklą tęsia ir nuo kada.'],
    stays: [
      'Nariai, pareigybės ir posėdžiai liks ankstesnėje institucijoje.',
      'Prieigos prie kitos institucijos niekas negaus.',
    ],
    docsHref: '/gidas/visak/institucijos#pertvarkymas',
  },
});

export default meta;

export const Default = meta.story();
