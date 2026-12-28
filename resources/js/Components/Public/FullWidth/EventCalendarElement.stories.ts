import { expect, within } from 'storybook/test';
import { computed, type Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { upcomingCalendarEvents } from '@/mocks/publicContentFixtures';
import { publicStage } from '@/mocks/publicPageStory';

import EventCalendarElement from './EventCalendarElement.vue';

interface CalendarBlockArgs {
  title: string;
  eyebrow: string;
  resolved: { type: string; items: typeof upcomingCalendarEvents } | undefined;
}

/**
 * The `calendar` rich-content band: upcoming events from server resolution, or client fetch
 * fallback showing loading skeletons and error recovery.
 */
const meta = preview.type<{ args: CalendarBlockArgs }>().meta({
  title: 'Public/Blocks/Calendar',
  component: EventCalendarElement as Component,
  globals: { surface: 'public' },
  decorators: [publicStage()],
  argTypes: {
    title: { control: 'text', description: 'Authored section title (empty falls back to default)' },
    eyebrow: { control: 'text', description: 'Authored kicker above the title' },
  },
  args: {
    title: '',
    eyebrow: '',
    resolved: { type: 'calendar', items: upcomingCalendarEvents },
  },
  parameters: {
    layout: 'fullscreen',
    controls: { include: ['title', 'eyebrow'] },
    docs: { story: { inline: false, height: '560px' } },
  },
  render: (args) => ({
    components: { EventCalendarElement },
    setup() {
      const element = computed(() => ({
        json_content: { title: args.title, eyebrow: args.eyebrow },
        options: null,
      }));

      return { args, element };
    },
    template: `
      <div class="rc-canvas overflow-x-clip" style="--rc-measure: 44rem">
        <EventCalendarElement :element="element" :resolved="args.resolved" />
      </div>
    `,
  }),
});

export default meta;

export const Events = meta.story();

export const Empty = meta.story({
  args: { resolved: { type: 'calendar', items: [] } },
  parameters: {
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '320px' } },
  },
});

export const Pending = meta.story({
  args: { resolved: undefined },
  parameters: {
    apiRoutes: { 'api.v1.tenants.calendar.index': 'pending' },
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '480px' } },
  },
});

export const Failed = meta.story({
  args: { resolved: undefined },
  parameters: {
    apiRoutes: { 'api.v1.tenants.calendar.index': 'failed' },
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '380px' } },
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await expect(
      await within(canvasElement).findByRole('button', { name: 'Bandyti dar kartą' }),
    ).toBeVisible();
  },
});

export const Phone = meta.story({ ...phoneStory });
