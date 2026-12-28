import {
  CalendarDays,
  Eye,
  FileCheck,
  ListTodo,
  Megaphone,
  MessageSquare,
  ShieldCheck,
} from '@lucide/vue';
import { describe, expect, it } from 'vite-plus/test';

import {
  getNotificationFamily,
  getNotificationContext,
  getNotificationCategoryTag,
  getNotificationPrimaryAction,
  getNotificationPrimaryActionIcon,
  getNotificationSecondaryAction,
  type Notification,
  type NotificationData,
} from '@/Composables/useNotificationFormatting';
import { FAMILY } from '@/Constants/entityTypes';

const make = (data: NotificationData): Notification => ({
  id: '1',
  type: 'App\\Notifications\\TaskAssignedNotification',
  data,
  created_at: '2026-09-20T10:00:00Z',
  read_at: null,
});

describe('notification contract readers', () => {
  it('reads the primary and secondary action from the contract', () => {
    const notification = make({
      primaryAction: { label: 'Registruoti posėdį', url: '/a' },
      secondaryAction: { label: 'Pranešti apie veiklą', url: '/b' },
    });

    expect(getNotificationPrimaryAction(notification)).toEqual({
      label: 'Registruoti posėdį',
      url: '/a',
    });
    expect(getNotificationSecondaryAction(notification)).toEqual({
      label: 'Pranešti apie veiklą',
      url: '/b',
    });
  });

  it('falls back to the legacy actions list for rows stored before the contract', () => {
    const notification = make({
      actions: [
        { label: 'Peržiūrėti', url: '/old' },
        { label: 'Antras', url: '/old-2' },
      ],
    });

    expect(getNotificationPrimaryAction(notification)?.url).toBe('/old');
    expect(getNotificationSecondaryAction(notification)?.url).toBe('/old-2');
  });

  it('prefers the contract over the legacy list and treats a null action as absent', () => {
    const notification = make({
      primaryAction: { label: 'Nauja', url: '/new' },
      secondaryAction: null,
      actions: [{ label: 'Sena', url: '/old' }],
    });

    expect(getNotificationPrimaryAction(notification)?.url).toBe('/new');
    expect(getNotificationSecondaryAction(notification)).toBeNull();
  });

  it('returns null when a notification only reports something', () => {
    const notification = make({ title: 'Sveiki' });

    expect(getNotificationPrimaryAction(notification)).toBeNull();
    expect(getNotificationSecondaryAction(notification)).toBeNull();
  });

  it('defaults context to no rows and caps it at four', () => {
    expect(getNotificationContext(make({}))).toEqual([]);

    const rows = Array.from({ length: 6 }, (_, i) => ({ label: `L${i}`, value: `V${i}` }));

    expect(getNotificationContext(make({ context: rows }))).toHaveLength(4);
  });
});

describe('notification colour family', () => {
  it('is the family of the record the category stands for', () => {
    expect(getNotificationFamily(make({ category: 'meeting' }))).toBe(FAMILY.representation);
    expect(getNotificationFamily(make({ category: 'reservation' }))).toBe(FAMILY.reservations);
    expect(getNotificationFamily(make({ category: 'duty' }))).toBe(FAMILY.people);
  });

  it('ignores the colour a row was stored with, so old and new rows match', () => {
    expect(getNotificationFamily(make({ category: 'meeting', color: 'cat-8' }))).toBe(
      FAMILY.representation,
    );
    expect(getNotificationFamily(make({ category: 'task', color: 'orange' }))).toBe(FAMILY.tasks);
  });

  it('has none for system notices and unknown types', () => {
    expect(getNotificationFamily(make({ category: 'system', color: 'red' }))).toBeUndefined();
    expect(
      getNotificationFamily({ ...make({}), type: 'App\\Notifications\\SomethingElse' }),
    ).toBeUndefined();
  });
});

describe('notification category tag', () => {
  it('extracts human-readable category tag from category, modelKey or type', () => {
    expect(getNotificationCategoryTag(make({ category: 'task' }))).toBe('Užduotis');
    expect(getNotificationCategoryTag(make({ category: 'meeting' }))).toBe('Posėdis');
    expect(getNotificationCategoryTag(make({ category: 'reservation' }))).toBe('Rezervacija');
    expect(getNotificationCategoryTag(make({ category: 'comment' }))).toBe('Komentaras');
    expect(getNotificationCategoryTag(make({ modelClass: 'Duty' }))).toBe('Pareigybė');
    expect(
      getNotificationCategoryTag({
        ...make({}),
        type: 'App\\Notifications\\StudentRepRegistrationNotification',
      }),
    ).toBe('Registracija');
    expect(
      getNotificationCategoryTag({ ...make({}), type: 'App\\Notifications\\UnknownNotification' }),
    ).toBe('Pranešimas');
  });
});

describe('notification primary action icons', () => {
  it.each([
    ['TaskAssignedNotification', 'task', ListTodo],
    ['TaskReminderNotification', 'task', ListTodo],
    ['CommentPostedNotification', 'comment', MessageSquare],
    ['MeetingReminderNotification', 'meeting', CalendarDays],
    ['MeetingAgendaCompletedNotification', 'meeting', FileCheck],
    ['ApprovalRequestedNotification', 'reservation', ShieldCheck],
    ['InstitutionActivityNotification', 'institution', Megaphone],
    ['UnknownNotification', 'system', Eye],
  ])('chooses an action icon for %s', (type, category, icon) => {
    expect(getNotificationPrimaryActionIcon({ ...make({ category }), type })).toBe(icon);
  });
});
