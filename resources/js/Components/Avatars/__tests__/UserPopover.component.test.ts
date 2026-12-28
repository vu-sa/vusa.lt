import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { toast } from 'vue-sonner';

import type { AvatarSize } from '@/Components/ui/avatar';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';

import UserAvatar from '../UserAvatar.vue';
import UserPopover, { type PopoverUser } from '../UserPopover.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('vue-sonner', () => ({
  toast: {
    success: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
  },
}));

const { stubGlobal, restoreGlobals } = scopedGlobals();
const mockFetch = vi.fn();

function jsonResponse(body: unknown, status = 200) {
  return {
    ok: status >= 200 && status < 300,
    status,
    headers: new Headers({ 'content-type': 'application/json' }),
    json: () => Promise.resolve(body),
    text: () => Promise.resolve(JSON.stringify(body)),
    clone() {
      return this;
    },
  };
}

const adminPage = () =>
  createMockPage({
    app: { path: 'mano/users' },
    auth: {
      can: {
        index: { user: true },
      },
    },
  });

const publicPage = () =>
  createMockPage({
    app: { path: 'lt/naujienos' },
    auth: {
      can: {
        index: { user: true },
      },
    },
  });

const adminPageWithoutPermission = () =>
  createMockPage({
    app: { path: 'mano/users' },
    auth: {
      can: {
        index: { user: false },
      },
    },
  });

const makeUser = (overrides: Partial<PopoverUser> = {}): PopoverUser => ({
  id: 'u1',
  name: 'Jonas Jonaitis',
  ...overrides,
});

const hoverCardStubs = {
  ...commonStubs,
  HoverCard: {
    name: 'HoverCard',
    emits: ['update:open'],
    template: '<div data-stub="hover-card"><slot /></div>',
  },
  HoverCardTrigger: { template: '<div data-stub="hover-card-trigger"><slot /></div>' },
  HoverCardContent: { template: '<div data-stub="hover-card-content"><slot /></div>' },
};

const avatarStub = {
  props: ['user', 'size', 'interactive'],
  template: '<span class="user-avatar" />',
};

interface MountPopoverProps {
  user?: PopoverUser;
  showName?: boolean;
  size?: number | AvatarSize;
  clickable?: boolean;
  pressable?: boolean;
  photoOverride?: { path: string; focalPoint?: string };
}

const mountPopover = (
  props: MountPopoverProps = {},
  extraStubs: Record<string, unknown> = { UserAvatar: avatarStub },
) =>
  mount(UserPopover, {
    props: { user: makeUser(), ...props },
    global: {
      stubs: {
        ...hoverCardStubs,
        ISimpleIconsFacebook: { template: '<span />' },
        ...extraStubs,
      },
    },
  });

describe('UserPopover', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    stubGlobal('fetch', mockFetch);
    vi.mocked(usePage).mockReturnValue(createMockPage());
  });

  afterEach(restoreGlobals);

  it.each([false, true])(
    'renders compact avatars with readable initials (showName: %s)',
    (showName) => {
      const wrapper = mountPopover({ size: 'xxs', showName, clickable: false }, {});

      const avatar = wrapper.find('[data-slot="avatar"]');
      expect(avatar.classes()).toContain('size-5');
      expect(avatar.text()).toBe('JJ');
      expect(avatar.find('[data-slot="avatar-fallback"]').classes()).toContain('text-xs');
      if (showName) {
        expect(wrapper.find('[data-stub="hover-card-trigger"]').text()).toContain('Jonas Jonaitis');
      }
    },
  );

  it('uses the same override for the avatar and hover image, then falls back to the profile photo', async () => {
    const user = makeUser({
      profile_photo_path: '/profile.jpg',
      profile_photo_focal_point: '10% 20%',
    });
    const wrapper = mountPopover(
      { user, photoOverride: { path: '/term.jpg', focalPoint: '40% 60%' } },
      {},
    );

    const avatar = wrapper.getComponent(UserAvatar);
    const image = wrapper.get('[data-slot="media-image"]');
    expect(avatar.props('user')).toMatchObject({
      profile_photo_path: '/term.jpg',
      profile_photo_focal_point: '40% 60%',
    });
    expect(image.attributes('src')).toBe('/term.jpg');
    expect(image.attributes('style')).toContain('object-position: 40% 60%');

    await wrapper.setProps({ photoOverride: undefined });
    expect(avatar.props('user')).toEqual(user);
    expect(image.attributes('src')).toBe('/profile.jpg');
    expect(image.attributes('style')).toContain('object-position: 10% 20%');
  });

  it('renders the avatar trigger as a link in admin context with permission and id', () => {
    vi.mocked(usePage).mockReturnValue(adminPage());

    const wrapper = mountPopover({});

    const link = wrapper.find('[data-testid="inertia-link"]');
    expect(link.exists()).toBe(true);
    expect(link.attributes('href')).toContain('users.show');
    expect(link.find('.user-avatar').exists()).toBe(true);
  });

  it('renders the name trigger as a link in admin context with permission and id', () => {
    vi.mocked(usePage).mockReturnValue(adminPage());

    const wrapper = mountPopover({ showName: true });

    const link = wrapper.find('[data-testid="inertia-link"]');
    expect(link.exists()).toBe(true);
    expect(link.text()).toContain('Jonas Jonaitis');
    expect(link.attributes('href')).toContain('users.show');
  });

  it('does not render a link outside the admin context', () => {
    vi.mocked(usePage).mockReturnValue(publicPage());

    const wrapper = mountPopover({});

    expect(wrapper.find('[data-testid="inertia-link"]').exists()).toBe(false);
    expect(wrapper.find('[data-stub="hover-card-trigger"] div').exists()).toBe(true);
  });

  it('does not render a link without user view permission', () => {
    vi.mocked(usePage).mockReturnValue(adminPageWithoutPermission());

    const wrapper = mountPopover({});

    expect(wrapper.find('[data-testid="inertia-link"]').exists()).toBe(false);
  });

  it('does not render a link when the user has no id', () => {
    vi.mocked(usePage).mockReturnValue(adminPage());

    const wrapper = mountPopover({ user: makeUser({ id: undefined }) });

    expect(wrapper.find('[data-testid="inertia-link"]').exists()).toBe(false);
  });

  it('opens the contacts on a press when pressable, without an empty photo', async () => {
    const wrapper = mount(UserPopover, {
      props: {
        user: makeUser({ email: 'jonas@vusa.lt', phone: '+37060000000' }),
        size: 'xxs',
        pressable: true,
      },
      attachTo: document.body,
    });

    expect(document.querySelector('a[href^="tel:"]')).toBeNull();
    await wrapper.get('button').trigger('click');

    await vi.waitFor(() =>
      expect(document.querySelector('a[href="tel:+37060000000"]')).not.toBeNull(),
    );
    expect(document.querySelector('a[href="mailto:jonas@vusa.lt"]')).not.toBeNull();
    expect(document.querySelector('[data-slot="popover-content"]')!.textContent).not.toContain(
      'JJ',
    );
    wrapper.unmount();
  });

  it('allows explicit opt-out with clickable=false in admin context', () => {
    vi.mocked(usePage).mockReturnValue(adminPage());

    const wrapper = mountPopover({ clickable: false });

    expect(wrapper.find('[data-testid="inertia-link"]').exists()).toBe(false);
  });

  it('does not force linking when clickable=true outside admin context or without permission', () => {
    vi.mocked(usePage).mockReturnValue(publicPage());
    expect(mountPopover({ clickable: true }).find('[data-testid="inertia-link"]').exists()).toBe(
      false,
    );

    vi.mocked(usePage).mockReturnValue(adminPageWithoutPermission());
    expect(mountPopover({ clickable: true }).find('[data-testid="inertia-link"]').exists()).toBe(
      false,
    );
  });

  it('fetches and shows one inflected current duty, extra count and profile link on open, once per user', async () => {
    vi.mocked(usePage).mockReturnValue(adminPage());
    mockFetch.mockResolvedValueOnce(
      jsonResponse({
        success: true,
        data: {
          image: null,
          current_duty: {
            name: 'Studentų atstovas',
            use_original_duty_name: false,
            institution: 'MIF taryba',
            pronouns: { lt: 'ji/jos', en: 'she/her' },
          },
          current_duties_count: 3,
        },
      }),
    );

    const wrapper = mountPopover({ user: makeUser({ name: 'Ieva Petrauskaitė' }) });

    expect(mockFetch).not.toHaveBeenCalled();
    expect(wrapper.find('[data-slot="user-card-duty"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="user-card-profile-link"]').exists()).toBe(false);

    wrapper.findComponent({ name: 'HoverCard' }).vm.$emit('update:open', true);
    await flushPromises();

    expect(mockFetch).toHaveBeenCalledTimes(1);
    expect(String(mockFetch.mock.calls[0]?.[0])).toContain('api.v1.admin.users.photo');
    expect(wrapper.get('[data-slot="user-card-duty"]').text()).toContain('Studentų atstovė');
    expect(wrapper.get('[data-slot="user-card-duty"]').text()).toContain('MIF taryba');
    expect(wrapper.get('[data-slot="user-card-duty-more"]').text()).toBe('+2');

    const profileLink = wrapper.get('[data-slot="user-card-profile-link"]');
    expect(profileLink.attributes('href')).toContain('users.show');
    expect(profileLink.text()).toContain('entity_actions.open:user');

    wrapper.findComponent({ name: 'HoverCard' }).vm.$emit('update:open', false);
    wrapper.findComponent({ name: 'HoverCard' }).vm.$emit('update:open', true);
    await flushPromises();
    expect(mockFetch).toHaveBeenCalledTimes(1);
  });

  it('fetches card data on open even when photoOverride is passed, while keeping the override image', async () => {
    vi.mocked(usePage).mockReturnValue(adminPage());
    mockFetch.mockResolvedValueOnce(
      jsonResponse({
        success: true,
        data: {
          image: {
            id: 1,
            url: '/fetched.jpg',
            thumb: '/fetched.jpg',
            srcset: null,
            width: 400,
            height: 300,
            focal_point: null,
            alt: null,
            author: null,
          },
          current_duty: {
            name: 'Pirmininkas',
            use_original_duty_name: true,
            institution: 'VU SA MIF',
            pronouns: null,
          },
          current_duties_count: 1,
        },
      }),
    );

    const wrapper = mountPopover(
      { photoOverride: { path: '/term.jpg', focalPoint: '40% 60%' } },
      {},
    );

    wrapper.findComponent({ name: 'HoverCard' }).vm.$emit('update:open', true);
    await flushPromises();

    expect(mockFetch).toHaveBeenCalledTimes(1);
    expect(wrapper.get('[data-slot="user-card-duty"]').text()).toContain('Pirmininkas');
    expect(wrapper.get('[data-slot="user-card-duty"]').text()).toContain('VU SA MIF');
    expect(wrapper.find('[data-slot="user-card-duty-more"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="user-card-profile-link"]').exists()).toBe(true);
    expect(wrapper.get('[data-slot="media-image"]').attributes('src')).toBe('/term.jpg');
  });

  it('keeps the card silent with no duty, no profile link and no error toast on 403', async () => {
    vi.mocked(usePage).mockReturnValue(adminPage());
    mockFetch.mockResolvedValueOnce(jsonResponse({ message: 'This action is unauthorized.' }, 403));

    const wrapper = mountPopover({ user: makeUser({ email: 'jonas@vusa.lt' }) });

    wrapper.findComponent({ name: 'HoverCard' }).vm.$emit('update:open', true);
    await flushPromises();

    expect(mockFetch).toHaveBeenCalledTimes(1);
    expect(wrapper.find('[data-slot="user-card-duty"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="user-card-profile-link"]').exists()).toBe(false);
    expect(toast.error).not.toHaveBeenCalled();
    expect(wrapper.text()).toContain('jonas@vusa.lt');
  });
});
