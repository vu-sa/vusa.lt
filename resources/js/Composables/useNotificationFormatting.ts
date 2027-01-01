import {
  Bell,
  Bookmark,
  BriefcaseBusiness,
  CalendarCheck,
  CalendarDays,
  ClipboardList,
  Eye,
  FileCheck,
  FileText,
  ListChecks,
  ListTodo,
  Megaphone,
  MessageSquare,
  Presentation,
  Puzzle,
  ShieldCheck,
  User,
  type LucideIcon,
} from '@lucide/vue';
/**
 * Notification Formatting Composable
 *
 * Provides unified formatting utilities for notification display
 * across toasts, dropdown indicator, and full page views.
 * Handles both new standardized structure and legacy notification formats.
 */
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import type { Component } from 'vue';

import { getEntityTypeDefinition, type EntityCategory } from '@/Constants/entityTypes';
import { ModelEnum } from '@/Types/enums';
import { formatNearDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

export interface NotificationAction {
  label: string;
  url: string;
}

export interface NotificationContextRow {
  label: string;
  value: string;
}

// Notification data structure (supports both new and legacy formats)
export interface NotificationData {
  // New standardized structure
  category?: string;
  modelClass?: string;
  title?: string;
  body?: string;
  /** Plain-text user content (e.g. the comment); render as text, never v-html. */
  excerpt?: string | null;
  url?: string;
  icon?: string;
  color?: string;
  primaryAction?: NotificationAction | null;
  secondaryAction?: NotificationAction | null;
  context?: NotificationContextRow[];
  /** @deprecated Rows stored before PR 6.1; read primaryAction / secondaryAction instead. */
  actions?: NotificationAction[];
  subject?: {
    modelClass: string;
    name: string;
    image?: string;
  };
  object?: {
    modelClass: string;
    name: string | null;
    url: string;
    id?: string;
  };
  // Legacy fields for backward compatibility
  text?: string;
  message?: string;
}

export interface Notification {
  id: string;
  type: string;
  data: NotificationData;
  created_at: string;
  read_at: string | null;
}

/**
 * Extract notification type (class name without namespace)
 */
export function getNotificationType(notification: Notification): string {
  const typeParts = notification.type.split('\\');
  return typeParts[typeParts.length - 1] || 'Unknown';
}

/**
 * Get the model enum key from notification data
 */
export function getModelEnumKey(data: NotificationData): keyof typeof ModelEnum | null {
  const modelClass = data.modelClass || data.object?.modelClass;

  if (!modelClass) return null;

  // Handle direct ModelEnum keys (e.g., 'TASK', 'MEETING')
  if (modelClass === modelClass.toUpperCase()) {
    return modelClass as keyof typeof ModelEnum;
  }

  // Map model class names to ModelEnum keys
  const mapping: Record<string, keyof typeof ModelEnum> = {
    Reservation: 'RESERVATION',
    ReservationResource: 'RESERVATION_RESOURCE',
    Task: 'TASK',
    Meeting: 'MEETING',
    Comment: 'COMMENT',
    Duty: 'DUTY',
    Form: 'FORM',
    Survey: 'SURVEY',
    User: 'USER',
    Institution: 'INSTITUTION',
  };

  return mapping[modelClass] || null;
}

/**
 * Get notification icon component
 */
export function getNotificationIcon(notification: Notification): Component {
  const { data } = notification;

  // Try to get model-specific icon first
  const modelKey = getModelEnumKey(data);
  if (modelKey) {
    const icon = getEntityTypeDefinition(modelKey)?.icon;
    if (icon) return icon;
  }

  // Fall back to category-based icons
  const { category } = data;
  switch (category) {
    case 'comment':
      return MessageSquare;
    case 'task':
      return ListChecks;
    case 'reservation':
      return Bookmark;
    case 'meeting':
      return Presentation;
    case 'registration':
      return FileText;
    case 'user':
      return User;
    case 'duty':
      return Puzzle;
    default:
      // Legacy type-based mapping
      return getIconByType(getNotificationType(notification));
  }
}

/**
 * Get icon by notification type (legacy support)
 */
function getIconByType(type: string): Component {
  switch (type) {
    case 'ModelCommented':
    case 'CommentPostedNotification':
      return MessageSquare;
    case 'MemberRegistered':
    case 'MemberRegistrationNotification':
    case 'StudentRepRegistrationNotification':
      return FileText;
    case 'UserAttachedToModel':
    case 'AssignedToResourceNotification':
      return User;
    case 'TaskAssignedNotification':
    case 'TaskCompletedNotification':
    case 'TaskOverdueNotification':
    case 'TaskCreatedNotification':
    case 'TaskReminderNotification':
      return ListChecks;
    case 'ReservationStatusChangedNotification':
      return Bookmark;
    case 'MeetingReminderNotification':
      return Presentation;
    case 'DutyExpiringNotification':
      return Puzzle;
    case 'WelcomeNotification':
      return User;
    default:
      return Bell;
  }
}

/** The record type each category stands for (`NotificationCategory::modelEnumKey()`); system notices belong to no family. */
const CATEGORY_TYPES: Record<string, ModelEnum> = {
  comment: ModelEnum.COMMENT,
  task: ModelEnum.TASK,
  reservation: ModelEnum.RESERVATION,
  meeting: ModelEnum.MEETING,
  registration: ModelEnum.FORM,
  user: ModelEnum.USER,
  duty: ModelEnum.DUTY,
};

/**
 * Record type a notification maps to, or null for system/untyped notices.
 */
export function getNotificationModelType(
  notification: Notification,
): ModelEnum | keyof typeof ModelEnum | null {
  const { data } = notification;
  const modelKey = getModelEnumKey(data);
  if (modelKey && getEntityTypeDefinition(modelKey)) {
    return modelKey;
  }

  const categoryType = data.category ? CATEGORY_TYPES[data.category] : undefined;
  if (categoryType) {
    return categoryType;
  }

  return getEntityTypeByType(getNotificationType(notification)) ?? null;
}

/**
 * Worked out from the category, never from the stored `data.color`: a row keeps the colour of the
 * day it was sent, so old and new notifications would disagree.
 */
export function getNotificationFamily(notification: Notification): EntityCategory | undefined {
  const { data } = notification;
  const type = data.category
    ? CATEGORY_TYPES[data.category]
    : (getModelEnumKey(data) ?? getEntityTypeByType(getNotificationType(notification)));

  return type ? getEntityTypeDefinition(type)?.category : undefined;
}

/**
 * Record type by notification class (legacy support)
 */
function getEntityTypeByType(type: string): ModelEnum | undefined {
  switch (type) {
    case 'ModelCommented':
    case 'CommentPostedNotification':
      return ModelEnum.COMMENT;
    case 'MemberRegistered':
    case 'MemberRegistrationNotification':
    case 'StudentRepRegistrationNotification':
      return ModelEnum.FORM;
    case 'UserAttachedToModel':
    case 'AssignedToResourceNotification':
    case 'ReservationStatusChangedNotification':
      return ModelEnum.RESERVATION;
    case 'TaskAssignedNotification':
    case 'TaskCompletedNotification':
    case 'TaskCreatedNotification':
    case 'TaskOverdueNotification':
      return ModelEnum.TASK;
    case 'MeetingReminderNotification':
      return ModelEnum.MEETING;
    case 'DutyExpiringNotification':
      return ModelEnum.DUTY;
    default:
      return undefined;
  }
}

/**
 * Get notification title
 */
export function getNotificationTitle(notification: Notification): string {
  const { data } = notification;

  // New standardized structure
  if (data.title) {
    return data.title;
  }

  // Legacy fallbacks based on type
  const type = getNotificationType(notification);
  switch (type) {
    case 'ModelCommented':
    case 'CommentPostedNotification':
      return entityText('new', 'comment');
    case 'MemberRegistered':
    case 'MemberRegistrationNotification':
      return $t('New Member Registration');
    case 'UserAttachedToModel':
    case 'AssignedToResourceNotification':
      return $t('Assignment Notification');
    case 'TaskAssignedNotification':
      return $t('Task Assigned');
    case 'TaskCompletedNotification':
      return $t('Task Completed');
    case 'TaskOverdueNotification':
      return $t('Overdue Tasks');
    case 'TaskCreatedNotification':
      return entityText('new', 'task');
    case 'TaskReminderNotification':
      return $t('Task Reminder');
    case 'ReservationStatusChangedNotification':
      return $t('Reservation Updated');
    case 'MeetingReminderNotification':
      return $t('Meeting Reminder');
    case 'DutyExpiringNotification':
      return $t('Duty Expiring');
    case 'WelcomeNotification':
      return $t('Welcome');
    default:
      return data.subject?.name || $t('Notification');
  }
}

/**
 * Get notification message/body
 */
export function getNotificationMessage(notification: Notification): string {
  const { data } = notification;

  // New standardized structure
  if (data.body) {
    return data.body;
  }

  // Legacy fallback
  if (data.text) {
    return data.text;
  }

  if (data.object?.name) {
    return `${data.subject?.name || ''} ${$t('on')} ${data.object.name}`;
  }

  return data.message || $t('You have a new notification');
}

/**
 * Get notification URL
 */
export function getNotificationUrl(notification: Notification): string | null {
  return notification.data.url || notification.data.object?.url || null;
}

/**
 * The action the notification asks for. Rows stored before PR 6.1 only carry `actions`, so fall
 * back to its first entry.
 */
export function getNotificationPrimaryAction(
  notification: Notification,
): NotificationAction | null {
  return notification.data.primaryAction ?? notification.data.actions?.[0] ?? null;
}

export function getNotificationPrimaryActionIcon(notification: Notification): LucideIcon {
  switch (getNotificationType(notification)) {
    case 'ApprovalRequestedNotification':
      return ShieldCheck;
    case 'MeetingAgendaCompletedNotification':
      return FileCheck;
    case 'InstitutionActivityNotification':
      return Megaphone;
    case 'AccessChangedNotification':
      return ShieldCheck;
    case 'TaskAssignedNotification':
    case 'TaskOverdueNotification':
    case 'TaskReminderNotification':
      return ListTodo;
  }

  switch (notification.data.category) {
    case 'task':
      return ListTodo;
    case 'comment':
      return MessageSquare;
    case 'meeting':
      return CalendarDays;
    case 'reservation':
      return CalendarCheck;
    case 'registration':
      return ClipboardList;
    case 'duty':
      return BriefcaseBusiness;
    default:
      return Eye;
  }
}

/** The second action, present only for binary answers (see getNotificationPrimaryAction for the fallback). */
export function getNotificationSecondaryAction(
  notification: Notification,
): NotificationAction | null {
  return notification.data.secondaryAction ?? notification.data.actions?.[1] ?? null;
}

/** Label/value rows saying what the notification is about; capped at four. */
export function getNotificationContext(notification: Notification): NotificationContextRow[] {
  return (notification.data.context ?? []).slice(0, 4);
}

/**
 * Localized tag representing the notification's domain/entity (e.g. "Posėdis", "Užduotis").
 */
export function getNotificationCategoryTag(notification: Notification): string {
  const { data } = notification;
  const category = data.category?.toLowerCase();

  switch (category) {
    case 'task':
      return $t('Užduotis');
    case 'meeting':
      return $t('Posėdis');
    case 'reservation':
      return $t('Rezervacija');
    case 'comment':
      return $t('Komentaras');
    case 'registration':
      return $t('Registracija');
    case 'duty':
      return $t('Pareigybė');
    case 'user':
      return $t('Narys');
    case 'system':
      return $t('Sistema');
  }

  const modelKey = getModelEnumKey(data);
  if (modelKey) {
    switch (modelKey) {
      case 'TASK':
        return $t('Užduotis');
      case 'MEETING':
        return $t('Posėdis');
      case 'RESERVATION':
      case 'RESERVATION_RESOURCE':
        return $t('Rezervacija');
      case 'COMMENT':
        return $t('Komentaras');
      case 'DUTY':
        return $t('Pareigybė');
      case 'USER':
        return $t('Narys');
      case 'FORM':
        return $t('Forma');
      case 'SURVEY':
        return $t('surveys.singular');
      case 'INSTITUTION':
        return $t('Institucija');
    }
  }

  const type = getNotificationType(notification);
  if (type.includes('Task')) return $t('Užduotis');
  if (type.includes('Meeting')) return $t('Posėdis');
  if (type.includes('Reservation')) return $t('Rezervacija');
  if (type.includes('Comment')) return $t('Komentaras');
  if (type.includes('Registration')) return $t('Registracija');
  if (type.includes('Duty')) return $t('Pareigybė');
  if (type.includes('Member') || type.includes('User')) return $t('Narys');

  return $t('Pranešimas');
}

/**
 * Format notification timestamp
 */
export function formatNotificationTime(notification: Notification): string {
  return formatNearDate(notification.created_at, { locale: getActiveLanguage() });
}
