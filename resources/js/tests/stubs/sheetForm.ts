import { defineComponent } from 'vue';

/**
 * SheetForm without the reka Sheet: the body, danger zone and a submit button, plus the
 * form-level LT | EN switch with the real `form-locale-*` test ids when the form opts in.
 */
export const stubSheetForm = defineComponent({
  name: 'SheetForm',
  props: ['open', 'dirty', 'processing', 'initialFocus', 'title', 'locale', 'availableLocales', 'missingLocaleCounts', 'localeNote'],
  emits: ['submit', 'cancel', 'update:open', 'update:locale'],
  template: `<form v-if="open !== false" data-testid="sheet-form" @submit.prevent="$emit('submit')">
    <div v-if="availableLocales?.length > 1">
      <button v-for="loc in availableLocales" :key="loc" type="button" :data-testid="'form-locale-' + loc" :aria-pressed="locale === loc" @click="$emit('update:locale', loc)">{{ loc }}</button>
      <p v-if="localeNote" data-testid="form-locale-note">{{ localeNote }}</p>
    </div>
    <slot /><slot name="danger-zone" />
    <button class="save" type="submit" />
  </form>`,
});
