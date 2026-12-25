import type { ComputedRef, InjectionKey } from 'vue';

export interface WizardProgram {
  id: string;
  name: string;
  degree?: string | null;
  languages?: string[] | null;
  tenant_id?: number | null;
}

export interface DutyWizardContext {
  /** The open duty is a kuratorius duty, so its terms carry programmes and a language. */
  isCuratorDuty: ComputedRef<boolean>;
  programs: ComputedRef<WizardProgram[]>;
  /** False when nothing earlier can be chosen, so the duty has no "change" button. */
  canChangeDuty: ComputedRef<boolean>;
  goBack: () => void;
  /** Runs `proceed` at once, or after the user agrees to lose what they entered. */
  confirmDiscard: (proceed: () => void) => void;
}

export const DUTY_WIZARD_CONTEXT: InjectionKey<DutyWizardContext> = Symbol('dutyWizardContext');
