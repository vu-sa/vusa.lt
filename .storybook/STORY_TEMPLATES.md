# Storybook 11 Story Templates

Standard CSF 4 Factory templates for `vusa.lt` stories.

## Standard Component Story

```typescript
import preview from '#storybook/preview';

import MyComponent from './MyComponent.vue'; // <!-- ref-ignore -->

/** Brief description shown at the top of the component's Docs page. */
const meta = preview.meta({
  title: 'Admin/Patterns/MyComponent', // <!-- ref-ignore -->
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
  title: 'Public/MyWidget', // <!-- ref-ignore -->
  component: MyWidget,
  globals: { surface: 'public' },
  decorators: [
    withPageProps({
      app: { locale: 'lt', subdomain: 'www', name: 'VU SA', path: 'lt' },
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
    apiRoutes: ({ state }) => publicSearchRoutes(state === 'loading' ? 'pending' : { public_news: documents }),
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
  title: 'Admin/Patterns/MyGroup', // <!-- ref-ignore -->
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
  render: args => ({
    components: { MainPart, SubPart },
    setup: () => ({ args }),
    template: '<div class="bg-background p-6"><MainPart :tone="args.tone"><SubPart /></MainPart></div>',
  }),
});

/** Runs in `npm run test:storybook` for dark contrast; hidden from sidebar & Docs. */
export const DarkCheck = Default.extend({ tags: ['dark-check'], globals: { theme: 'dark' } });
```

An extension inherits its parent's play. If the variant needs extra steps, override `play` and call the parent's public `play(context)` before those steps.

## Quality Checklist

- Uses `#storybook/preview` (`preview.meta` + `meta.story`).
- Placed under `Shared/`, `Public/`, or `Admin/` with matching `globals.surface` pin.
- Sets `component:` when it shows a Vue component (and `subcomponents:` when showcasing sibling parts).
- Uses `args` (and `argTypes` where helpful) so Controls update the rendered preview live.
- Uses the `withPageProps(...)` decorator for `$page.props`.
- Uses `waitFor` / `findBy*` in `play` functions (never `setTimeout` sleeps or swallowed `catch` blocks).
- Uses project viewport names (`phone`, `tablet`, `laptop`, `desktop`) via `globals.viewport`.
- Uses `tags: ['dark-check']` for automated dark-mode a11y checks instead of cluttering the sidebar with `*Dark` duplicates.
