# Storybook 11 Story Templates

The rules are in [CLAUDE.md](CLAUDE.md); these are shapes to copy. Add each new title to `.storybook/taxonomy.ts`.

Standard CSF 4 Factory templates for `vusa.lt` stories.

## Standard Component Story

```typescript
import preview from '#storybook/preview';

import MyComponent from './MyComponent.vue'; // <!-- ref-ignore -->

/** What it is. When to use it. What to use instead. */
const meta = preview.meta({
  title: 'Admin UI/Overlays/My component', // <!-- ref-ignore -->
  component: MyComponent,
  globals: { surface: 'admin' }, // use 'public' for Public/*, omit for Shared/*
  argTypes: {
    variant: { control: 'inline-radio', options: ['default', 'outline'] },
  },
  args: {
    title: 'Pavadinimas',
    variant: 'default',
  },
});

export default meta;

export const Default = meta.story();

export const Outline = meta.story({
  args: { variant: 'outline' },
});
```

## Story with Inertia Page Props & Interaction Test

```typescript
import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import { withPageProps } from '@/mocks/withPageProps';

import MyWidget from './MyWidget.vue'; // <!-- ref-ignore -->

const meta = preview.meta({
  title: 'Public/Chrome/My widget', // <!-- ref-ignore -->
  component: MyWidget,
  globals: { surface: 'public' },
  decorators: [
    withPageProps({
      app: { subdomain: 'www', name: 'VU SA', path: 'lt' },
      auth: { user: null, can: {} },
    }),
  ],
  args: {
    label: 'Ieškoti',
  },
});

export default meta;

export const Default = meta.story();

export const Interactive = meta.story({
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('button', { name: 'Ieškoti' }));
    await expect(await canvas.findByRole('status')).toBeVisible();
  },
});
```

## Whole Page with a State Control

```typescript
const meta = preview.type<{ args: { state: 'results' | 'loading' | 'empty' } }>().meta({
  ...publicPage({ component: 'Public/MyPage' }), // or adminPage({ routeName: 'news.index' })
  title: 'Public/Pages/My page', // <!-- ref-ignore -->
  component: MyPage,
  globals: { surface: 'public' },
  argTypes: { state: { control: 'inline-radio', options: ['results', 'loading', 'empty'] } },
  args: { state: 'results' },
  render: renderPage<{ state: string }>(MyPage, {
    props: ({ state }) => ({ items: state === 'results' ? items : [] }),
    apiRoutes: ({ state }) =>
      publicSearchRoutes(state === 'loading' ? 'pending' : { public_news: documents }),
  }),
});
```

## Multi-Component Group with Story-Only Controls & Dark A11y Check

```typescript
import preview from '#storybook/preview';

import MainPart from './MainPart.vue'; // <!-- ref-ignore -->
import SubPart from './SubPart.vue'; // <!-- ref-ignore -->

interface GroupArgs {
  tone: 'neutral' | 'attention' | 'danger';
}

const meta = preview.type<{ args: GroupArgs }>().meta({
  title: 'Admin UI/Record parts/My group', // <!-- ref-ignore -->
  component: MainPart,
  subcomponents: { SubPart },
  globals: { surface: 'admin' },
  argTypes: {
    tone: { control: 'inline-radio', options: ['neutral', 'attention', 'danger'] },
  },
  args: { tone: 'neutral' },
});

export default meta;

export const Default = meta.story({
  render: (args) => ({
    components: { MainPart, SubPart },
    setup: () => ({ args }),
    template:
      '<div class="bg-background p-6"><MainPart :tone="args.tone"><SubPart /></MainPart></div>',
  }),
});

/** Runs in `npx vp run test:storybook` for dark contrast; hidden from sidebar & Docs. */
export const DarkCheck = Default.extend({ tags: ['dark-check'], globals: { theme: 'dark' } });
```

An extension inherits its parent's play. If the variant needs extra steps, override `play` and call the parent's public `play(context)` before those steps.
