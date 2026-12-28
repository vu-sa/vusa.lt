import preview from '#storybook/preview';
import { HairlineList, SectionBand } from '@/Components/Public/Base';
import { phoneStory } from '@/mocks/phoneStory';

import EventRow from './EventRow.vue';

/** An event in a list: the home page's calendar, the event list block and topic pages. */
const meta = preview.meta({
  title: 'Public/Calendar/Event row',
  component: EventRow,
  globals: { surface: 'public' },
  argTypes: {
    title: { control: 'text' },
    eyebrow: { control: 'text' },
    location: { control: 'text' },
    allDay: { control: 'boolean' },
  },
  args: {
    title: '„AD ASTRA“ kviečia atrasti daugiau nei studijas',
    eyebrow: 'Festivalis',
    location: 'VU Didysis kiemas',
    allDay: false,
    date: '2026-09-04T09:00:00Z',
    href: '/lt/kalendorius/2026/ad-astra',
  },
  parameters: { controls: { include: ['title', 'eyebrow', 'location', 'allDay'] } },
  render: (args) => ({
    components: { EventRow, HairlineList, SectionBand },
    setup: () => ({ args }),
    template: `
      <SectionBand spacing="tight">
        <HairlineList as="ul">
          <li><EventRow v-bind="args" /></li>
          <li><EventRow title="Pirmakursių stovykla" date="2026-08-25T07:00:00Z" end-date="2026-08-27T15:00:00Z" location="Trakai" href="/lt/kalendorius/2026/stovykla" /></li>
          <li><EventRow title="Atvira diskusija apie studijų kokybę" date="2026-10-12T15:00:00Z" href="/lt/kalendorius/2026/diskusija" /></li>
        </HairlineList>
      </SectionBand>
    `,
  }),
});

export default meta;

export const Default = meta.story();

export const Phone = meta.story({ ...phoneStory, tags: ['variant'] });
