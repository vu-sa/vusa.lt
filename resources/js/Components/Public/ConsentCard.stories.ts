import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { useCookieConsent } from '@/Composables/useCookieConsent';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { publicPageProps } from '@/mocks/publicPageProps';
import { publicStage } from '@/mocks/publicPageStory';

import ConsentCard from './ConsentCard.vue';

const baseOrganization = publicPageProps().organization;

/** Fixed bottom notice explaining session cookies and cookieless analytics. */
const meta = preview.meta({
  title: 'Public/Chrome/Consent',
  component: ConsentCard,
  globals: { surface: 'public' },
  decorators: [
    publicStage({
      pageProps: {
        organization: { ...baseOrganization, privacyPageUrl: '/lt/privatumo-politika' },
      },
    }),
  ],
  parameters: {
    layout: 'fullscreen',
    consentUndecided: true,
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '240px' } },
  },
  render: () => ({
    components: { ConsentCard },
    setup() {
      const { decided } = useCookieConsent();

      return { decided };
    },
    template: '<ConsentCard v-if="!decided" />',
  }),
});

export default meta;

export const WithPrivacyLink = meta.story();

export const WithoutPrivacyLink = meta.story({
  parameters: {
    pageProps: {
      organization: { ...baseOrganization, privacyPageUrl: null },
    },
  },
});

/** Mirrors `PublicLayout` unmounting the notice once the visitor acknowledges it. */
export const Dismissed = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Supratau' }));
    await waitFor(() =>
      expect(canvas.queryByRole('button', { name: 'Supratau' })).not.toBeInTheDocument(),
    );
  },
});

export const Phone = meta.story({
  ...phoneStory,
  parameters: {
    docs: { story: { inline: false, height: '280px' } },
  },
});
