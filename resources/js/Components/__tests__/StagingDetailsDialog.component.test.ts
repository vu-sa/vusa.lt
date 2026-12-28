import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import StagingDetailsDialog from '@/Components/StagingDetailsDialog.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

function detailsFor(staging: Record<string, boolean>): string {
  vi.mocked(usePage).mockReturnValue(createMockPage({ staging }));

  return mount(StagingDetailsDialog, { props: { open: true }, global: { stubs: commonStubs } })
    .get('[data-slot="staging-details"]')
    .text();
}

describe('StagingDetailsDialog', () => {
  it('lists every difference', () => {
    const details = detailsFor({
      isStaging: true,
      filesReadOnly: true,
      sharepointReadOnly: true,
      mailToRequester: true,
    });

    expect(details).toContain('staging.topics.reset');
    expect(details).toContain('staging.topics.files');
    expect(details).toContain('staging.topics.sharepoint_read_only');
    expect(details).toContain('staging.topics.mail');
  });

  it('tells reviewers SharePoint writes go to the test site when staging SharePoint is writable', () => {
    const details = detailsFor({
      isStaging: true,
      filesReadOnly: false,
      sharepointReadOnly: false,
    });

    expect(details).toContain('staging.topics.sharepoint_test_site');
    expect(details).not.toContain('staging.topics.files');
    expect(details).not.toContain('staging.topics.mail');
  });
});
