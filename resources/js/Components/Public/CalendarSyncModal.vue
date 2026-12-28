<template>
  <Dialog :open="showModal" @update:open="(open) => !open && $emit('close')">
    <DialogContent
      class="max-h-[90vh] grid-cols-[minmax(0,1fr)] overflow-y-auto rounded-none border border-border bg-background p-6 shadow-xl sm:max-w-3xl"
    >
      <DialogHeader class="border-b border-border pb-4 text-left">
        <div class="flex items-center gap-2">
          <span class="u-eyebrow">{{ $t('calendar.sync.eyebrow') }}</span>
        </div>
        <DialogTitle class="u-display mt-1 text-xl text-foreground sm:text-2xl">
          {{ $t('calendar.sync.title') }}
        </DialogTitle>
        <DialogDescription class="mt-1 text-sm text-muted-foreground">
          {{ $t('calendar.sync.description') }}
        </DialogDescription>
      </DialogHeader>

      <div class="space-y-4 py-2">
        <!-- Step 1: Copy the link -->
        <div class="border border-border bg-card p-4 sm:p-5">
          <div class="mb-3.5 flex items-center gap-2.5">
            <span
              class="flex size-6 shrink-0 items-center justify-center border border-brand bg-brand-fill text-xs font-bold text-brand-foreground tabular-nums"
              >1</span
            >
            <h3 class="text-xs font-bold tracking-wider text-foreground uppercase">
              {{ $t('calendar.sync.step_copy') }}
            </h3>
          </div>

          <div class="space-y-3">
            <div>
              <p
                v-if="$page.props.app.locale === 'en'"
                class="mb-1.5 text-xs font-medium tracking-wide text-muted-foreground uppercase"
              >
                {{ $t('calendar.sync.all_events') }}
              </p>
              <div class="flex items-center gap-2">
                <div
                  class="flex-1 overflow-hidden border border-border bg-background px-3 py-2 text-xs text-foreground"
                >
                  <span class="block truncate">{{ route('calendar.ics') }}</span>
                </div>
                <CopyToClipboardButton
                  show-icon
                  voice="brand"
                  :text-to-copy="route('calendar.ics')"
                  :error-text="$t('calendar.sync.copy_failed')"
                  :success-text="$t('calendar.sync.copied')"
                  class="h-9 shrink-0 border-border px-3 text-xs font-bold tracking-wide uppercase hover:border-brand hover:text-brand"
                >
                  {{ $t('common.copy') }}
                </CopyToClipboardButton>
              </div>
            </div>

            <template v-if="$page.props.app.locale === 'en'">
              <div>
                <p class="mb-1.5 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                  {{ $t('calendar.sync.only_english') }}
                </p>
                <div class="flex items-center gap-2">
                  <div
                    class="flex-1 overflow-hidden border border-border bg-background px-3 py-2 text-xs text-foreground"
                  >
                    <span class="block truncate">{{ route('calendar.ics', { lang: 'en' }) }}</span>
                  </div>
                  <CopyToClipboardButton
                    show-icon
                    voice="brand"
                    :text-to-copy="route('calendar.ics', { lang: 'en' })"
                    :error-text="$t('calendar.sync.copy_failed')"
                    :success-text="$t('calendar.sync.copied')"
                    class="h-9 shrink-0 border-border px-3 text-xs font-bold tracking-wide uppercase hover:border-brand hover:text-brand"
                  >
                    {{ $t('common.copy') }}
                  </CopyToClipboardButton>
                </div>
              </div>
            </template>
          </div>
        </div>

        <!-- Step 2: Add to calendar -->
        <div class="border border-border bg-card p-4 sm:p-5">
          <div class="mb-3.5 flex items-center gap-2.5">
            <span
              class="flex size-6 shrink-0 items-center justify-center border border-brand bg-brand-fill text-xs font-bold text-brand-foreground tabular-nums"
              >2</span
            >
            <h3 class="text-xs font-bold tracking-wider text-foreground uppercase">
              {{ $t('calendar.sync.step_add') }}
            </h3>
          </div>

          <Tabs default-value="google">
            <TabsList
              class="mb-4 flex h-auto w-full flex-wrap rounded-none border border-border bg-background p-0.5 sm:grid sm:grid-cols-2"
            >
              <TabsTrigger
                value="google"
                :class="[
                  'h-auto flex-auto gap-1.5 rounded-none px-1 py-2 text-xs font-bold tracking-normal uppercase transition-colors sm:gap-2 sm:px-3 sm:tracking-wide',
                  'data-[state=active]:bg-brand-fill data-[state=active]:text-brand-foreground',
                ]"
              >
                <ISimpleIconsGoogle class="size-3.5 shrink-0" />
                <span>Google Calendar</span>
              </TabsTrigger>
              <TabsTrigger
                value="outlook"
                :class="[
                  'h-auto flex-auto gap-1.5 rounded-none px-1 py-2 text-xs font-bold tracking-normal uppercase transition-colors sm:gap-2 sm:px-3 sm:tracking-wide',
                  'data-[state=active]:bg-brand-fill data-[state=active]:text-brand-foreground',
                ]"
              >
                <ISimpleIconsMicrosoftoutlook class="size-3.5 shrink-0" />
                <span>Outlook</span>
              </TabsTrigger>
            </TabsList>

            <TabsContent value="google" class="mt-0">
              <ol class="space-y-3 text-sm text-muted-foreground">
                <li class="flex items-start gap-3">
                  <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center border border-border bg-background text-xs font-bold text-foreground tabular-nums"
                    >1</span
                  >
                  <span>
                    {{ $t('calendar.sync.go_to') }}
                    <a
                      target="_blank"
                      rel="noopener noreferrer"
                      class="inline-flex items-center gap-0.5 font-bold text-brand underline underline-offset-2 hover:decoration-2"
                      href="https://calendar.google.com/calendar/u/0/r/settings/addbyurl"
                    >
                      {{ $t('calendar.sync.google_calendar') }}
                      <IFluentOpen16Regular class="ml-0.5 size-3" />
                    </a>
                    <span class="text-muted-foreground">
                      {{ $t('calendar.sync.desktop_browser_hint') }}</span
                    >
                  </span>
                </li>
                <li class="flex items-start gap-3">
                  <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center border border-border bg-background text-xs font-bold text-foreground tabular-nums"
                    >2</span
                  >
                  <span>{{ $t('calendar.sync.paste_copied_link') }}</span>
                </li>
                <li class="flex items-start gap-3">
                  <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center border border-border bg-background text-xs font-bold text-foreground tabular-nums"
                    >3</span
                  >
                  <span
                    >{{ $t('calendar.sync.press') }}
                    <!-- eslint-disable-next-line vue/no-bare-strings-in-template -- the button's name in that calendar -->
                    <strong class="text-foreground">„Add calendar"</strong></span
                  >
                </li>
                <li class="flex items-start gap-3 pt-1 font-medium text-foreground">
                  <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center border border-brand bg-brand-fill text-xs font-bold text-brand-foreground tabular-nums"
                    >✓</span
                  >
                  <span>{{ $t('calendar.sync.ready_minutes') }}</span>
                </li>
              </ol>
            </TabsContent>

            <TabsContent value="outlook" class="mt-0">
              <ol class="space-y-3 text-sm text-muted-foreground">
                <li class="flex items-start gap-3">
                  <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center border border-border bg-background text-xs font-bold text-foreground tabular-nums"
                    >1</span
                  >
                  <span>
                    {{ $t('calendar.sync.go_to') }}
                    <a
                      target="_blank"
                      rel="noopener noreferrer"
                      class="inline-flex items-center gap-0.5 font-bold text-brand underline underline-offset-2 hover:decoration-2"
                      href="https://outlook.office.com/calendar/addcalendar"
                    >
                      {{ $t('calendar.sync.outlook_calendar') }}
                      <IFluentOpen16Regular class="ml-0.5 size-3" />
                    </a>
                  </span>
                </li>
                <li class="flex items-start gap-3">
                  <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center border border-border bg-background text-xs font-bold text-foreground tabular-nums"
                    >2</span
                  >
                  <span
                    >{{ $t('calendar.sync.go_to_section') }}
                    <!-- eslint-disable-next-line vue/no-bare-strings-in-template -- the button's name in that calendar -->
                    <strong class="text-foreground">„Subscribe from web"</strong>
                    {{ $t('calendar.sync.section_word') }}</span
                  >
                </li>
                <li class="flex items-start gap-3">
                  <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center border border-border bg-background text-xs font-bold text-foreground tabular-nums"
                    >3</span
                  >
                  <span>{{ $t('calendar.sync.paste_copied_link') }}</span>
                </li>
                <li class="flex items-start gap-3">
                  <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center border border-border bg-background text-xs font-bold text-foreground tabular-nums"
                    >4</span
                  >
                  <span
                    >{{ $t('calendar.sync.press') }}
                    <!-- eslint-disable-next-line vue/no-bare-strings-in-template -- the button's name in that calendar -->
                    <strong class="text-foreground">„Import"</strong></span
                  >
                </li>
                <li class="flex items-start gap-3 pt-1 font-medium text-foreground">
                  <span
                    class="mt-0.5 flex size-5 shrink-0 items-center justify-center border border-brand bg-brand-fill text-xs font-bold text-brand-foreground tabular-nums"
                    >✓</span
                  >
                  <span>{{ $t('calendar.sync.ready') }}</span>
                </li>
              </ol>
            </TabsContent>
          </Tabs>
        </div>
      </div>

      <!-- Footer notice -->
      <div
        class="flex items-start gap-2.5 border border-border bg-secondary/40 p-3.5 text-xs text-muted-foreground"
      >
        <IFluentInfo16Regular class="mt-0.5 size-4 shrink-0 text-brand" />
        <p class="leading-relaxed">
          {{ $t('calendar.sync.footer_notice') }}
          <strong class="text-foreground">{{ $t('calendar.sync.once_a_day') }}</strong>.
          {{ $t('calendar.sync.visit_site_hint') }}
        </p>
      </div>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import IFluentInfo16Regular from '~icons/fluent/info-16-regular';
import IFluentOpen16Regular from '~icons/fluent/open-16-regular';
import ISimpleIconsGoogle from '~icons/simple-icons/google';
import ISimpleIconsMicrosoftoutlook from '~icons/simple-icons/microsoftoutlook';

import CopyToClipboardButton from '@/Components/Shared/CopyToClipboardButton.vue';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/tabs';

defineProps<{
  showModal: boolean;
}>();

const emit = defineEmits<(e: 'close') => void>();
</script>
