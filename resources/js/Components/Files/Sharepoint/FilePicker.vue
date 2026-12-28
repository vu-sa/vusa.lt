<template>
  <Dialog v-model:open="dialogOpen">
    <DialogTrigger as-child>
      <!-- Callers pass their own button so it matches the actions around it. -->
      <slot name="trigger" :loading>
        <Button :size :disabled="loading" variant="outline" voice="sentence">
          <slot />
        </Button>
      </slot>
    </DialogTrigger>
    <DialogContent
      close-at="corner"
      class="h-[85vh] w-[1400px] gap-0 overflow-hidden p-0 sm:max-w-[95vw]"
      :show-close-button="true"
    >
      <DialogTitle class="sr-only">
        {{ options.title }}
      </DialogTitle>
      <iframe
        ref="iframeRef"
        :name="iframeName"
        :title="options.title"
        class="h-full w-full border-0"
      />
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import type { PublicClientApplication } from '@azure/msal-browser';
import { usePage } from '@inertiajs/vue3';
import { ref, watch, nextTick } from 'vue';

import { Button, type ButtonVariants } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogTrigger, DialogTitle } from '@/Components/ui/dialog';

import type { FilePickerOptions, Item } from './picker.ts';

defineProps<{
  loading?: boolean;
  round?: boolean;
  size?: ButtonVariants['size'];
}>();

const emit = defineEmits<{
  pick: [items: Item[]];
}>();

// random string generate
const channelId = Math.random().toString(36).substring(7);
const iframeName = `sp-picker-${channelId}`;

const dialogOpen = ref(false);
const iframeRef = ref<HTMLIFrameElement | null>(null);

// SharePoint picker configuration. Configurable via VITE_SHAREPOINT_PICKER_*
// env vars, falling back to the VU SR archive defaults.
const sharePointBaseUrl =
  import.meta.env.VITE_SHAREPOINT_PICKER_BASE_URL ?? 'https://vustudentuatstovybe.sharepoint.com';
const sharePointSiteUrl =
  import.meta.env.VITE_SHAREPOINT_PICKER_SITE_URL ?? `${sharePointBaseUrl}/sites/vieningai`;
const sharePointList =
  import.meta.env.VITE_SHAREPOINT_PICKER_LIST ?? 'Bendrai naudojami dokumentai';
const sharePointFolder = import.meta.env.VITE_SHAREPOINT_PICKER_FOLDER ?? 'Dokumentų sistema';

const options: FilePickerOptions = {
  sdk: '8.0',
  entry: {
    sharePoint: {
      byPath: {
        web: sharePointSiteUrl,
        list: sharePointList,
        folder: sharePointFolder,
      },
    },
  },
  authentication: {},
  messaging: {
    origin: usePage().props.app.url,
    channelId,
  },
  typesAndSources: {
    mode: 'files',
    access: {
      mode: 'read',
    },
    pivots: {
      oneDrive: false,
      shared: false,
      myOrganization: false,
    },
    locations: {
      sharePoint: {
        byPath: {
          folder: sharePointSiteUrl,
        },
      },
    },
  },
  selection: {
    mode: 'multiple',
    maximumCount: 20,
  },
  leftNav: {
    enabled: false,
  },
  title: 'Select Documents from SharePoint Archive',
};

const baseUrl = sharePointBaseUrl;

const msalParams = {
  auth: {
    authority: `https://login.microsoftonline.com/${import.meta.env.VITE_SHAREPOINT_TENANT_ID}`,
    clientId: import.meta.env.VITE_SHAREPOINT_CLIENT_ID,
    redirectUri: usePage().props.app.url,
  },
};

/**
 * MSAL needs `crypto.subtle`, which only exists in secure contexts — constructing it during
 * setup crashes the whole panel on plain http. Initialized on first dialog open instead.
 */
let msalApp: PublicClientApplication | null = null;
let msalReady: Promise<unknown> | null = null;

function ensureMsal(): Promise<unknown> {
  if (!msalReady) {
    msalReady = import('@azure/msal-browser')
      .then(async ({ PublicClientApplication }) => {
        msalApp = new PublicClientApplication(msalParams);
        await msalApp.initialize();
        return msalApp.handleRedirectPromise().catch(() => null);
      })
      .catch((error: unknown) => {
        msalReady = null;
        msalApp = null;
        throw error;
      });
  }

  return msalReady;
}

async function getToken(command): Promise<string> {
  const authParams = { scopes: [`${command.resource.replace(/\/$/, '')}/.default`] };

  await ensureMsal();
  const app = msalApp!;

  try {
    const resp = await app.acquireTokenSilent(authParams!);
    return resp.accessToken;
  } catch {
    try {
      const resp = await app.loginPopup(authParams!);
      app.setActiveAccount(resp.account);

      if (resp.idToken) {
        const resp2 = await app.acquireTokenSilent(authParams!);
        return resp2.accessToken;
      }
      throw new Error('Authentication failed: No ID token received');
    } catch (authError) {
      console.error('SharePoint authentication failed:', authError);
      throw new Error(`Authentication failed: ${authError.message || 'Please try again'}`, {
        cause: authError,
      });
    }
  }
}

let port: MessagePort | null = null;
let messageListener: ((event: MessageEvent) => void) | null = null;

async function loadPickerInIframe() {
  try {
    const iframe = iframeRef.value;
    if (!iframe) return;

    const accessToken = await getToken({
      resource: baseUrl,
      command: 'authenticate',
      type: 'SharePoint',
    });

    const queryString = new URLSearchParams({
      filePicker: JSON.stringify(options),
      locale: 'en-us',
    });

    const url = `${baseUrl}/_layouts/15/FilePicker.aspx?${queryString}`;

    // Create a form targeting the iframe and submit it with the access token
    const form = document.createElement('form');
    form.setAttribute('action', url);
    form.setAttribute('method', 'POST');
    form.setAttribute('target', iframeName);

    const tokenInput = document.createElement('input');
    tokenInput.setAttribute('type', 'hidden');
    tokenInput.setAttribute('name', 'access_token');
    tokenInput.setAttribute('value', accessToken);
    form.appendChild(tokenInput);

    // Temporarily append form to document body, submit, then remove
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);

    // Set up PostMessage listener for iframe communication
    setupMessageListener(iframe);
  } catch (error) {
    console.error('SharePoint FilePicker error:', error);
    dialogOpen.value = false;
  }
}

function setupMessageListener(iframe: HTMLIFrameElement) {
  // Clean up any previous listener
  cleanupMessageListener();

  messageListener = (event: MessageEvent) => {
    if (event.source && event.source === iframe.contentWindow) {
      const message = event.data;

      if (message.type === 'initialize' && message.channelId === options.messaging.channelId) {
        port = event.ports[0];
        port.addEventListener('message', channelMessageListener);
        port.start();

        port.postMessage({
          type: 'activate',
        });
      }
    }
  };

  window.addEventListener('message', messageListener);
}

async function channelMessageListener(message: MessageEvent): Promise<void> {
  const payload = message.data;

  switch (payload.type) {
    case 'notification': {
      const notification = payload.data;
      if (notification.notification === 'page-loaded') {
        // Picker page is loaded and ready for user interaction
      }
      break;
    }

    case 'command': {
      // All commands must be acknowledged
      port?.postMessage({
        type: 'acknowledge',
        id: message.data.id,
      });

      const command = payload.data;

      switch (command.command) {
        case 'authenticate':
          try {
            const token = await getToken(command);

            if (!token) {
              throw new Error('Unable to obtain a token.');
            }

            port?.postMessage({
              type: 'result',
              id: message.data.id,
              data: {
                result: 'token',
                token,
              },
            });
          } catch (error) {
            console.error('SharePoint authentication error:', error);
            port?.postMessage({
              type: 'result',
              id: message.data.id,
              data: {
                result: 'error',
                error: {
                  code: 'unableToObtainToken',
                  message: error.message || 'Authentication failed. Please try again.',
                },
              },
            });
          }
          break;

        case 'close':
          dialogOpen.value = false;
          break;

        case 'pick':
          try {
            emit('pick', message.data.data.items);

            port?.postMessage({
              type: 'result',
              id: message.data.id,
              data: {
                result: 'success',
              },
            });

            cleanup();
            dialogOpen.value = false;
          } catch (error) {
            port?.postMessage({
              type: 'result',
              id: message.data.id,
              data: {
                result: 'error',
                error: {
                  code: 'unusableItem',
                  message: error.message,
                },
              },
            });
          }
          break;

        default:
          port?.postMessage({
            type: 'result',
            id: message.data.id,
            data: {
              result: 'error',
              error: {
                code: 'unsupportedCommand',
                message: command.command,
              },
            },
          });
          break;
      }
      break;
    }
  }
}

function cleanupMessageListener() {
  if (messageListener) {
    window.removeEventListener('message', messageListener);
    messageListener = null;
  }
}

function cleanup() {
  if (port) {
    port.postMessage({
      type: 'result',
      id: 'close',
      data: { result: 'success' },
    });
    port.close();
    port = null;
  }
  cleanupMessageListener();
}

// Load picker when dialog opens, cleanup when it closes
watch(dialogOpen, async (isOpen) => {
  if (isOpen) {
    await nextTick();
    loadPickerInIframe();
  } else {
    cleanup();
  }
});
</script>
