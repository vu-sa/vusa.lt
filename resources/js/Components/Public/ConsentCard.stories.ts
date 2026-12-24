import preview from '#storybook/preview';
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
      consentUndecided: true,
      pageProps: {
        organization: { ...baseOrganization, privacyPageUrl: '/lt/privatumo-politika' },
      },
    }),
  ],
  parameters: {
    layout: 'fullscreen',
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '240px' } },
  },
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

export const Phone = meta.story({
  ...phoneStory,
  parameters: {
    docs: { story: { inline: false, height: '280px' } },
  },
});
