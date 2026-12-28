import { CircleCheck, CircleX, Info, TriangleAlert } from '@lucide/vue';
import { cva, type VariantProps } from 'class-variance-authority';
import type { Component } from 'vue';

export { default as Alert } from './Alert.vue';
export { default as AlertDescription } from './AlertDescription.vue';
export { default as AlertTitle } from './AlertTitle.vue';

/** The box of a message by tone, shared with `Patterns/RecordAlert`. */
export const noticeToneClass = {
  neutral: 'u-panel',
  info: 'border-status-info-border bg-status-info-surface/75 [backdrop-filter:var(--surface-blur)] [.a11y-contrast_&]:bg-status-info-surface',
  attention:
    'border-status-attention-border bg-status-attention-surface/75 [backdrop-filter:var(--surface-blur)] [.a11y-contrast_&]:bg-status-attention-surface',
  success:
    'border-status-success-border bg-status-success-surface/75 [backdrop-filter:var(--surface-blur)] [.a11y-contrast_&]:bg-status-success-surface',
  danger:
    'border-status-danger-border bg-status-danger-surface/75 [backdrop-filter:var(--surface-blur)] [.a11y-contrast_&]:bg-status-danger-surface',
} as const;

/** The icon of a message by tone. A neutral one has none. */
export const noticeToneIcon: Partial<Record<keyof typeof noticeToneClass, Component>> = {
  info: Info,
  attention: TriangleAlert,
  success: CircleCheck,
  danger: CircleX,
};

export const alertVariants = cva(
  [
    'relative grid w-full items-start gap-y-0.5 rounded-lg border px-4 py-3 text-sm text-foreground',
    'grid-cols-[0_1fr] has-[>svg]:grid-cols-[calc(var(--spacing)*4)_1fr] has-[>svg]:gap-x-3 [&>svg]:size-4 [&>svg]:translate-y-0.5',
  ],
  {
    variants: {
      variant: {
        default: noticeToneClass.neutral,
        info: [noticeToneClass.info, '[&>svg]:text-status-info'],
        attention: [noticeToneClass.attention, '[&>svg]:text-status-attention'],
        success: [noticeToneClass.success, '[&>svg]:text-status-success'],
        destructive: [
          noticeToneClass.danger,
          '*:data-[slot=alert-title]:text-status-danger [&>svg]:text-status-danger',
        ],
      },
    },
    defaultVariants: {
      variant: 'default',
    },
  },
);

export type AlertVariants = VariantProps<typeof alertVariants>;
