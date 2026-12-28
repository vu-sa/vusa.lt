<template>
  <div
    :class="['mx-auto w-full', mode === 'view' ? 'pb-8' : 'pb-28 md:pb-12', containerWidthClass]"
    data-slot="form-page"
  >
    <Head>
      <title>{{ headTitle }}</title>
    </Head>

    <!-- In the admin shell this replaces the navigation chrome (useShellFocus); elsewhere it renders inline. -->
    <Teleport defer :to="`#${SHELL_FORM_BAR_ID}`" :disabled="!shellFocus">
      <div class="flex min-w-0 flex-1 items-center gap-2 md:gap-3" data-testid="form-page-bar">
        <Link
          v-if="backHref"
          :href="backHref"
          class="group inline-flex shrink-0 items-center gap-2 text-sm font-semibold text-foreground transition-colors hover:text-brand"
        >
          <span
            class="flex size-9 items-center justify-center rounded-md border border-(--button-outline-border) bg-(--button-outline-fill) backdrop-blur-sm transition-colors group-hover:border-(--button-outline-hover-border) group-hover:bg-(--button-outline-hover-fill) group-active:bg-(--button-outline-active-fill) pointer-coarse:size-11"
          >
            <ArrowLeft class="size-4" />
          </span>
          <span :class="shellFocus ? 'sr-only lg:not-sr-only' : ''">{{
            backLabel ?? $t('common.go_back')
          }}</span>
        </Link>

        <div class="min-w-0 flex-1 border-l border-border pl-3">
          <div class="flex min-w-0 items-center gap-2">
            <p
              class="truncate text-sm font-semibold text-foreground"
              data-testid="form-page-bar-title"
            >
              <slot name="bar-title">
                {{ barTitle ?? title }}
              </slot>
            </p>
            <slot name="title-status" />
          </div>
          <SaveState v-if="saveState" :state="saveState" class="hidden md:flex" />
        </div>

        <div class="flex shrink-0 items-center gap-2">
          <div v-if="$slots['footer-extra']" class="hidden xl:block">
            <slot name="footer-extra" />
          </div>
          <ActivityLogSheet
            v-if="activitySubject"
            :subject-type="activitySubject.type"
            :subject-id="String(activitySubject.id)"
          />
          <Button
            v-if="publicUrl"
            as-child
            variant="outline"
            size="sm"
            class="hidden sm:inline-flex"
          >
            <a :href="publicUrl" target="_blank" rel="noopener noreferrer">
              <Eye class="size-4" />
              {{ $t('Peržiūrėti viešai') }}
            </a>
          </Button>
          <slot name="header-actions" />

          <Button
            v-if="mode !== 'view'"
            variant="brand"
            size="sm"
            type="submit"
            :form="formId"
            class="hidden md:inline-flex"
            :disabled="processing || disabled"
            data-testid="form-page-save"
          >
            <Loader2 v-if="processing" class="size-4 animate-spin" />
            <Save v-else class="size-4" />
            {{ saveLabel ?? $t('common.save') }}
          </Button>
        </div>
      </div>
    </Teleport>

    <!-- Heading band: editing is unmistakable (.ai/rules/js-pages-admin.md) — tinted canvas + eyebrow. -->
    <header
      :class="[
        'space-y-3 border-b border-border pt-6 sm:pt-10',
        // The language row already closes the band; the full gap under it read as a stray margin.
        availableLocales.length > 1 ? 'pb-6 sm:pb-8' : 'pb-8 sm:pb-12',
      ]"
    >
      <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
        <EntityTypeMark
          v-if="entityType"
          :type="entityType"
          size="sm"
          class="text-xs u-caps font-semibold"
        />
        <span v-if="entityType" class="h-3 border-l border-border" aria-hidden="true" />
        <p class="text-xs u-caps text-brand" data-testid="form-page-eyebrow">
          {{
            mode === 'create'
              ? $t('Kuri naują')
              : mode === 'view'
                ? $t('Peržiūri')
                : $t('Redaguoji')
          }}
        </p>
      </div>

      <h1 class="u-display text-4xl leading-[1.08] text-balance text-foreground sm:text-5xl">
        <slot name="title">
          {{ title }}
        </slot>
      </h1>
      <p v-if="lead" class="max-w-xl leading-relaxed text-pretty text-muted-foreground">
        {{ lead }}
      </p>
      <DocsLink v-if="docsHref" :href="docsHref" />

      <div
        v-if="availableLocales.length > 1 || $slots['locale-addon']"
        class="flex flex-wrap items-center gap-3 pt-2"
      >
        <FormLocaleSwitch
          v-if="availableLocales.length > 1"
          :locale="currentLocale"
          :available-locales
          :missing-locale-counts
          @update:locale="setLocale"
        />

        <div v-if="$slots['locale-addon']" class="ms-auto flex flex-wrap items-center gap-3">
          <slot name="locale-addon" />
        </div>
      </div>
    </header>

    <div
      v-if="hasErrors"
      ref="summary"
      role="alert"
      tabindex="-1"
      class="mt-8 scroll-mt-[calc(var(--shell-chrome-height,0px)+1rem)] rounded-md border border-status-danger/20 bg-status-danger-surface/75 p-4 text-status-danger backdrop-blur-sm outline-none [.a11y-contrast_&]:bg-status-danger-surface [.a11y-contrast_&]:backdrop-blur-none"
      data-testid="form-page-errors"
    >
      <p class="text-sm font-semibold">
        {{ $t('Formoje yra klaidų:') }}
      </p>
      <ul class="mt-2 list-disc space-y-1 pl-5 text-sm marker:text-status-danger/60">
        <li v-for="(error, key) in errors" :key>
          <button
            type="button"
            class="text-left underline decoration-current/30 underline-offset-4 transition-colors hover:decoration-current focus-visible:decoration-current pointer-coarse:py-2.5"
            @click="focusField(String(key))"
          >
            {{ error }}
          </button>
        </li>
      </ul>
    </div>

    <form
      :id="formId"
      ref="formEl"
      :class="['mt-8', $slots.aside && 'grid gap-8 lg:grid-cols-[1.6fr_1fr] lg:gap-12']"
      @submit.prevent="mode !== 'view' && submit()"
    >
      <div class="flex min-w-0 flex-col gap-8" data-slot="form-page-main">
        <slot name="required-note">
          <FormRequiredNote :note="requiredNote" data-testid="form-page-required-note" />
        </slot>

        <slot />

        <details v-if="$slots['advanced']" class="group border-t border-border pt-6">
          <summary
            class="flex cursor-pointer items-center justify-between text-sm font-semibold text-foreground select-none u-touch"
          >
            <span>{{ $t('Papildomi nustatymai') }}</span>
            <ChevronDown
              class="size-4 text-muted-foreground transition-transform group-open:rotate-180"
            />
          </summary>
          <div class="mt-6 space-y-6">
            <slot name="advanced" />
          </div>
        </details>

        <div
          v-if="$slots['danger-zone'] && !$slots.aside"
          class="border-t border-destructive/20 pt-8"
        >
          <slot name="danger-zone" />
        </div>
      </div>

      <aside
        v-if="$slots.aside"
        :class="[
          'flex min-w-0 flex-col gap-6',
          // The negative margin lets it use the page's bottom padding, or the end of the page pushes it under the top bar.
          stickyAside &&
            'lg:sticky lg:top-[calc(var(--shell-chrome-height,0px)+1.5rem)] lg:-mb-36 lg:self-start',
        ]"
        data-testid="form-page-aside"
      >
        <slot name="aside" />

        <ModelTimestamps :created-at :updated-at data-testid="form-page-meta" />

        <div
          v-if="$slots['danger-zone']"
          class="flex flex-col gap-3"
          data-testid="form-page-danger-zone"
        >
          <slot name="danger-zone" />
        </div>
      </aside>
    </form>

    <Teleport defer :to="`#${SHELL_MOBILE_ACTIONS_ID}`" :disabled="!shellFocus">
      <div
        v-if="mode !== 'view'"
        :class="[
          'md:hidden',
          !shellFocus && 'fixed inset-x-0 bottom-(--shell-bottom-bar,0px) z-40',
          'flex items-center justify-between gap-4 border-t border-border bg-background px-4 pt-3',
          'pb-[calc(0.75rem_+_env(safe-area-inset-bottom,0px))]',
        ]"
        data-testid="form-page-mobile-save"
      >
        <SaveState v-if="saveState" :state="saveState" />
        <span v-else />

        <Button variant="brand" type="submit" :form="formId" :disabled="processing || disabled">
          <Loader2 v-if="processing" class="size-4 animate-spin" />
          <Save v-else class="size-4" />
          {{ saveLabel ?? $t('common.save') }}
        </Button>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ChevronDown, Eye, Loader2, Save } from '@lucide/vue';
import { useEventListener } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import {
  computed,
  h,
  nextTick,
  onUnmounted,
  ref,
  useId,
  watch,
  type FunctionalComponent,
} from 'vue';

import ActivityLogSheet from '@/Components/ActivityLog/ActivityLogSheet.vue';
import DocsLink from '@/Components/Patterns/DocsLink.vue';
import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import FormLocaleSwitch from '@/Components/Patterns/FormLocaleSwitch.vue';
import FormRequiredNote from '@/Components/Patterns/FormRequiredNote.vue';
import ModelTimestamps from '@/Components/Patterns/ModelTimestamps.vue';
import { Button } from '@/Components/ui/button';
import { preferredScrollBehavior } from '@/Composables/useAccessibilityPreferences';
import {
  SHELL_FORM_BAR_ID,
  SHELL_MOBILE_ACTIONS_ID,
  useShellFocus,
} from '@/Composables/useShellFocus';
import type { ModelEnum } from '@/Types/enums';

const props = withDefaults(
  defineProps<{
    title: string;
    /** The bar's (and tab's) title when it should state the saved record while `title` follows the fields. */
    barTitle?: string;
    headTitle?: string;
    lead?: string;
    /** The guide page that walks through this form's job, from `useDocsHref()`. */
    docsHref?: string;
    entityType?: ModelEnum | string;
    backHref?: string;
    backLabel?: string;
    saveLabel?: string;
    processing?: boolean;
    dirty?: boolean;
    /** Follows "Neišsaugota", e.g. that a private copy is kept. */
    dirtyNote?: string;
    disabled?: boolean;
    errors?: Record<string, string>;
    /** Maps an error key (`name.lt`) to the id of the field it belongs to, when they differ. */
    fieldIds?: Record<string, string>;
    /** `create` says "Kuri naują" and never claims anything is already saved. */
    mode?: 'create' | 'edit' | 'view';
    locale?: 'lt' | 'en';
    /** Opt-in: the switch only emits `update:locale`, so it is dead unless the form binds `v-model:locale`. */
    availableLocales?: Array<'lt' | 'en'>;
    missingLocaleCounts?: Record<string, number>;
    /** Width of a single-column form; a form with an `#aside` is always `6xl`. */
    maxWidth?: '2xl' | '4xl' | '5xl' | 'full';
    /** Where visitors see this record; adds "Peržiūrėti viešai" to the bar. */
    publicUrl?: string;
    /** Adds the change-history sheet to the bar. */
    activitySubject?: { type: string; id: number | string };
    /** Record facts listed at the end of the `#aside`. */
    createdAt?: string | null;
    updatedAt?: string | null;
    requiredNote?: boolean | string;
    /** Keeps the `#aside` in view beside a longer main column, e.g. for a live preview. */
    stickyAside?: boolean;
  }>(),
  {
    barTitle: undefined,
    headTitle: undefined,
    lead: undefined,
    docsHref: undefined,
    entityType: undefined,
    backHref: undefined,
    backLabel: undefined,
    saveLabel: undefined,
    dirtyNote: undefined,
    errors: () => ({}),
    fieldIds: () => ({}),
    mode: 'edit',
    locale: 'lt',
    availableLocales: () => [],
    missingLocaleCounts: () => ({}),
    maxWidth: '2xl',
    publicUrl: undefined,
    activitySubject: undefined,
    createdAt: undefined,
    updatedAt: undefined,
    requiredNote: false,
  },
);

const emit = defineEmits<{
  (e: 'submit'): void;
  (e: 'update:locale', locale: 'lt' | 'en'): void;
}>();

const slots = defineSlots<{
  default?: () => unknown;
  aside?: () => unknown;
  advanced?: () => unknown;
  'required-note'?: () => unknown;
  /** Below the fields; in a two-column form, at the end of the `#aside`. */
  'danger-zone'?: () => unknown;
  'header-actions'?: () => unknown;
  /** Quiet context beside the actions (e.g. last sign-in); wide screens only. */
  'footer-extra'?: () => unknown;
}>();

const shellFocus = useShellFocus();

if (shellFocus) {
  onUnmounted(shellFocus.enter());
}

const headTitle = computed(() => props.headTitle ?? props.barTitle ?? props.title);

const containerWidthClass = computed(() => {
  if (slots.aside) {
    return 'max-w-6xl';
  }

  switch (props.maxWidth) {
    case '4xl':
      return 'max-w-4xl';
    case '5xl':
      return 'max-w-5xl';
    case 'full':
      return 'max-w-full';
    case '2xl':
    default:
      return 'max-w-2xl';
  }
});

type SaveStateKind = 'saving' | 'dirty' | 'saved';

const saveState = computed<SaveStateKind | null>(() => {
  if (props.mode === 'view') {
    return null;
  }
  if (props.processing) {
    return 'saving';
  }
  if (props.dirty) {
    return 'dirty';
  }
  // A create form has nothing saved yet, so "all saved" would be a lie.
  return props.mode === 'edit' ? 'saved' : null;
});

const SaveState: FunctionalComponent<{ state: SaveStateKind }> = ({ state }) => {
  const label = {
    saving: $t('common.saving'),
    dirty: [$t('Neišsaugota'), props.dirtyNote].filter(Boolean).join(' · '),
    saved: $t('Visi pakeitimai išsaugoti'),
  }[state];

  return h(
    'span',
    {
      class: [
        'flex items-center gap-1.5 text-xs',
        // The dot carries the colour: orange text would be too faint on the bar's winter glass.
        state === 'dirty' ? 'text-foreground' : 'text-muted-foreground',
      ],
      role: 'status',
      'aria-live': 'polite',
      'data-save-state': state,
    },
    [
      state === 'saving' && h(Loader2, { class: 'size-3 animate-spin' }),
      state === 'dirty' &&
        h('span', { class: 'size-1.5 bg-status-attention motion-safe:animate-pulse' }),
      label,
    ],
  );
};

const currentLocale = computed(() => props.locale);

const setLocale = (loc: 'lt' | 'en') => {
  emit('update:locale', loc);
};

const hasErrors = computed(() => {
  return props.errors && Object.keys(props.errors).length > 0;
});

const formId = `form-page-${useId()}`;
const summary = ref<HTMLElement | null>(null);

/** In this order, so a toolbar button never wins over the field it belongs to. */
const CONTROLS = [
  '[contenteditable="true"]',
  'input:not([type="hidden"]), select, textarea',
  'button, [tabindex="0"]',
];

const focusField = async (key: string) => {
  // `title.en` has a field only while the form shows English.
  const keyLocale = props.availableLocales.find((locale) => key.endsWith(`.${locale}`));
  if (keyLocale && keyLocale !== props.locale) {
    setLocale(keyLocale);
    await nextTick();
    await nextTick();
  }

  const id = props.fieldIds[key] ?? key;
  const field =
    document.getElementById(id) ??
    document.querySelector<HTMLElement>(`[name="${CSS.escape(key)}"]`) ??
    // A picker may not carry the id itself; its label still names the field.
    document
      .querySelector(`label[for="${CSS.escape(id)}"]`)
      ?.closest<HTMLElement>('[data-slot="form-field"]');

  if (field) {
    field.scrollIntoView({ block: 'center' });
    const inside = field.matches(CONTROLS.join(', '))
      ? undefined
      : CONTROLS.map((selector) => field.querySelector<HTMLElement>(selector)).find(Boolean);
    (inside ?? field).focus({ preventScroll: true });
  }
};

// On a failed save the user is looking at the save button; bring the problem to them.
// Live checks also add errors, but must not pull anyone out of the field they are typing in.
let awaitingSave = false;

const submit = () => {
  awaitingSave = true;
  emit('submit');
};

watch(
  () => [props.processing, Object.keys(props.errors).join('|')] as const,
  async ([processing, keys], [wasProcessing]) => {
    if (!awaitingSave || processing || (!keys && !wasProcessing)) {
      return;
    }

    awaitingSave = false;
    await nextTick();
    summary.value?.scrollIntoView({ block: 'start', behavior: preferredScrollBehavior() });
    summary.value?.focus({ preventScroll: true });
  },
);

const formEl = ref<HTMLFormElement | null>(null);

useEventListener(formEl, 'keydown', (event: KeyboardEvent) => {
  if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
    event.preventDefault();

    if (props.mode !== 'view' && !props.processing && !props.disabled) {
      submit();
    }
  }
  // Esc only leaves the field, never the page; an open combobox or suggestion list closes first.
  else if (
    event.key === 'Escape' &&
    !event.defaultPrevented &&
    event.target instanceof HTMLElement &&
    event.target.getAttribute('aria-expanded') !== 'true'
  ) {
    event.target.blur();
  }
});
</script>
