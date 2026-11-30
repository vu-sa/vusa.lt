import { nextTick, type Ref } from 'vue';

import { firstErrorLocation } from './questionCodes';
import type { EditorSection, SurveyLocale } from './types';

export interface EditorFocusTargets {
  sections: Ref<EditorSection[]>;
  activeLocale: Ref<SurveyLocale>;
  expandedKey: Ref<string | null>;
  openRoutingSectionKey: Ref<string | null>;
  reordering: Ref<boolean>;
  onValidationError?: () => void;
}

export function scrollToElement(selector: string): void {
  void nextTick(() => {
    const el = document.querySelector<HTMLElement>(selector);
    el?.scrollIntoView?.({ block: 'center', behavior: 'smooth' });
    const control = el?.querySelector<HTMLElement>('[aria-invalid="true"]')
      ?? el?.querySelector<HTMLElement>('input, textarea, select, button');
    (control ?? el)?.focus?.();
  });
}

export function focusEditorError(errors: Record<string, string>, targets: EditorFocusTargets): void {
  const location = firstErrorLocation(errors);
  if (!location) {
    return;
  }
  targets.reordering.value = false;

  if (location.kind === 'revision') {
    scrollToElement('[data-testid="stale-revision-banner"]');
  }
  else if (location.kind === 'settings') {
    if (location.locale && location.locale !== targets.activeLocale.value) {
      targets.activeLocale.value = location.locale;
    }
    const id = location.field.startsWith('welcome_text')
      ? '#template-settings-welcome'
      : '#template-settings-description';
    scrollToElement(id);
  }
  else if (location.kind === 'section') {
    const sec = targets.sections.value[location.sectionIndex];
    if (sec) {
      if (location.locale && location.locale !== targets.activeLocale.value) {
        targets.activeLocale.value = location.locale;
      }
      if (location.isRouting) {
        targets.openRoutingSectionKey.value = sec.localKey;
        scrollToElement(`[data-section-routing="${location.sectionIndex}"]`);
      }
      else if (location.field.startsWith('template')) {
        scrollToElement(`[data-section-template-error="${location.sectionIndex}"]`);
      }
      else if (location.field.startsWith('intro')) {
        scrollToElement(`#survey-s-${location.sectionIndex}-intro`);
      }
      else {
        scrollToElement(`#survey-s-${location.sectionIndex}-title`);
      }
    }
  }
  else if (location.kind === 'question') {
    const question = targets.sections.value[location.sectionIndex]?.questions[location.questionIndex];
    if (question) {
      targets.expandedKey.value = question.localKey;
      if (location.locale && location.locale !== targets.activeLocale.value) {
        targets.activeLocale.value = location.locale;
      }
      scrollToElement(`[data-question-key="${question.localKey}"]`);
    }
  }

  targets.onValidationError?.();
}
