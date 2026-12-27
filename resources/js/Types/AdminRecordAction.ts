import { ArrowUpRight, Pencil } from '@lucide/vue';
import type { Component } from 'vue';

export type AdminRecordActionGroup = 'edit' | 'work' | 'view' | 'personal' | 'change' | 'delete';

export interface AdminRecordAction {
  key: string;
  label: string;
  /** One-word table label; falls back to label. */
  shortLabel?: string;
  icon?: Component;
  href?: string;
  external?: boolean;
  /** Native same-tab navigation for pages outside the Inertia app. */
  plain?: boolean;
  role?: 'open' | 'edit' | 'delete';
  group?: AdminRecordActionGroup;
  clipboard?: { text: string; success?: string; error?: string };
  primary?: boolean;
  /** Stays in ⋯ even where its role would earn it a button of its own. */
  menuOnly?: boolean;
  destructive?: boolean;
  disabled?: boolean;
  loading?: boolean;
}

export function resolveActionGroup(action: AdminRecordAction): AdminRecordActionGroup {
  const [key] = action.key.split(':', 1);
  if (action.role === 'delete' || key === 'delete' || key === 'forceDelete') return 'delete';
  if (action.group) return action.group;
  if (action.role === 'open' || action.role === 'edit') return 'edit';
  return action.destructive ? 'change' : 'work';
}

const roleIcons = { open: ArrowUpRight, edit: Pencil, delete: undefined };

export function resolveActionIcon(action: AdminRecordAction): Component | undefined {
  return action.icon ?? (action.role ? roleIcons[action.role] : undefined);
}
