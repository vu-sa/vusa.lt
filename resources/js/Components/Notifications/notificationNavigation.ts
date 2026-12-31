import { router } from '@inertiajs/vue3';

export function isAdminInertiaUrl(href: string, currentUrl: string): boolean {
  const current = new URL(currentUrl);
  const destination = new URL(href, current);

  // Public pages use a separate entry point; signed answer pages return plain HTML.
  return (
    destination.origin === current.origin &&
    (destination.pathname === '/mano' || destination.pathname.startsWith('/mano/'))
  );
}

export function visitNotificationUrl(
  href: string,
  navigateBrowser: (url: string) => void = (url) => window.location.assign(url),
): void {
  if (isAdminInertiaUrl(href, window.location.href)) {
    router.visit(href);
    return;
  }

  navigateBrowser(href);
}
