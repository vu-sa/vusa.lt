import { mount } from '@vue/test-utils';
import { expect, it } from 'vite-plus/test';

import OrnamentChooser from '../panel/OrnamentChooser.vue';

it('takes the class that hides it behind the other phone tab', () => {
  const wrapper = mount(OrnamentChooser, {
    props: { kind: 'bulb', color: null, allowedKinds: ['bulb'] },
    attrs: { class: 'max-md:hidden' },
  });

  expect(wrapper.get('[data-slot="ornament-chooser"]').classes()).toContain('max-md:hidden');
});
