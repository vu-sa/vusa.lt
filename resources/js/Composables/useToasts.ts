import { router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { watch } from 'vue';
import { toast, type ExternalToast } from 'vue-sonner';

import { afterQuietMode } from './useQuietMode';

/**
 * Unified toast notification composable
 * Handles flash messages, validation errors, and prevents duplicate toasts
 */
type ToastType = 'success' | 'info' | 'warning' | 'error';

type ToastOptions = Pick<ExternalToast, 'duration' | 'description' | 'action'>;

const recentToasts = new Set<string>();

export function useToasts() {
  /**
   * Show toast with deduplication and optional custom duration/description
   */
  const showToast = (type: ToastType, message: string, options?: ToastOptions) => {
    // Prevent duplicate toasts within 1 second
    const key = `${type}:${message}`;
    if (!options?.action) {
      if (recentToasts.has(key)) return;
      recentToasts.add(key);
      setTimeout(() => recentToasts.delete(key), 1000);
    }

    const show = () => {
      if (options && Object.keys(options).length > 0) {
        toast[type](message, options);
      } else {
        toast[type](message);
      }
    };
    if (type === 'error') show();
    else afterQuietMode(show);
  };

  /**
   * Watch flash messages and show toasts
   */
  const watchFlashMessages = () => {
    watch(
      () => usePage().props.flash,
      (flash, oldFlash) => {
        if (!flash) return;
        const types = ['success', 'info', 'warning', 'error'] as const;

        types.forEach((type) => {
          if (flash[type] && flash[type] !== oldFlash?.[type]) {
            // Check for custom options
            const options: ToastOptions = {};

            if (flash.toast_duration) {
              options.duration = flash.toast_duration;
            }

            if (flash.toast_description) {
              options.description = flash.toast_description;
            }

            const action = flash.toast_action;
            if (action && type === (flash.success ? 'success' : 'warning')) {
              options.action = {
                label: $t('common.open'),
                onClick: () => router.visit(action.url),
              };
              flash.toast_action = null;
            }

            showToast(type, flash[type], options);
            flash[type] = null;
          }
        });

        // Clear toast options after use
        if (flash.toast_action) {
          flash.toast_action = null;
        }
        if (flash.toast_duration) {
          flash.toast_duration = null;
        }
        if (flash.toast_description) {
          flash.toast_description = null;
        }
      },
      { deep: true, immediate: true },
    );
  };

  /**
   * Watch validation errors
   */
  const watchValidationErrors = (shouldShow: () => boolean) => {
    watch(
      () => usePage().props.errors,
      (errors) => {
        if (!shouldShow()) return;
        if (errors) {
          Object.entries(errors).forEach(([key, value]) => {
            showToast('error', `${key}: ${value}`);
          });
        }
      },
    );
  };

  /**
   * Initialize all toast watchers
   */
  const initializeToasts = (options: { validationErrors?: () => boolean } = {}) => {
    watchFlashMessages();
    watchValidationErrors(options.validationErrors ?? (() => true));
  };

  return {
    showToast,
    initializeToasts,
    // Direct toast methods for component usage
    success: (message: string, options?: { duration?: number; description?: string }) =>
      showToast('success', message, options),
    error: (message: string, options?: { duration?: number; description?: string }) =>
      showToast('error', message, options),
    info: (message: string, options?: { duration?: number; description?: string }) =>
      showToast('info', message, options),
    warning: (message: string, options?: { duration?: number; description?: string }) =>
      showToast('warning', message, options),
  };
}
