import { router, usePage } from '@inertiajs/vue3';
import { loadLanguageAsync } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { useColorScheme } from '@/Composables/useColorScheme';
import { useImpersonation } from '@/Composables/useImpersonation';
import { useStaging } from '@/Composables/useStaging';
import type { PageProps } from '@/Types/index';

/** What the desktop account menu and the phone's Meniu both offer, so the two stay in step. */
export function useShellAccountActions() {
  const page = usePage<PageProps>();
  const { isDark } = useColorScheme();
  /** The switch is written in the language it leads to, for whoever cannot read the current one. */
  const otherLocale = computed(() => (page.props.app?.locale === 'en' ? 'lt' : 'en'));

  const reportProblemHref = computed(() => {
    const context =
      typeof window === 'undefined'
        ? {}
        : {
            url: window.location.href,
            viewport: `${window.innerWidth}×${window.innerHeight}`,
            browser: navigator.userAgent,
          };

    return `${route('mySupportRequests.create')}?context=${encodeURIComponent(JSON.stringify(context))}`;
  });

  const {
    canImpersonate,
    impersonatorName,
    pickerOpen,
    stop: stopImpersonating,
  } = useImpersonation();
  const { isStaging, detailsOpen } = useStaging();

  function openImpersonatePicker(): void {
    pickerOpen.value = true;
  }

  function openStagingDetails(): void {
    detailsOpen.value = true;
  }

  function toggleDarkMode(): void {
    isDark.value = !isDark.value;
  }

  function changeLocale(): void {
    const locale = otherLocale.value;
    router.reload({ data: { lang: locale }, onSuccess: () => loadLanguageAsync(locale) });
  }

  return {
    isDark,
    otherLocale,
    reportProblemHref,
    toggleDarkMode,
    changeLocale,
    canImpersonate,
    impersonatorName,
    openImpersonatePicker,
    stopImpersonating,
    isStaging,
    openStagingDetails,
  };
}
