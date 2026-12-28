import { router, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

/** A sheet opened by a link (`?create=1`, `?edit=<id>`); closing it drops the parameter, so Back and reload don't reopen it. */
export function useSheetQueryLink(param: string, linked: boolean) {
  const page = usePage();
  const initialUrl = page.url ?? '';
  const open = ref(linked);

  if (linked) {
    watch(
      open,
      (visible) => {
        if (!visible && page.url === initialUrl) {
          const url = new URL(initialUrl, 'https://local.invalid');
          url.searchParams.delete(param);
          router.replace({
            url: url.pathname + url.search + url.hash,
            preserveState: true,
            preserveScroll: true,
          });
        }
      },
      { once: true },
    );
  }

  return open;
}

export function useCreateSheetLink(canCreate: boolean) {
  const url = new URL(usePage().url ?? '', 'https://local.invalid');

  return useSheetQueryLink('create', canCreate && url.searchParams.get('create') === '1');
}
