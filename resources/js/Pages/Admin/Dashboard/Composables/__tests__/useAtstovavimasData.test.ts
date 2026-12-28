import { describe, expect, it } from 'vite-plus/test';

import type { InstitutionActivityStatusName } from '@/Types/InstitutionActivity';

import type { AtstovavimasInstitution, AtstovavimasUser } from '../../types';
import { useAtstovavimasData } from '../useAtstovavimasData';

const institution = (
  id: string,
  status: InstitutionActivityStatusName,
  priority: number,
): AtstovavimasInstitution => ({
  id,
  name: `Institution ${id}`,
  meetings: [],
  activity_status: {
    status,
    requires_action: ['no_activity', 'approaching', 'overdue'].includes(status),
    priority,
    periodicity_days: 30,
    effective_days_since_activity: status === 'no_activity' ? null : 30,
    progress_percentage: status === 'no_activity' ? null : 100,
    last_activity_type: status === 'no_activity' ? null : 'meeting',
    last_activity_at: status === 'no_activity' ? null : '2025-10-01T10:00:00.000Z',
    last_meeting_at: status === 'no_activity' ? null : '2025-10-01T10:00:00.000Z',
    next_meeting_at: null,
    active_check_in_until: null,
  },
});

describe('useAtstovavimasData', () => {
  it('adds the institutions the user serves as secretary for, once, next to their duty ones', () => {
    const user = { current_or_upcoming_duties: [{ institution_id: '1' }] } as AtstovavimasUser;
    const userInstitutions = [
      institution('1', 'healthy', 0),
      { ...institution('2', 'overdue', 50), is_secretary: true },
    ];

    const data = useAtstovavimasData(user, userInstitutions);

    expect(data.institutions.value.map((item) => item.id)).toEqual(['1', '2']);
  });
});
