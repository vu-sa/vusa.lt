<template>
  <CollectionRowList
    :items="institutions"
    frame="panel"
    :row-hover="() => false"
    :item-key="(institution: InstitutionActivityInsight) => String(institution.id)"
    :row-muted="(institution: InstitutionActivityInsight) => institution.is_active === false"
    data-slot="institutions-needing-attention"
  >
    <template #default="{ item: institution }">
      <!-- Not CollectionRow: it folds a narrow row's action into ⋯, and this row's one job is that action. -->
      <div
        :class="['flex items-center gap-3', ROW_PADDING_CLASS]"
        data-slot="institution-attention-row"
      >
        <InstitutionIcon :scope="institution.governance_scope" />
        <CollectionPrimaryCell
          :title="institution.name"
          :href="route('institutions.show', institution.id)"
          :title-lines="2"
          class="flex-1 [&>a]:text-[0.9375rem] [&>a]:font-medium!"
        >
          <template v-if="institution.is_active === false" #default>
            <InstitutionName :name="institution.name" archived />
          </template>
          <template v-if="institution.activity_request" #sub>
            <span
              class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5"
              data-slot="institution-request-sub"
            >
              <template v-if="institution.is_followed">
                <span
                  class="inline-flex items-center gap-1 text-foreground"
                  data-slot="institution-followed-mark"
                >
                  <Eye class="size-3.5" aria-hidden="true" />
                  {{ $t('Seki') }}
                </span>
                <span aria-hidden="true">·</span>
              </template>
              <span>{{
                $t(`activity_requests.campaigns.${institution.activity_request.campaign_type}`)
              }}</span>
              <span aria-hidden="true">·</span>
              <span>
                {{ formatDate(institution.activity_request.period_start) }} –
                {{
                  institution.activity_request.period_end
                    ? formatDate(institution.activity_request.period_end)
                    : $t('activity_requests.legacy_period')
                }}
              </span>
              <span aria-hidden="true">·</span>
              <span
                >{{ $t('activity_requests.valid_until') }}
                {{ formatDate(institution.activity_request.expires_at) }}</span
              >
              <template
                v-if="
                  institution.activity_request.incomplete_meetings_count !== null &&
                  institution.activity_request.incomplete_meetings_count !== undefined
                "
              >
                <span aria-hidden="true">·</span>
                <span
                  :class="
                    institution.activity_request.incomplete_meetings_count > 0
                      ? 'text-status-attention'
                      : 'text-status-success'
                  "
                  data-slot="home-activity-request-progress"
                >
                  {{
                    institution.activity_request.incomplete_meetings_count > 0
                      ? $t('activity_requests.complete_locked_badge', {
                          count: String(institution.activity_request.incomplete_meetings_count),
                        })
                      : $t('activity_requests.ready_to_confirm')
                  }}
                </span>
              </template>
              <template v-if="(institution.activity_request.pending_count ?? 1) > 1">
                <span aria-hidden="true">·</span>
                <span
                  class="font-medium text-foreground"
                  data-slot="institution-pending-requests-count"
                >
                  {{
                    $tChoice(
                      'home.pending_requests_waiting',
                      institution.activity_request.pending_count!,
                      { count: String(institution.activity_request.pending_count) },
                    )
                  }}
                </span>
              </template>
            </span>
          </template>
          <template v-else-if="subParts(institution).length > 0" #sub>
            <span class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
              <template v-for="(part, index) in subParts(institution)" :key="part">
                <span v-if="index > 0" aria-hidden="true">·</span>
                <span
                  v-if="part === 'secretary'"
                  class="inline-flex items-center gap-1 text-foreground"
                  :title="$t('secretaries.dashboard.secretary_hint')"
                  data-slot="institution-secretary-badge"
                >
                  <NotebookPen class="size-3.5" aria-hidden="true" />
                  {{ $t('secretaries.dashboard.badge') }}
                </span>
                <span
                  v-else-if="part === 'followed'"
                  class="inline-flex items-center gap-1 text-foreground"
                  data-slot="institution-followed-mark"
                >
                  <Eye class="size-3.5" aria-hidden="true" />
                  {{ $t('Seki') }}
                </span>
                <span v-else-if="part === 'tenant'">{{ institution.tenant_name }}</span>
                <StatusText v-else-if="part === 'status'" :status="statusOf(institution)!" />
                <span v-else-if="part === 'detail'">{{ activityDetail(institution) }}</span>
                <span v-else>{{
                  $t('Paskutinė veikla prieš :days d.', {
                    days: String(institution.effective_days_since_activity),
                  })
                }}</span>
              </template>
            </span>
          </template>
        </CollectionPrimaryCell>
        <CollectionRowActions
          v-if="institution.activity_request"
          :actions="[answerAction(institution.activity_request)]"
          stacked
        />
        <CollectionRowActions
          v-else-if="institution.can_record !== false"
          :actions="[recordAction]"
          stacked
          @select="emit('record', institution)"
        />
      </div>
    </template>
  </CollectionRowList>
</template>

<script setup lang="ts">
import { Eye, MessageSquareReply, NotebookPen, NotebookText } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { describeInstitutionActivity } from '@/Components/Institutions/institutionActivity';
import InstitutionIcon from '@/Components/Institutions/InstitutionIcon.vue';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import { StatusText } from '@/Components/Patterns';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { institutionActivityStatuses } from '@/Constants/statusIcons';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import type { InstitutionActivityStatus } from '@/Types/enums';
import type { InstitutionPendingRequest } from '@/Types/InstitutionActivity';

import type { InstitutionActivityInsight } from './types';

const { formatDate } = useDateFormatter();

defineProps<{
  institutions: InstitutionActivityInsight[];
}>();

const emit = defineEmits<{
  record: [institution: InstitutionActivityInsight];
}>();

const recordAction = computed<AdminRecordAction>(() => ({
  key: 'record',
  label: $t('action_window.report.title'),
  icon: NotebookText,
  primary: true,
}));

// The answer page lives outside the Inertia app, so the action is a plain same-tab link.
const answerAction = (request: InstitutionPendingRequest): AdminRecordAction => ({
  key: 'answer',
  label: $t('activity_requests.personal.answer'),
  icon: MessageSquareReply,
  href: request.answer_url,
  plain: true,
  primary: true,
});

type SubPart = 'secretary' | 'followed' | 'tenant' | 'status' | 'detail' | 'days';

const dateFormatters = {
  day: (value: string) => formatDate(value, { format: 'short' }),
  fullDay: (value: string) => formatDate(value, { format: 'full' }),
};

function statusOf(institution: InstitutionActivityInsight) {
  if (institution.is_active === false) {
    return null;
  }

  if (institution.tracks_periodicity === false || !institution.status) {
    return null;
  }

  return institutionActivityStatuses[institution.status as InstitutionActivityStatus] ?? null;
}

function activityDetail(institution: InstitutionActivityInsight): string | null {
  if (
    institution.is_active === false ||
    institution.tracks_periodicity === false ||
    !institution.status
  ) {
    return null;
  }

  if (institution.next_meeting_at || institution.active_check_in_until) {
    return describeInstitutionActivity(
      institution as Parameters<typeof describeInstitutionActivity>[0],
      dateFormatters,
    );
  }

  return null;
}

// Status sits in the sub-line, so the row's right side holds only its one action.
function subParts(institution: InstitutionActivityInsight): SubPart[] {
  const status = statusOf(institution);
  const detail = activityDetail(institution);

  return [
    (institution.is_secretary ?? institution.is_administered) ? 'secretary' : null,
    institution.is_followed ? 'followed' : null,
    institution.tenant_name ? 'tenant' : null,
    status ? 'status' : null,
    detail
      ? 'detail'
      : status &&
          institution.is_active !== false &&
          institution.effective_days_since_activity != null
        ? 'days'
        : null,
  ].filter((part): part is SubPart => part !== null);
}
</script>
