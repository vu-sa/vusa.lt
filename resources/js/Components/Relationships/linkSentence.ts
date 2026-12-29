import { trans as $t } from 'laravel-vue-i18n';

import { InstitutionTypeLinkScope } from '@/Types/enums';

import type { RelationshipSubject } from './types';

export interface LinkSides {
  subject: RelationshipSubject;
  recordName: string;
  otherName: string;
  direction: 'outgoing' | 'incoming';
  mutual: boolean;
  scope?: InstitutionTypeLinkScope;
}

/** The arrow points from the body that sees to the body that is seen. */
export const linkEnds = ({ recordName, otherName, direction }: LinkSides) =>
  direction === 'outgoing'
    ? { seer: recordName, seen: otherName }
    : { seer: otherName, seen: recordName };

/** Who sees whose meetings, in one sentence with the real names. */
export function linkSentence(sides: LinkSides): string {
  const scope =
    sides.subject === 'type' ? (sides.scope ?? InstitutionTypeLinkScope.SameTenant) : 'institution';

  return $t(`relationships.sees.${scope}${sides.mutual ? '_mutual' : ''}`, linkEnds(sides));
}
