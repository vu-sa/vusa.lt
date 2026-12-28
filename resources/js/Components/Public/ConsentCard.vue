<template>
  <div
    class="fixed inset-x-0 bottom-(--start-fm-clearance,0px) z-50 flex justify-center p-4 sm:p-6"
  >
    <section
      :aria-label="$t('consent.label')"
      data-slot="cookie-consent"
      class="w-full max-w-xl border border-t-2 border-border border-t-brand bg-card p-5 text-card-foreground sm:p-6"
    >
      <div class="flex items-start gap-3">
        <IFluentCookies24Regular class="mt-0.5 size-5 shrink-0 text-brand" />
        <p class="text-sm leading-relaxed text-muted-foreground">
          {{ $t('consent.session_cookies') }}
          {{ $t('consent.cookieless_analytics') }}
        </p>
      </div>

      <!-- Equal columns; a label that does not fit moves the buttons onto rows of their own. -->
      <div class="mt-5 grid grid-cols-[repeat(auto-fit,minmax(min(100%,10rem),1fr))] gap-2.5">
        <Button
          v-if="privacyPageUrl"
          voice="brand"
          as="a"
          :href="privacyPageUrl"
          target="_blank"
          rel="noopener noreferrer"
          variant="outline"
        >
          {{ $t('consent.privacy_policy') }}
        </Button>
        <Button variant="brand" @click="acknowledge">
          {{ $t('common.got_it') }}
        </Button>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { Button } from '@/Components/ui/button';
import { useCookieConsent } from '@/Composables/useCookieConsent';

const { acknowledge } = useCookieConsent();

// Resolved server-side from SiteSettings::privacy_page_id, so it already points at the right
// language record. Null when no page is configured — better to hide the link than to send
// visitors to a 404. This used to be a hardcoded `${app.url}/privatumas`.
const privacyPageUrl = computed(() => usePage().props.organization.privacyPageUrl);
</script>
