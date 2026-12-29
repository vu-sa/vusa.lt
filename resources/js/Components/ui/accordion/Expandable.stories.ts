import { ChevronDown } from '@lucide/vue';
import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { inDocsFrame } from '@/mocks/overlayStory';

import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '.';

/**
 * `Accordion` for a list of sections that open under their own titles, `Collapsible` for one part shown on request.
 * Use FormPanel for collapsible settings in a form and PageTabs for views of equal weight.
 */
const meta = preview.meta({
  title: 'Admin UI/Page layouts/Expandable sections',
  component: Accordion,
  subcomponents: { AccordionItem, AccordionTrigger, AccordionContent, Collapsible },
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="max-w-xl p-6"><story /></div>' })],
  argTypes: {
    type: { control: 'inline-radio', options: ['single', 'multiple'] },
    collapsible: { control: 'boolean', if: { arg: 'type', eq: 'single' } },
  },
  args: { type: 'single', collapsible: true },
  parameters: { controls: { include: ['type', 'collapsible'] } },
  render: (args) => ({
    components: { Accordion, AccordionContent, AccordionItem, AccordionTrigger },
    setup: () => ({ args }),
    template: `
      <Accordion :key="args.type" :type="args.type" :collapsible="args.collapsible">
        <AccordionItem value="who">
          <AccordionTrigger>Kas gali dalyvauti posėdyje?</AccordionTrigger>
          <AccordionContent>Institucijos nariai ir pakviesti svečiai.</AccordionContent>
        </AccordionItem>
        <AccordionItem value="when">
          <AccordionTrigger>Kada skelbiama darbotvarkė?</AccordionTrigger>
          <AccordionContent>Likus ne mažiau kaip trims dienoms iki posėdžio.</AccordionContent>
        </AccordionItem>
        <AccordionItem value="where" disabled>
          <AccordionTrigger>Kur rasti protokolą?</AccordionTrigger>
          <AccordionContent>Prie posėdžio dokumentų.</AccordionContent>
        </AccordionItem>
      </Accordion>
    `,
  }),
});

export default meta;

export const AccordionList = meta.story();

export const CollapsiblePart = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Button, ChevronDown, Collapsible, CollapsibleContent, CollapsibleTrigger },
    template: `
      <Collapsible v-slot="{ open }" class="grid gap-2">
        <CollapsibleTrigger as-child>
          <Button type="button" variant="ghost" voice="sentence" class="justify-self-start">
            Ankstesni posėdžiai
            <ChevronDown :class="['transition-transform', open && 'rotate-180']" aria-hidden="true" />
          </Button>
        </CollapsibleTrigger>
        <CollapsibleContent>
          <ul class="divide-y divide-border border-y border-border text-sm">
            <li class="py-2.5">MIF tarybos posėdis</li>
            <li class="py-2.5">Studijų programų komiteto posėdis</li>
          </ul>
        </CollapsibleContent>
      </Collapsible>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('button', { name: 'Ankstesni posėdžiai' }));
    await waitFor(() => expect(canvas.getByText('MIF tarybos posėdis')).toBeVisible());
  },
});

/** Arrows move between titles, skipping a disabled one; Enter opens. */
export const AccordionKeyboard = meta.story({
  tags: ['variant'],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    const canvas = within(canvasElement);
    const first = canvas.getByRole('button', { name: 'Kas gali dalyvauti posėdyje?' });
    const second = canvas.getByRole('button', { name: 'Kada skelbiama darbotvarkė?' });
    first.focus();
    await userEvent.keyboard('{Enter}');
    await waitFor(() => expect(first).toHaveAttribute('aria-expanded', 'true'));
    await userEvent.keyboard('{ArrowDown}');
    await expect(second).toHaveFocus();
    await userEvent.keyboard('{Enter}');
    await waitFor(() => expect(second).toHaveAttribute('aria-expanded', 'true'));
    await expect(first).toHaveAttribute('aria-expanded', 'false');
  },
});
