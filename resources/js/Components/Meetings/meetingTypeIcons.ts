import { Mail, Users, Video } from '@lucide/vue';

import { MeetingType } from '@/Types/enums';

export const meetingTypeIcons = {
  [MeetingType.InPerson]: Users,
  [MeetingType.Remote]: Video,
  [MeetingType.Email]: Mail,
};
