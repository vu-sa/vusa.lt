import preview from '#storybook/preview';
import type { NotificationTypeOption } from '@/Features/Admin/Notifications/NotificationTypeRow.vue';
import { pageForm } from '@/mocks/formStory';

import ShowNotificationSettings from './ShowNotificationSettings.vue';

const type = (
  value: string,
  section: string,
  sectionModelEnumKey: string,
  overrides: Partial<NotificationTypeOption> = {},
): NotificationTypeOption => ({
  value,
  section,
  sectionModelEnumKey,
  lockedEmail: null,
  email: 'digest',
  push: false,
  ...overrides,
});

/** Which notifications arrive, where and when. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Home and account/Notification settings',
  component: ShowNotificationSettings,
  globals: { surface: 'admin' },
  argTypes: {
    notificationTypes: { control: false },
    notificationPreferences: { control: false },
    defaultEmail: { control: false },
  },
  args: {
    notificationTypes: [
      type('task_assigned', 'task', 'TASK'),
      type('task_reminder', 'task', 'TASK', { email: 'immediate', push: true }),
      type('meeting_reminder', 'meeting', 'MEETING'),
      type('reservation_status_changed', 'reservation', 'RESERVATION'),
      type('member_registration', 'registration', 'FORM', {
        lockedEmail: 'immediate',
        email: 'immediate',
      }),
    ],
    notificationPreferences: {
      digest_frequency_hours: 24,
      digest_send_hour: 15,
      emails: [],
      muted_until: null,
      reminder_settings: { task_reminder_days: [3], meeting_reminder_hours: [24] },
    },
    availableEmails: [
      { email: 'ieva@vusa.lt', label: 'Pareigų paštas', type: 'duty' },
      { email: 'ieva.petrauskaite@mif.stud.vu.lt', label: 'Asmeninis paštas', type: 'user' },
    ],
    defaultEmail: 'ieva@vusa.lt',
  },
});

export default meta;

export const Default = meta.story();
