import { router } from '@inertiajs/vue3';

import { forgetPushSubscription } from '@/Composables/usePWA';
import { clearAdminSearchSession } from '@/Search/admin/searchSession';

export function useLogout() {
  const logout = async () => {
    clearAdminSearchSession();
    await forgetPushSubscription();
    router.post(
      route('logout'),
      {},
      {
        onSuccess: () => {
          window.location.href = route('login');
        },
        onError: () => {
          console.error('Logout failed.');
        },
      },
    );
  };

  const logoutMicrosoft = async () => {
    clearAdminSearchSession();
    await forgetPushSubscription();
    router.post(route('logout.microsoft'));
  };

  return { logout, logoutMicrosoft };
}
