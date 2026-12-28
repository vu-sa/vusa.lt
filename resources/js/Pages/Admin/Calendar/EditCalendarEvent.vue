<template>
  <CalendarForm
    :enable-delete="canUpdate"
    :read-only="!canUpdate"
    :calendar
    :event-types
    :available-tags
    :assignable-tenants
    :meeting
    :submit-url="route('calendar.update', calendar.id)"
    submit-method="patch"
    @submit:form="canUpdate && handleUpdateCalendar($event)"
    @delete="canUpdate && router.delete(route('calendar.destroy', calendar.id))"
  />
</template>

<script setup lang="ts">
import { router, usePage, type InertiaForm } from '@inertiajs/vue3';

import type { CalendarRelatedMeeting } from '@/Components/AdminForms/Calendar/CalendarRelatedMeetingPanel.vue';
import CalendarForm from '@/Components/AdminForms/CalendarForm.vue';

const {
  calendar,
  canUpdate,
  availableTags = [],
  meeting = null,
} = defineProps<{
  calendar: App.Entities.Calendar;
  canUpdate: boolean;
  eventTypes: App.Entities.EventType[];
  availableTags?: App.Entities.Tag[];
  assignableTenants: App.Entities.Tenant[];
  /** Set when this event announces a meeting. */
  meeting?: CalendarRelatedMeeting | null;
}>();

function handleUpdateCalendar(form: unknown) {
  const inertiaForm = form as InertiaForm<CalendarEventForm>;
  inertiaForm
    .transform((data) => ({
      ...data,
      _method: 'patch',
    }))
    .post(route('calendar.update', calendar.id), {
      preserveScroll: true,
      forceFormData: true,
    });
}
</script>
