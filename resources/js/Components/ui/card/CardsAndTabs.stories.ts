import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/tabs';

import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
  type CardHeaderVariants,
  type CardVariants,
} from '.';

interface CardStoryArgs {
  variant: NonNullable<CardVariants['variant']>;
  size: NonNullable<CardHeaderVariants['size']>;
}

/**
 * Token-driven card containers and horizontal tabs used to group related content inside panels and workbenches.
 * Use Patterns/SectionCard for standard titled page panels and Patterns/PageTabs for sticky page-level views.
 */
const meta = preview.type<{ args: CardStoryArgs }>().meta({
  title: 'Admin UI/Page layouts/Cards and tabs',
  component: Card,
  subcomponents: {
    CardAction,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
  },
  globals: { surface: 'admin' },
  argTypes: {
    variant: { control: 'inline-radio', options: ['default', 'surface', 'interactive', 'ghost'] },
    size: { control: 'inline-radio', options: ['default', 'compact', 'sm'] },
  },
  args: {
    variant: 'default',
    size: 'default',
  },
  parameters: { controls: { include: ['variant', 'size'] } },
});

export default meta;

export const Default = meta.story({
  render: (args) => ({
    components: { Button, Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle },
    setup: () => ({ args }),
    template: `
      <div class="max-w-md bg-background p-6">
        <Card :variant="args.variant">
          <CardHeader :size="args.size">
            <CardTitle>MIF tarybos posėdis</CardTitle>
            <CardDescription>Kitas suplanuotas posėdis vyks po 6 dienų.</CardDescription>
          </CardHeader>
          <CardContent :size="args.size" class="text-sm text-muted-foreground">
            Darbotvarkėje jau įkelti 3 klausimai ir pridėtas ankstesnio posėdžio protokolas.
          </CardContent>
          <CardFooter class="justify-end gap-2 px-6 pb-6">
            <Button type="button" variant="outline" size="sm" voice="sentence">Peržiūrėti</Button>
          </CardFooter>
        </Card>
      </div>
    `,
  }),
});

export const AllCardVariants = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { Card, CardContent, CardDescription, CardHeader, CardTitle },
    setup: () => ({
      variants: [
        {
          variant: 'default',
          label: 'Numatytoji (default)',
          text: 'Pagrindinis panelės fonas su kraštine.',
        },
        {
          variant: 'surface',
          label: 'Įgilinta (surface)',
          text: 'Ramesnis fonas antrinei informacijai.',
        },
        {
          variant: 'interactive',
          label: 'Paspaudžiama (interactive)',
          text: 'Paryškėja užvedus pelę.',
        },
        {
          variant: 'ghost',
          label: 'Be rėmelio (ghost)',
          text: 'Skaidrus konteineris be kraštinės.',
        },
      ] as const,
    }),
    template: `
      <div class="grid gap-4 bg-background p-6 sm:grid-cols-2">
        <Card v-for="item in variants" :key="item.variant" :variant="item.variant">
          <CardHeader size="compact">
            <CardTitle>{{ item.label }}</CardTitle>
            <CardDescription>{{ item.text }}</CardDescription>
          </CardHeader>
          <CardContent size="compact" class="text-sm text-muted-foreground">
            Pavyzdinis kortelės turinys.
          </CardContent>
        </Card>
      </div>
    `,
  }),
});

export const TabsSection = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { Tabs, TabsContent, TabsList, TabsTrigger },
    template: `
      <div class="max-w-lg bg-background p-6 text-foreground">
        <Tabs default-value="header">
          <TabsList>
            <TabsTrigger value="header">Viršutinė navigacija</TabsTrigger>
            <TabsTrigger value="footer">Poraštė</TabsTrigger>
            <TabsTrigger value="archive" disabled>Archyvas</TabsTrigger>
          </TabsList>
          <TabsContent value="header" class="border border-border p-4 text-sm text-muted-foreground">
            Pagrindinės meniu skiltys ir stulpeliai svetainės viršuje.
          </TabsContent>
          <TabsContent value="footer" class="border border-border p-4 text-sm text-muted-foreground">
            Nuorodų stulpeliai rodomi kiekvieno puslapio apačioje.
          </TabsContent>
        </Tabs>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const footerTab = canvas.getByRole('tab', { name: 'Poraštė' });
    await userEvent.click(footerTab);
    await expect(footerTab).toHaveAttribute('aria-selected', 'true');
    await expect(canvas.getByText(/Nuorodų stulpeliai/)).toBeVisible();
  },
});
