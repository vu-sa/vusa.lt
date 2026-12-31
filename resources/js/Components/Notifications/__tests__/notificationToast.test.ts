import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import type { ExternalToast } from 'vue-sonner';
import { toast } from 'vue-sonner';

import { markNotificationRead } from '@/Composables/markNotificationRead';
import type { Notification } from '@/Composables/useNotificationFormatting';

import { isAdminInertiaUrl, visitNotificationUrl } from '../notificationNavigation';
import { showNotificationToast } from '../notificationToast';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('vue-sonner', () => ({ toast: vi.fn() }));
vi.mock('@/Composables/markNotificationRead', () => ({ markNotificationRead: vi.fn() }));

describe('notificationToast', () => {
  beforeEach(() => {
    vi.mocked(toast).mockClear();
    vi.mocked(router.visit).mockClear();
    vi.mocked(markNotificationRead).mockClear();
  });

  it.each(['body', 'text', 'message'] as const)(
    'passes a stored notification %s as plain text description',
    (field) => {
      const body = '<strong>Ataskaita</strong> & aptarimas';
      const notification: Notification = {
        id: 'text-body',
        type: 'App\\Notifications\\TaskOverdueNotification',
        data: { title: 'Užduotis', category: 'task', [field]: body },
        created_at: '2026-11-06T10:00:00Z',
        read_at: null,
      };

      showNotificationToast(notification);

      expect(toast).toHaveBeenCalledWith(
        'Užduotis',
        expect.objectContaining({
          description: body,
          duration: 6000,
          action: undefined,
        }),
      );
    },
  );

  it.each([
    ['/atsakymas/1?answer=met&signature=abc', false],
    ['/lt/naujiena/sveiki', false],
    ['https://other.example/mano/meetings/1', false],
    ['/mano/meetings/1', true],
  ])('uses the right navigation for %s and marks unread notifications read', (url, inertia) => {
    const navigateBrowser = vi.fn();
    const notification: Notification = {
      id: 'n1',
      type: 'App\\Notifications\\InstitutionActivityNotification',
      data: { title: 'Ar vyko posėdis?', category: 'meeting', url },
      created_at: '2026-10-08T10:00:00Z',
      read_at: null,
    };

    showNotificationToast(notification, {
      navigate: (href) => visitNotificationUrl(href, navigateBrowser),
    });

    const options = vi.mocked(toast).mock.calls[0]?.[1] as ExternalToast;
    const action = options.action as { label: string; onClick: (event: MouseEvent) => void };

    expect(action.label).toBe('common.open');
    expect(isAdminInertiaUrl(url, window.location.href)).toBe(inertia);

    action.onClick(new MouseEvent('click'));

    expect(markNotificationRead).toHaveBeenCalledWith('n1');
    if (inertia) {
      expect(router.visit).toHaveBeenCalledWith(url);
      expect(navigateBrowser).not.toHaveBeenCalled();
    } else {
      expect(navigateBrowser).toHaveBeenCalledWith(url);
      expect(router.visit).not.toHaveBeenCalled();
    }
  });

  it('falls back to the default title and omits the action without notification data', () => {
    showNotificationToast();

    expect(toast).toHaveBeenCalledWith(
      'notifications.toast_fallback_title',
      expect.objectContaining({
        description: undefined,
        action: undefined,
      }),
    );
  });

  it('renders a category-tinted icon matching standard toast icon sizing', () => {
    const notification: Notification = {
      id: 'n2',
      type: 'App\\Notifications\\TaskAssignedNotification',
      data: { title: 'Nauja užduotis', category: 'task', body: 'Atlik iki rytojaus.' },
      created_at: '2026-10-08T10:00:00Z',
      read_at: '2026-10-08T10:05:00Z',
    };

    showNotificationToast(notification);

    const options = vi.mocked(toast).mock.calls[0]?.[1] as {
      icon: () => { props: Record<string, unknown> };
    };
    const vnode = options.icon();

    expect(vnode.props.class).toBe('size-4');
    expect(vnode.props['aria-hidden']).toBe(true);
    expect(vnode.props.style).toEqual({
      color: expect.stringContaining('--cat-'),
    });
  });
});
