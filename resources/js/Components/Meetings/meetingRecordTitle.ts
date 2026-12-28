import { getActiveLanguage } from 'laravel-vue-i18n';

import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { LocaleEnum } from '@/Types/enums';
import { formatMeetingDateTime } from '@/Utils/MeetingDisplay';
import { genitivizeEveryWord } from '@/Utils/String';

interface TitledMeeting {
  start_time: string;
  type?: string | null;
  /** "posėdis", "jungtinis posėdis" … */
  noun: string;
  /** The only institution; a joint meeting has none in its title. */
  institution?: Parameters<typeof getTranslatedValue>[0];
}

/** The meeting record's headline in parts, so the page can link the institution: "2026 m. spalio 14 d." + "VU SA parlamento" + "posėdis". */
export function meetingRecordTitleParts({ start_time, type, noun, institution }: TitledMeeting) {
  const locale = getActiveLanguage() === 'en' ? LocaleEnum.EN : LocaleEnum.LT;
  const name = getTranslatedValue(institution, locale);

  return {
    before: formatMeetingDateTime(
      { start_time, type } as Parameters<typeof formatMeetingDateTime>[0],
      { year: 'numeric', month: 'long', day: 'numeric' },
      locale,
    ),
    institution: name ? (locale === LocaleEnum.LT ? genitivizeEveryWord(name) : name) : null,
    after: noun,
  };
}

export function meetingRecordTitle(meeting: TitledMeeting): string {
  const { before, institution, after } = meetingRecordTitleParts(meeting);

  return [before, institution, after].filter(Boolean).join(' ');
}
