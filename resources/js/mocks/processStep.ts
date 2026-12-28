import type { Decorator } from '@storybook/vue3-vite';

export interface ProcessStep {
  /** The story's id, which its export name decides: `RelationshipSetUp` → `relationship-set-up`. */
  id: string;
  title: string;
  who: string;
}

const href = (group: string, step?: ProcessStep) =>
  step ? `?path=/story/${group}--${step.id}` : undefined;

/**
 * A strip above every story of a process: which step this is, who is looking, and the way to its neighbours.
 * `guide` is the page in `docs/darbu-eigos/` that owns the step ids (`DocProcessContractTest`).
 */
export const processSteps =
  (group: string, guide: string, steps: ProcessStep[]): Decorator =>
  (_story, { id }) => {
    const index = steps.findIndex((step) => id === `${group}--${step.id}`);
    const link = 'inline-flex min-h-11 items-center px-2 underline underline-offset-4';

    return {
      setup: () => ({
        step: steps[index],
        number: index + 1,
        count: steps.length,
        previous: href(group, steps[index - 1]),
        next: href(group, steps[index + 1]),
        guideHref: `https://www.vusa.lt/gidas/darbu-eigos/${guide}#${steps[index]?.id}`,
        link,
      }),
      template: `
      <div>
        <nav aria-label="Process" class="flex flex-wrap items-center justify-between gap-x-6 border-b border-border bg-card px-4 text-sm text-foreground">
          <p class="py-2"><span class="tabular-nums text-muted-foreground">{{ number }} / {{ count }}</span> · <strong>{{ step?.title }}</strong> · {{ step?.who }}</p>
          <p class="flex">
            <a :href="guideHref" target="_blank" rel="noopener" :class="link">Guide</a>
            <a v-if="previous" :href="previous" target="_top" :class="link">← Previous</a>
            <a v-if="next" :href="next" target="_top" :class="link">Next →</a>
          </p>
        </nav>
        <story />
      </div>`,
    };
  };
