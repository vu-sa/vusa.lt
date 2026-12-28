import { router, usePage } from '@inertiajs/vue3';
import { describe, test, expect, beforeEach, afterEach, vi } from 'vite-plus/test';
import { effectScope, nextTick, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';

import { createMockPage } from '@/tests/helpers/createMockPage';

import { useToasts } from '../useToasts';

// Mock vue-sonner first
vi.mock('vue-sonner', () => ({
  toast: {
    success: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
    warning: vi.fn(),
  },
}));

const mockToast = vi.mocked(toast);

// Simple reactive mock - just like Inertia would provide
const createPage = () =>
  reactive(
    createMockPage({
      flash: {
        success: null,
        error: null,
        info: null,
        warning: null,
      } as Partial<Record<'success' | 'error' | 'info' | 'warning', string | null>>,
      app: {
        env: 'local',
      },
      errors: {},
    }),
  );
let mockPageProps: ReturnType<typeof createPage>['props'];

// Mock Inertia usePage - keep it simple

describe('useToasts', () => {
  let scope: ReturnType<typeof effectScope>;
  beforeEach(() => {
    scope = effectScope();
    vi.clearAllMocks();
    const page = createPage();
    mockPageProps = page.props;
    vi.mocked(usePage).mockReturnValue(page);
  });

  afterEach(() => {
    scope.stop();
    vi.useRealTimers();
  });

  describe('showToast functionality', () => {
    test('shows toasts and prevents duplicates within 1 second', async () => {
      vi.useFakeTimers();
      const { showToast } = useToasts();

      // Test each toast type
      showToast('success', 'Success message');
      showToast('error', 'Error message');
      showToast('info', 'Info message');

      expect(mockToast.success).toHaveBeenCalledWith('Success message');
      expect(mockToast.error).toHaveBeenCalledWith('Error message');
      expect(mockToast.info).toHaveBeenCalledWith('Info message');

      // Test deduplication
      showToast('success', 'Duplicate message');
      showToast('success', 'Duplicate message');
      expect(mockToast.success).toHaveBeenCalledTimes(2); // 1 from above + 1 new

      // After timeout, allows duplicate
      vi.advanceTimersByTime(1000);
      showToast('success', 'Duplicate message');
      expect(mockToast.success).toHaveBeenCalledTimes(3);
      vi.advanceTimersByTime(1000);
    });

    test('deduplicates identical toasts across separate useToasts callers', () => {
      vi.useFakeTimers();
      const firstCaller = useToasts();
      const secondCaller = useToasts();

      firstCaller.error('Shared failure');
      secondCaller.error('Shared failure');

      expect(mockToast.error).toHaveBeenCalledOnce();
      expect(mockToast.error).toHaveBeenCalledWith('Shared failure');

      vi.advanceTimersByTime(1000);
      secondCaller.error('Shared failure');
      expect(mockToast.error).toHaveBeenCalledTimes(2);
      vi.advanceTimersByTime(1000);
    });
  });

  describe('direct toast methods', () => {
    test('success/error/info methods call showToast', () => {
      const { success, error, info } = useToasts();

      success('Success message');
      error('Error message');
      info('Info message');

      expect(mockToast.success).toHaveBeenCalledWith('Success message');
      expect(mockToast.error).toHaveBeenCalledWith('Error message');
      expect(mockToast.info).toHaveBeenCalledWith('Info message');
    });
  });

  describe('flash message watching', () => {
    test('displays flash messages and nullifies them', async () => {
      const { initializeToasts } = useToasts();
      scope.run(() => initializeToasts());
      await nextTick();

      // Test success flash
      mockPageProps.flash = { success: 'Flash success', error: null, info: null };
      await nextTick();
      expect(mockToast.success).toHaveBeenCalledWith('Flash success');
      expect(mockPageProps.flash.success).toBeNull();

      // Test error flash
      mockPageProps.flash = { success: null, error: 'Flash error', info: null };
      await nextTick();
      expect(mockToast.error).toHaveBeenCalledWith('Flash error');
      expect(mockPageProps.flash.error).toBeNull();

      // Test info flash
      mockPageProps.flash = { success: null, error: null, info: 'Flash info' };
      await nextTick();
      expect(mockToast.info).toHaveBeenCalledWith('Flash info');
      expect(mockPageProps.flash.info).toBeNull();
    });

    test('shows a flash already present when the layout mounts (a full page load)', async () => {
      mockPageProps.flash = {
        success: 'Saved before load',
        error: null,
        info: null,
        warning: null,
      };
      const { initializeToasts } = useToasts();
      scope.run(() => initializeToasts());
      await nextTick();

      expect(mockToast.success).toHaveBeenCalledWith('Saved before load');
    });

    test('visits the restored record from the flash action and clears the action', async () => {
      scope.run(() => useToasts().initializeToasts());
      const url = '/mano/institutions/i1';
      mockPageProps.flash = { success: 'Restored', error: null, info: null, toast_action: { url } };

      await nextTick();

      expect(mockToast.success).toHaveBeenCalledWith('Restored', {
        action: { label: 'common.open', onClick: expect.any(Function) },
      });
      expect(router.visit).not.toHaveBeenCalled();
      const action = mockToast.success.mock.calls[0]?.[1]?.action;
      expect(action && 'onClick' in action).toBe(true);
      if (action && 'onClick' in action && typeof action.onClick === 'function')
        action.onClick(new MouseEvent('click'));
      expect(router.visit).toHaveBeenCalledWith(url);
      expect(mockPageProps.flash.toast_action).toBeNull();
    });

    test('shows a flashed warning alongside a success message', async () => {
      const { initializeToasts } = useToasts();
      scope.run(() => initializeToasts());
      await nextTick();

      mockPageProps.flash = {
        success: 'Moved',
        error: null,
        info: null,
        warning: 'Some files were skipped',
      };
      await nextTick();
      expect(mockToast.success).toHaveBeenCalledWith('Moved');
      expect(mockToast.warning).toHaveBeenCalledWith('Some files were skipped');
      expect(mockPageProps.flash.warning).toBeNull();
    });
  });

  describe('validation error watching', () => {
    test('can suppress inline validation toasts while keeping flash feedback', async () => {
      const enabled = ref(false);
      const { initializeToasts } = useToasts();
      scope.run(() => initializeToasts({ validationErrors: () => enabled.value }));
      mockPageProps.errors = { email: 'Required' };
      await nextTick();
      expect(mockToast.error).not.toHaveBeenCalled();
      mockPageProps.flash = { success: 'Saved', error: null, info: null };
      await nextTick();
      expect(mockToast.success).toHaveBeenCalledWith('Saved');
      enabled.value = true;
      mockPageProps.errors = { email: 'Invalid' };
      await nextTick();
      expect(mockToast.error).toHaveBeenCalledWith('email: Invalid');
    });

    test('shows validation errors in local environment', async () => {
      const { initializeToasts } = useToasts();

      mockPageProps.app.env = 'local';
      scope.run(() => initializeToasts());
      await nextTick();
      vi.clearAllMocks();

      mockPageProps.errors = { email: 'Required', password: 'Too short' };
      await nextTick();

      expect(mockToast.error).toHaveBeenCalledWith('email: Required');
      expect(mockToast.error).toHaveBeenCalledWith('password: Too short');
    });
  });
});
