<template>
  <OverviewPage :eyebrow="$t('shell.workspaces.sistema.title')" :title="$t('Sistemos būsena')">
    <template #actions>
      <Button
        variant="outline"
        class="u-touch"
        @click="
          router.reload({
            only: [
              'status',
              'externalSites',
              'deviceMetrics',
              'listMetrics',
              'lastUpdated',
              'maintenanceRuns',
            ],
          })
        "
      >
        <RefreshCw class="size-4" />
        {{ $t('Atnaujinti') }}
      </Button>
    </template>

    <template v-if="status">
      <RuledGrid :columns="{ base: 1, sm: 2, xl: 3 }" top-rule="cells">
        <article v-for="check in checks" :key="check.key" class="bg-card p-5">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h2 class="font-semibold text-foreground">
                {{ check.label }}
              </h2>
              <p class="mt-1 text-sm text-muted-foreground">
                {{ check.summary }}
              </p>
            </div>
            <StatusBadge :status="check.presentation" />
          </div>
          <dl
            v-if="check.details.length"
            class="mt-5 divide-y divide-border border-y border-border text-sm"
          >
            <div
              v-for="detail in check.details"
              :key="detail.key"
              class="flex justify-between gap-4 py-2"
            >
              <dt class="text-muted-foreground">
                {{ detail.key }}
              </dt>
              <dd class="max-w-48 truncate text-right font-medium text-foreground">
                {{ detail.value }}
              </dd>
            </div>
          </dl>
          <Link
            v-if="check.href"
            :href="check.href"
            class="mt-3 inline-flex items-center text-sm font-medium text-brand u-touch hover:underline"
          >
            {{ $t('sistema.key_expiry.manage') }}
          </Link>
        </article>
      </RuledGrid>
      <p class="text-xs text-muted-foreground">
        {{ $t('Paskutinis atnaujinimas') }}: {{ formattedUpdatedAt }}
      </p>
    </template>

    <Deferred data="externalSites">
      <template #fallback>
        <Skeleton class="h-40 w-full" />
      </template>
      <ExternalSites v-if="externalSites" :sites="externalSites" />
    </Deferred>

    <section v-if="workProblems.length" data-testid="background-problems" class="space-y-4">
      <h2 class="text-lg font-semibold text-foreground">
        {{ $t('sistema.background.title') }}
      </h2>
      <ul class="divide-y divide-border border-y border-border">
        <li v-for="problem in workProblems" :key="problem.name" class="py-4">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="font-medium break-words text-foreground">
                {{ problem.name }}
              </p>
              <p class="mt-1 text-sm text-muted-foreground">
                {{ $t('sistema.background.last_success') }}:
                <span class="tabular-nums">{{
                  problem.last_success
                    ? formatNearDate(problem.last_success)
                    : $t('sistema.background.never')
                }}</span>
              </p>
            </div>
            <StatusBadge :status="problemStates[problem.state]" class="shrink-0" />
          </div>
          <details v-if="problem.error" class="mt-1">
            <summary
              class="inline-flex cursor-pointer items-center text-sm font-medium text-brand u-touch hover:underline"
            >
              {{ $t('sistema.background.show_error') }}
            </summary>
            <pre
              class="mt-2 max-h-64 overflow-auto border border-border bg-card p-3 text-xs break-words whitespace-pre-wrap text-foreground"
              >{{ problem.error }}</pre>
          </details>
        </li>
      </ul>
    </section>

    <section v-if="maintenanceRuns?.length" class="space-y-4">
      <h2 class="text-lg font-semibold text-foreground">
        {{ $t('sistema.maintenance.runs.title') }}
      </h2>
      <ul class="divide-y divide-border border-y border-border" aria-live="polite">
        <li v-for="run in maintenanceRuns" :key="run.id" class="py-3">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="font-medium">{{ maintenanceLabel(run.action) }}</p>
              <p class="text-sm text-muted-foreground">
                {{ formatNearDate(run.finished_at ?? run.queued_at) }}
              </p>
            </div>
            <StatusBadge :status="runStatuses[run.state]" />
          </div>
          <div v-if="run.stage" class="mt-1 flex flex-wrap gap-x-3 text-sm text-muted-foreground">
            <span>{{ runStages[run.stage] }}</span>
            <span v-if="run.completed !== null && run.total !== null" class="tabular-nums">
              {{
                $t('sistema.maintenance.runs.count', {
                  completed: String(run.completed),
                  total: String(run.total),
                })
              }}
            </span>
            <span v-if="run.failed" class="text-status-danger">
              {{ $t('sistema.maintenance.runs.failed_count', { count: String(run.failed) }) }}
            </span>
          </div>
        </li>
      </ul>
    </section>

    <section v-if="maintenanceActions?.length" data-testid="maintenance-actions" class="space-y-4">
      <div>
        <h2 class="text-lg font-semibold text-foreground">
          {{ $t('sistema.maintenance.title') }}
        </h2>
        <p class="mt-1 text-sm text-muted-foreground">
          {{ $t('sistema.maintenance.lead') }}
        </p>
      </div>
      <ul class="divide-y divide-border border-y border-border">
        <li
          v-for="item in maintenanceActions"
          :key="item.action"
          :data-action="item.action"
          class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <div class="min-w-0">
            <p class="font-medium text-foreground">
              {{ maintenanceLabel(item.action) }}
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
              {{ $t(`sistema.maintenance.actions.${item.action}.description`) }}
            </p>
            <p
              v-if="item.queued || item.disruptive"
              class="mt-1 flex flex-wrap gap-x-3 text-xs text-muted-foreground"
            >
              <span v-if="item.queued" class="inline-flex items-center gap-1">
                <Clock class="size-3.5" />
                {{ $t('sistema.maintenance.queued_hint') }}
              </span>
              <span
                v-if="item.disruptive"
                class="inline-flex items-center gap-1 text-status-attention"
              >
                <TriangleAlert class="size-3.5" />
                {{ $t('sistema.maintenance.disruptive_hint') }}
              </span>
            </p>
          </div>
          <Button
            variant="outline"
            voice="sentence"
            class="shrink-0 self-start u-touch sm:self-center"
            :disabled="runningAction !== null"
            @click="pendingAction = item"
          >
            <LoaderCircle v-if="runningAction === item.action" class="size-4 animate-spin" />
            <Play v-else class="size-4" />
            {{ $t('sistema.maintenance.run') }}
          </Button>
        </li>
      </ul>
      <ConfirmDialog
        :open="pendingAction !== null"
        :title="
          pendingAction
            ? $t('sistema.maintenance.confirm_title', {
                action: maintenanceLabel(pendingAction.action),
              })
            : ''
        "
        :description="
          pendingAction
            ? $t(`sistema.maintenance.actions.${pendingAction.action}.description`)
            : undefined
        "
        :confirm-label="$t('sistema.maintenance.run')"
        :destructive="pendingAction?.disruptive ?? false"
        @update:open="
          (open) => {
            if (!open) pendingAction = null;
          }
        "
        @confirm="runMaintenance"
      />
    </section>

    <section v-if="deviceMetrics" data-testid="device-metrics" class="space-y-4">
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-lg font-semibold text-foreground">
          {{ $t('Prisijungimai pagal įrenginį (30 d.)') }}
        </h2>
        <p class="text-sm text-muted-foreground">
          {{ $t('common.total') }}:
          <span class="tabular-nums">{{ deviceMetrics.summary.total_logins }}</span>
        </p>
      </div>
      <dl class="grid grid-cols-2 gap-px border border-border bg-border lg:grid-cols-4">
        <div v-for="stat in deviceStats" :key="stat.label" class="bg-card p-4">
          <dt class="text-sm text-muted-foreground">
            {{ stat.label }}
          </dt>
          <dd class="mt-1 text-2xl font-semibold text-foreground tabular-nums">
            {{ stat.value }}
            <span
              v-if="stat.percentage !== undefined"
              class="text-sm font-normal text-muted-foreground"
              >{{ stat.percentage }}%</span
            >
          </dd>
        </div>
      </dl>
      <Table v-if="deviceMetrics.records.length">
        <TableHeader>
          <TableRow>
            <TableHead>{{ $t('Data') }}</TableHead>
            <TableHead class="text-right">
              {{ $t('Kompiuteriai') }}
            </TableHead>
            <TableHead class="text-right">
              {{ $t('Telefonai') }}
            </TableHead>
            <TableHead class="text-right">
              {{ $t('Planšetės') }}
            </TableHead>
            <TableHead class="text-right">
              {{ $t('PWA') }}
            </TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <TableRow v-for="row in deviceMetrics.records" :key="row.date">
            <TableCell class="tabular-nums">
              {{ row.date }}
            </TableCell>
            <TableCell class="text-right tabular-nums">
              {{ row.desktop_logins }}
            </TableCell>
            <TableCell class="text-right tabular-nums">
              {{ row.phone_logins }}
            </TableCell>
            <TableCell class="text-right tabular-nums">
              {{ row.tablet_logins }}
            </TableCell>
            <TableCell class="text-right tabular-nums">
              {{ row.pwa_launches }}
            </TableCell>
          </TableRow>
        </TableBody>
      </Table>
    </section>

    <section v-if="listMetrics" data-testid="list-metrics" class="space-y-4">
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-lg font-semibold text-foreground">
          {{ $t('Sąrašų naudojimas (30 d.)') }}
        </h2>
        <p class="text-sm text-muted-foreground">
          {{ $t('common.total') }}: <span class="tabular-nums">{{ listMetrics.total }}</span>
        </p>
      </div>
      <Table v-if="listMetrics.records.length">
        <TableHeader>
          <TableRow>
            <TableHead>{{ $t('Sąrašas') }}</TableHead>
            <TableHead class="text-right">
              {{ $t('Eilutės') }}
            </TableHead>
            <TableHead class="text-right">
              {{ $t('Lentelė') }}
            </TableHead>
            <TableHead class="text-right">
              {{ $t('Peržiūra') }}
            </TableHead>
            <TableHead class="text-right">
              {{ $t('Kortelės') }}
            </TableHead>
            <TableHead class="text-right">
              {{ $t('common.total') }}
            </TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <TableRow v-for="row in listMetrics.records" :key="row.list">
            <TableCell>{{ listLabel(row.list) }}</TableCell>
            <TableCell class="text-right tabular-nums">
              {{ formatCount(row.rows) }}
            </TableCell>
            <TableCell class="text-right tabular-nums">
              {{ formatCount(row.table) }}
            </TableCell>
            <TableCell class="text-right tabular-nums">
              {{ formatCount(row.preview) }}
            </TableCell>
            <TableCell class="text-right tabular-nums">
              {{ formatCount(row.cards) }}
            </TableCell>
            <TableCell class="text-right font-medium tabular-nums">
              {{ formatCount(row.total) }}
            </TableCell>
          </TableRow>
        </TableBody>
      </Table>
    </section>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Deferred, Link, router, usePoll } from '@inertiajs/vue3';
import {
  CircleCheck,
  CircleDashed,
  CircleX,
  Clock,
  LoaderCircle,
  Play,
  RefreshCw,
  TriangleAlert,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { RuledGrid } from '@/Components/Brand';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { ConfirmDialog, StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/Components/ui/table';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import type { StatusPresentation } from '@/Constants/statusIcons';
import ExternalSites, {
  type ExternalSitesOverview,
} from '@/Features/Admin/SystemStatus/ExternalSites.vue';

const { formatNearDate } = useDateFormatter();

type ServiceStatus = Record<string, unknown> & {
  status?: string;
  error?: string;
  message?: string | null;
  details?: { key: string; value: string }[];
};
interface WorkProblem {
  name: string;
  state: 'failing' | 'skipped' | 'late';
  last_success: string | null;
  last_failure: string | null;
  error: string | null;
}
interface DeviceMetricRow {
  date: string;
  phone_logins: number;
  tablet_logins: number;
  desktop_logins: number;
  pwa_launches: number;
}
interface DeviceMetrics {
  records: DeviceMetricRow[];
  summary: {
    total_logins: number;
    total_phone: number;
    total_tablet: number;
    total_desktop: number;
    total_pwa_launches: number;
    phone_percentage: number;
    tablet_percentage: number;
    desktop_percentage: number;
  };
}
interface ListMetricRow {
  list: string;
  rows: number;
  table: number;
  preview: number;
  cards: number;
  total: number;
}
interface ListMetrics {
  days: number;
  total: number;
  records: ListMetricRow[];
}
interface MaintenanceAction {
  action: string;
  queued: boolean;
  disruptive: boolean;
}
type MaintenanceRunState = 'queued' | 'running' | 'completed' | 'failed' | 'interrupted';
interface MaintenanceRun {
  id: string;
  action: string;
  state: MaintenanceRunState;
  stage: keyof typeof runStages | null;
  completed: number | null;
  total: number | null;
  failed: number | null;
  queued_at: string;
  finished_at: string | null;
}
const props = defineProps<{
  status?: Record<string, ServiceStatus>;
  lastUpdated: string;
  externalSites?: ExternalSitesOverview | null;
  deviceMetrics?: DeviceMetrics;
  listMetrics?: ListMetrics;
  maintenanceActions?: MaintenanceAction[];
  maintenanceRuns?: MaintenanceRun[];
}>();
const runStages = {
  news: $t('shell.sections.naujienos'),
  pages: $t('shell.sections.puslapiai'),
  institutions: $t('shell.sections.institucijos'),
  calendar: $t('shell.sections.kalendorius'),
  meetings: $t('shell.sections.posedziai'),
  collections: $t('sistema.maintenance.runs.stages.collections'),
  search_settings: $t('sistema.maintenance.runs.stages.search_settings'),
  public_search: $t('sistema.maintenance.runs.stages.public_search'),
  documents: $t('sistema.maintenance.runs.stages.documents'),
};
const runStatuses: Record<MaintenanceRunState, StatusPresentation> = {
  queued: { label: $t('sistema.maintenance.runs.states.queued'), role: 'neutral', icon: Clock },
  running: {
    label: $t('sistema.maintenance.runs.states.running'),
    role: 'progress',
    icon: LoaderCircle,
  },
  completed: {
    label: $t('sistema.maintenance.runs.states.completed'),
    role: 'success',
    icon: CircleCheck,
  },
  failed: { label: $t('sistema.background.states.failing'), role: 'danger', icon: CircleX },
  interrupted: {
    label: $t('sistema.maintenance.runs.states.interrupted'),
    role: 'attention',
    icon: TriangleAlert,
  },
};

const { start, stop } = usePoll(5000, { only: ['maintenanceRuns'] }, { autoStart: false });
watch(
  () => props.maintenanceRuns?.some((run) => run.state === 'queued' || run.state === 'running'),
  (active) => (active ? start() : stop()),
  { immediate: true },
);

const labels: Record<string, string> = {
  ex_officio: 'Ex officio',
  redis: 'Redis',
  database: 'Duomenų bazė',
  cache: 'Talpykla',
  typesense: 'Typesense',
  scheduler: 'Planuoklė',
  queue: 'Užduočių eilė',
  long_running_queue: $t('sistema.background.long_running_queue'),
  background_work: $t('sistema.background.title'),
  reverb: 'Reverb',
  digest: 'Laiškų eilė',
  mail: 'El. paštas',
  sharepoint_documents: 'SharePoint dokumentai',
  mailman: 'Konferencijos (Mailman)',
  key_expiry: $t('sistema.overview.checks.key_expiry'),
  system: 'Sistema',
  integrations: 'Integracijos',
};
const present = (status?: string): StatusPresentation => {
  if (['healthy', 'connected', 'working', 'configured'].includes(status ?? ''))
    return { label: $t('Veikia'), role: 'success', icon: CircleCheck };
  if (['warning', 'degraded'].includes(status ?? ''))
    return { label: $t('Reikia dėmesio'), role: 'attention', icon: TriangleAlert };
  if (['error', 'failed', 'disconnected'].includes(status ?? ''))
    return { label: $t('Neveikia'), role: 'danger', icon: CircleX };
  if (status === 'disabled') return { label: $t('Išjungta'), role: 'neutral', icon: CircleDashed };
  return { label: $t('Nežinoma'), role: 'neutral', icon: CircleDashed };
};
const problemStates: Record<WorkProblem['state'], StatusPresentation> = {
  failing: { label: $t('sistema.background.states.failing'), role: 'danger', icon: CircleX },
  skipped: {
    label: $t('sistema.background.states.skipped'),
    role: 'attention',
    icon: TriangleAlert,
  },
  late: { label: $t('sistema.background.states.late'), role: 'attention', icon: Clock },
};
const workProblems = computed(
  () => (props.status?.background_work?.problems ?? []) as WorkProblem[],
);
const scalarDetails = (check: ServiceStatus) =>
  Object.entries(check)
    .filter(
      ([key, value]) =>
        !['status', 'error', 'message'].includes(key) &&
        ['string', 'number', 'boolean'].includes(typeof value),
    )
    .slice(0, 4)
    .map(([key, value]) => ({ key: key.replaceAll('_', ' '), value: String(value) }));
const settingsLinks: Record<string, string> = { key_expiry: 'settings.keys.edit' };
const checks = computed(() =>
  Object.entries(props.status ?? {}).map(([key, value]) => ({
    key,
    label: labels[key] ?? key.replaceAll('_', ' '),
    summary: value.error ?? value.message ?? value.status ?? $t('Duomenų nėra'),
    presentation: present(value.status),
    details: value.details ?? scalarDetails(value),
    href: settingsLinks[key] ? route(settingsLinks[key]) : undefined,
  })),
);
const formattedUpdatedAt = computed(() => formatNearDate(props.lastUpdated));
const deviceStats = computed(() => {
  const summary = props.deviceMetrics?.summary;
  if (!summary) return [];
  return [
    {
      label: $t('Kompiuteriai'),
      value: summary.total_desktop,
      percentage: summary.desktop_percentage,
    },
    { label: $t('Telefonai'), value: summary.total_phone, percentage: summary.phone_percentage },
    { label: $t('Planšetės'), value: summary.total_tablet, percentage: summary.tablet_percentage },
    { label: $t('PWA paleidimai'), value: summary.total_pwa_launches },
  ];
});

const listLabels: Record<string, string> = {
  agenda_items: 'shell.sections.darbotvarkes_klausimai',
  banners: 'shell.sections.baneriai',
  calendar: 'shell.sections.kalendorius',
  documents: 'shell.sections.dokumentai',
  duties: 'shell.sections.pareigybes',
  dutyTypes: 'shell.sections.pareigybiu_tipai',
  eventTypes: 'shell.sections.renginiu_tipai',
  forms: 'shell.sections.formos',
  goals: 'shell.sections.tikslai',
  institutions: 'shell.sections.institucijos',
  institutionTypes: 'shell.sections.instituciju_tipai',
  knowledgeItems: 'shell.sections.wiki_biblioteka',
  learningSteps: 'shell.sections.kelio_zingsniai',
  mailingLists: 'shell.sections.konferencijos',
  mailQueue: 'shell.sections.laisku_eile',
  meetings: 'shell.sections.posedziai',
  news: 'shell.sections.naujienos',
  notifications: 'shell.sections.pranesimai',
  pages: 'shell.sections.puslapiai',
  permissions: 'shell.sections.leidimai',
  problemCategories: 'shell.sections.problemu_kategorijos',
  problems: 'shell.sections.problemos',
  quickLinks: 'shell.sections.greitosios_nuorodos',
  reservations: 'shell.sections.rezervacijos',
  resourceCategories: 'shell.sections.kategorijos',
  resources: 'shell.sections.istekliai',
  roles: 'shell.sections.roles',
  'study-programs': 'shell.sections.studiju_programos',
  'study-sets': 'shell.sections.studiju_rinkiniai',
  supportRequests: 'shell.sections.mano_uzklausos',
  tags: 'shell.sections.zymos',
  'tasks-mine': 'shell.sections.uzduotys',
  'tasks-tenant': 'shell.sections.uzduociu_suvestine',
  tenants: 'shell.sections.padaliniai',
  users: 'shell.sections.nariai',
};
const listLabel = (list: string): string => {
  const key = listLabels[list];

  return key ? $t(key) : list;
};
const formatCount = (count: number): string => (count > 0 ? String(count) : '—');

const pendingAction = ref<MaintenanceAction | null>(null);
const runningAction = ref<string | null>(null);
const maintenanceLabel = (action: string) => $t(`sistema.maintenance.actions.${action}.label`);
const runMaintenance = () => {
  const action = pendingAction.value?.action;
  if (!action) return;
  runningAction.value = action;
  router.post(
    route('systemStatus.maintenance'),
    { action },
    {
      preserveScroll: true,
      except: ['externalSites'],
      onFinish: () => {
        runningAction.value = null;
      },
    },
  );
};
</script>
