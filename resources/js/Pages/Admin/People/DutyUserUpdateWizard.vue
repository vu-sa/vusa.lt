<template>
  <Head>
    <title>{{ pageTitle }}</title>
  </Head>

  <!-- In the admin shell this replaces the navigation chrome (useShellFocus); elsewhere it renders inline. -->
  <Teleport defer :to="`#${SHELL_FORM_BAR_ID}`" :disabled="!shellFocus">
    <div class="flex min-w-0 flex-1 items-center gap-2 md:gap-3" data-testid="duty-wizard-bar">
      <button
        type="button"
        class="group inline-flex shrink-0 items-center gap-2 text-sm font-semibold text-foreground transition-colors hover:text-brand"
        @click="goBack"
      >
        <span
          class="flex size-9 items-center justify-center rounded-md border border-border transition-colors group-hover:border-brand pointer-coarse:size-11"
        >
          <ArrowLeft class="size-4" />
        </span>
        <span :class="shellFocus ? 'sr-only lg:not-sr-only' : ''">{{
          !hasPrevious ? $t('common.go_back') : $t('common.back')
        }}</span>
      </button>

      <div class="min-w-0 flex-1 border-l border-border pl-3">
        <div class="flex min-w-0 items-center gap-2">
          <p class="truncate text-sm font-semibold text-foreground">
            {{ pageTitle }}
          </p>
          <span class="hidden text-xs text-muted-foreground tabular-nums sm:inline-block">
            {{ stepNumber }} / {{ steps.length }}
          </span>
        </div>
        <p class="hidden truncate text-xs text-muted-foreground md:block">
          {{ currentStep?.title }}
        </p>
      </div>

      <div class="flex shrink-0 items-center gap-2">
        <Button
          v-if="wizard.state.currentStep === wizard.totalSteps.value"
          variant="brand"
          size="sm"
          class="hidden sm:inline-flex"
          :disabled="!wizard.canProceedToNext.value || wizard.state.loading.submission"
          @click="wizard.nextStep"
        >
          <Loader2 v-if="wizard.state.loading.submission" class="size-4 animate-spin" />
          <UserCheck v-else class="size-4" />
          {{ $t('common.confirm') }}
        </Button>
        <Button
          v-else
          variant="brand"
          size="sm"
          class="hidden sm:inline-flex"
          :disabled="!wizard.canProceedToNext.value"
          @click="wizard.nextStep"
        >
          <span>{{ $t('common.next') }}</span>
          <ArrowRight class="ml-1 size-4" />
        </Button>
      </div>
    </div>
  </Teleport>

  <div class="w-full pb-20 sm:pb-0" data-slot="duty-wizard-page">
    <!-- Header band: title + entity mark -->
    <header class="space-y-1.5 border-b border-border pt-2 pb-3 sm:pt-3 sm:pb-4">
      <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
        <EntityTypeMark type="duty" size="sm" class="text-xs u-caps font-semibold" />
        <span class="h-3 border-l border-border" aria-hidden="true" />
        <p class="text-xs u-caps text-brand">
          {{ $t('shell.workspaces.organizacija.title') }}
        </p>
      </div>

      <h1
        class="u-display text-2xl font-semibold tracking-tight text-balance text-foreground sm:text-3xl"
      >
        {{ pageTitle }}
      </h1>
      <DocsLink :href="docsHref" />
    </header>

    <!-- Mobile Stepper Strip (< lg) -->
    <nav :aria-label="$t('Žingsniai')" class="my-3 u-panel p-2.5 lg:hidden">
      <div class="mb-2 flex items-center justify-between text-xs font-medium text-foreground">
        <div class="flex items-center gap-2">
          <span class="text-muted-foreground tabular-nums"
            >{{ $t('Žingsnis') }} {{ stepNumber }} / {{ steps.length }}</span
          >
          <span class="text-border">·</span>
          <span class="font-semibold text-foreground">{{ currentStep?.title }}</span>
        </div>
        <span v-if="currentStep?.hint" class="max-w-[140px] truncate text-2xs text-brand">
          {{ currentStep.hint }}
        </span>
      </div>
      <div class="h-1.5 w-full overflow-hidden bg-muted">
        <div
          class="h-full bg-brand-fill transition-all duration-300"
          :style="{ width: `${(stepNumber / steps.length) * 100}%` }"
        />
      </div>
      <div class="mt-2.5 flex items-center justify-between gap-1">
        <button
          v-for="step in steps"
          :key="step.id"
          type="button"
          :disabled="!isStepReachable(step.id)"
          class="flex-1 border-b-2 py-1 text-center text-2xs font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-40"
          :class="[
            step.active
              ? 'border-brand-fill font-semibold text-foreground'
              : step.completed
                ? 'border-status-success text-status-success'
                : 'border-transparent text-muted-foreground',
          ]"
          @click="handleStepClick(step.id)"
        >
          {{ step.number }}. {{ step.title }}
        </button>
      </div>
    </nav>

    <!-- Main grid layout -->
    <div class="my-3 lg:my-5 lg:grid lg:grid-cols-12 lg:gap-6">
      <!-- Desktop Sidebar (lg+) -->
      <aside class="hidden lg:col-span-4 lg:block xl:col-span-3">
        <div class="space-y-4 lg:sticky lg:top-24">
          <section class="overflow-hidden u-panel">
            <h2
              class="border-b border-border px-4 py-3 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
            >
              {{ $t('Žingsniai') }}
            </h2>
            <nav class="flex flex-col divide-y divide-border">
              <button
                v-for="step in steps"
                :key="step.id"
                type="button"
                :disabled="!isStepReachable(step.id)"
                class="group relative flex items-start gap-3.5 px-4 py-3.5 text-left transition-colors hover:bg-foreground/[0.05] disabled:cursor-not-allowed disabled:opacity-40"
                :class="{
                  'border-l-2 border-l-brand bg-(--inset)': step.active,
                  'border-l-2 border-l-transparent': !step.active,
                }"
                @click="handleStepClick(step.id)"
              >
                <div
                  class="flex size-7 shrink-0 items-center justify-center rounded-md border text-xs font-semibold transition-colors"
                  :class="{
                    'border-brand-fill bg-brand-fill text-brand-foreground': step.active,
                    'border-status-success bg-status-success-surface text-status-success':
                      step.completed && !step.active,
                    'border-border bg-background text-muted-foreground group-hover:border-foreground/40':
                      !step.active && !step.completed,
                  }"
                >
                  <CheckCircle2 v-if="step.completed && !step.active" class="size-4" />
                  <span v-else>{{ step.number }}</span>
                </div>

                <div class="min-w-0 flex-1">
                  <p
                    class="text-sm leading-none font-semibold transition-colors"
                    :class="step.active ? 'text-foreground' : 'text-foreground/90'"
                  >
                    {{ step.title }}
                  </p>
                  <p class="mt-1 line-clamp-2 text-xs text-muted-foreground">
                    {{ step.description }}
                  </p>
                  <p
                    v-if="step.hint && step.completed"
                    class="mt-1 truncate text-xs font-medium text-brand"
                  >
                    {{ step.hint }}
                  </p>
                </div>
              </button>
            </nav>
          </section>
        </div>
      </aside>

      <!-- Main Step Content -->
      <main class="space-y-4 lg:col-span-8 xl:col-span-9">
        <section class="overflow-hidden u-panel">
          <div
            class="flex items-center justify-between gap-3 border-b border-border px-4 py-2.5 sm:px-6"
          >
            <div class="flex min-w-0 items-center gap-3">
              <div
                class="flex size-7 shrink-0 items-center justify-center rounded-md border border-brand-fill bg-brand-fill text-brand-foreground"
              >
                <component :is="currentStep?.icon" class="size-3.5" />
              </div>
              <div class="min-w-0">
                <h2 class="truncate text-sm font-semibold text-foreground">
                  {{ currentStep?.title }}
                </h2>
                <p class="truncate text-2xs text-muted-foreground">
                  {{ currentStep?.description }}
                </p>
              </div>
            </div>
          </div>

          <div class="p-3.5 sm:p-5">
            <Transition name="fade" mode="out-in">
              <CuratorTenantSelect
                v-if="wizard.state.currentStep === 1 && isCuratorMode"
                :groups="curatorGroups"
                @choose="
                  (group) =>
                    group === curatorGroup
                      ? chooseTenant(group)
                      : confirmDiscard(() => chooseTenant(group))
                "
              />
              <div v-else-if="wizard.state.currentStep === 1" class="space-y-6">
                <button
                  v-if="curatorGroups.length"
                  type="button"
                  class="group flex w-full items-center gap-3 u-inset border border-border p-4 text-left transition-colors hover:border-foreground/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                  data-testid="wizard-start-curators"
                  @click="confirmDiscard(startCurators)"
                >
                  <GraduationCap class="size-5 shrink-0 text-muted-foreground" aria-hidden="true" />
                  <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold text-foreground">{{
                      $t('Atnaujinti kuratorius')
                    }}</span>
                    <span class="block text-xs text-muted-foreground">{{
                      $t(
                        'Iš karto prie kuratorių: perduok pareigas su studijų programomis, kalba ir pastaba.',
                      )
                    }}</span>
                  </span>
                  <ChevronRight
                    class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5"
                    aria-hidden="true"
                  />
                </button>
                <Step1InstitutionSelect :institutions="institutionsList" />
              </div>
              <Step2DutySelect
                v-else-if="wizard.state.currentStep === 2"
                :curator-group="isCuratorMode ? curatorGroup : null"
              />
              <Step3UserAssignment v-else-if="wizard.state.currentStep === 3" />
              <Step4Review v-else-if="wizard.state.currentStep === 4" />
            </Transition>
          </div>

          <!-- Desktop Bottom Action Bar -->
          <div
            class="hidden items-center justify-between border-t border-border px-4 py-2.5 sm:flex sm:px-6"
          >
            <Button variant="ghost" :disabled="wizard.state.loading.submission" @click="goBack">
              <ArrowLeft class="mr-1.5 size-4" />
              {{ !hasPrevious ? $t('common.cancel') : $t('common.back') }}
            </Button>

            <div class="flex items-center gap-3">
              <span
                v-if="wizard.state.currentStep === 3 && !wizard.hasChanges.value"
                class="text-xs text-muted-foreground"
              >
                {{ $t('Pridėk bent vieną pakeitimą') }}
              </span>

              <Button
                variant="brand"
                :disabled="!wizard.canProceedToNext.value || wizard.state.loading.submission"
                class="min-w-32"
                @click="wizard.nextStep"
              >
                <template v-if="wizard.state.loading.submission">
                  <Loader2 class="mr-1.5 size-4 animate-spin" />
                  <span>{{ $t('Vykdoma...') }}</span>
                </template>
                <template v-else-if="wizard.state.currentStep === wizard.totalSteps.value">
                  <UserCheck class="mr-1.5 size-4" />
                  {{ $t('common.confirm') }}
                </template>
                <template v-else>
                  {{ $t('common.next') }}
                  <ArrowRight class="ml-1.5 size-4" />
                </template>
              </Button>
            </div>
          </div>
        </section>
      </main>
    </div>

    <ConfirmDialog
      v-model:open="discardOpen"
      :title="$t('Palikti neišsaugojus?')"
      :description="$t('Pridėti nariai ir kiti pakeitimai dings.')"
      :confirm-label="$t('Palikti neišsaugojus')"
      :cancel-label="$t('Likti')"
      destructive
      @confirm="onDiscardConfirmed"
    />
    <AccessChangeWarningDialog
      :open="accessWarningOpen"
      :report="accessReport"
      @update:open="accessWarningOpen = $event"
      @confirm="confirmAccessChange"
      @cancel="cancelAccessChange"
    />

    <!-- Mobile Sticky Footer Bar (< sm) -->
    <div
      class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-between gap-3 border-t border-border bg-background/95 p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom,0px))] shadow-none backdrop-blur-sm sm:hidden"
    >
      <Button
        variant="outline"
        size="default"
        class="flex-1"
        :disabled="wizard.state.loading.submission"
        @click="goBack"
      >
        <ArrowLeft class="mr-1.5 size-4" />
        {{ !hasPrevious ? $t('common.cancel') : $t('common.back') }}
      </Button>
      <Button
        variant="brand"
        size="default"
        class="flex-1"
        :disabled="!wizard.canProceedToNext.value || wizard.state.loading.submission"
        @click="wizard.nextStep"
      >
        <template v-if="wizard.state.loading.submission">
          <Loader2 class="mr-1.5 size-4 animate-spin" />
          {{ $t('Vykdoma...') }}
        </template>
        <template v-else-if="wizard.state.currentStep === wizard.totalSteps.value">
          <UserCheck class="mr-1.5 size-4" />
          {{ $t('common.confirm') }}
        </template>
        <template v-else>
          {{ $t('common.next') }}
          <ArrowRight class="ml-1.5 size-4" />
        </template>
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import {
  ArrowLeft,
  ArrowRight,
  Building2,
  CheckCircle2,
  ChevronRight,
  ClipboardCheck,
  GraduationCap,
  Loader2,
  UserCheck,
  Users,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, onUnmounted, provide, ref } from 'vue';
import { toast } from 'vue-sonner';

import AccessChangeWarningDialog from '@/Components/AdminForms/AccessChangeWarningDialog.vue';
import CuratorTenantSelect from '@/Components/DutyUserWizard/CuratorTenantSelect.vue';
import Step1InstitutionSelect from '@/Components/DutyUserWizard/Step1InstitutionSelect.vue';
import Step2DutySelect from '@/Components/DutyUserWizard/Step2DutySelect.vue';
import Step3UserAssignment from '@/Components/DutyUserWizard/Step3UserAssignment.vue';
import Step4Review from '@/Components/DutyUserWizard/Step4Review.vue';
import {
  dropWizardDraft,
  useDutyWizardSteps,
  wizardDraft,
} from '@/Components/DutyUserWizard/useDutyWizardSteps';
import { DUTY_WIZARD_CONTEXT, type WizardProgram } from '@/Components/DutyUserWizard/wizardContext';
import { DutyIcon } from '@/Components/icons';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import DocsLink from '@/Components/Patterns/DocsLink.vue';
import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import { Button } from '@/Components/ui/button';
import { useAccessChangeGuard } from '@/Composables/useAccessChangeGuard';
import { useDocsHref } from '@/Composables/useDocsHref';
import { useDutyUserWizard, type DutyAssignmentQuota } from '@/Composables/useDutyUserWizard';
import { SHELL_FORM_BAR_ID, useShellFocus } from '@/Composables/useShellFocus';

const docsHref = useDocsHref('/darbu-eigos/pareigu-perdavimas');

const props = defineProps<{
  institutions: App.Entities.Institution[];
  assignmentQuotas?: DutyAssignmentQuota[];
  assignableTenants: App.Entities.Tenant[];
  institutionTypes: App.Entities.InstitutionType[];
  curatorDutyIds?: string[];
  studyPrograms?: WizardProgram[];
}>();

// Shell focus mode: swaps shell navigation for the wizard's editor bar
const shellFocus = useShellFocus();
if (shellFocus) {
  onUnmounted(shellFocus.enter());
}

const page = usePage();
const dutyTypes = computed(
  () => (page.props.dutyTypes as App.Entities.DutyType[] | undefined) ?? [],
);

const {
  report: accessReport,
  open: accessWarningOpen,
  guardedSubmit,
  confirm: confirmAccessChange,
  cancel: cancelAccessChange,
} = useAccessChangeGuard();

let leaving = false;

const wizard = useDutyUserWizard({
  assignmentQuotas: props.assignmentQuotas,
  draft: wizardDraft(),
  returnTo: () =>
    isCuratorMode.value && (curatorGroup.value?.duties.length ?? 0) > 1 ? 'curators' : undefined,
  submit: () => guardedSubmit((acknowledge) => wizard.submitChanges(acknowledge)),
  onSaved: dropWizardDraft,
  onError: (errors) => {
    const errorMessage = Object.values(errors).flat()[0] || $t('Nepavyko išsaugoti pakeitimų');
    toast.error(String(errorMessage));
  },
});

const {
  institutions: institutionsList,
  addInstitution,
  curatorGroups,
  curatorGroup,
  isCuratorMode,
  visibleSteps,
  previousVisible,
  startCurators,
  chooseTenant,
  goBack: stepBack,
} = useDutyWizardSteps(wizard, {
  institutions: props.institutions,
  curatorDutyIds: props.curatorDutyIds ?? [],
});

const hasPrevious = computed(() => previousVisible.value !== undefined);
const pageTitle = computed(() =>
  isCuratorMode.value ? $t('Kuratorių atnaujinimas') : $t('Pareigybių atnaujinimas'),
);

const goBack = () => {
  if (!stepBack()) {
    router.visit(route('administration'));
  }
};

const discardOpen = ref(false);
let onDiscard: (() => void) | null = null;
const confirmDiscard = (proceed: () => void) => {
  if (!wizard.hasChanges.value) {
    proceed();
    return;
  }
  onDiscard = proceed;
  discardOpen.value = true;
};
const onDiscardConfirmed = () => {
  wizard.clearChanges();
  onDiscard?.();
  onDiscard = null;
};

const stopGuard = router.on('before', (event) => {
  const { visit } = event.detail;
  if (
    leaving ||
    !wizard.hasChanges.value ||
    visit.method !== 'get' ||
    visit.prefetch ||
    visit.only?.length
  )
    return;

  event.preventDefault();
  confirmDiscard(() => {
    leaving = true;
    router.visit(visit.url.href);
  });
});
const warnOnUnload = (event: BeforeUnloadEvent) => {
  if (wizard.hasChanges.value && !leaving) event.preventDefault();
};
onMounted(() => window.addEventListener('beforeunload', warnOnUnload));
onUnmounted(() => {
  stopGuard();
  window.removeEventListener('beforeunload', warnOnUnload);
});

// Only the duty's own padalinys; a programme someone already holds elsewhere stays through StudyDetailsFields' `held`.
const programs = computed<WizardProgram[]>(() => {
  const { institution } = wizard.state;
  const tenantId = institution?.tenant?.id ?? institution?.tenant_id;

  return (props.studyPrograms ?? []).filter((program) => program.tenant_id === tenantId);
});

provide('dutyUserWizard', wizard);
provide('assignableTenants', props.assignableTenants);
provide('institutionTypes', props.institutionTypes);
provide('dutyTypes', dutyTypes);
provide('addInstitution', addInstitution);
provide(DUTY_WIZARD_CONTEXT, {
  isCuratorDuty: computed(() =>
    Boolean(wizard.state.duty && props.curatorDutyIds?.includes(wizard.state.duty.id)),
  ),
  programs,
  canChangeDuty: hasPrevious,
  goBack,
  confirmDiscard,
});

const countOf = (action: 'add' | 'remove') =>
  wizard.state.userChanges.filter((change) => change.action === action).length;

const steps = computed(() =>
  [
    {
      id: 1,
      title: isCuratorMode.value ? $t('forms.fields.tenant') : $t('Institucija'),
      description: isCuratorMode.value
        ? $t('Pasirink, kurio padalinio kuratorius atnaujini')
        : $t('Pasirink instituciją, kuriai nori atnaujinti pareigybes'),
      icon: Building2,
      hint: isCuratorMode.value ? curatorGroup.value?.name : wizard.state.institution?.name,
    },
    {
      id: 2,
      title: $t('Pareigybė'),
      description: $t('Pasirink pareigybę, kurios narius nori keisti'),
      icon: DutyIcon,
      hint: wizard.state.duty?.name,
    },
    {
      id: 3,
      title: isCuratorMode.value ? $t('Kuratoriai') : $t('Nariai'),
      description: $t('Perduok pareigas naujiems nariams arba užbaik laikotarpius'),
      icon: Users,
      hint:
        [
          countOf('add') && `${countOf('add')} ${$t('pridedama')}`,
          countOf('remove') && `${countOf('remove')} ${$t('baigia')}`,
        ]
          .filter(Boolean)
          .join(', ') || undefined,
    },
    {
      id: 4,
      title: $t('Peržiūra'),
      description: $t('Peržiūrėk ir patvirtink pakeitimus'),
      icon: ClipboardCheck,
      hint: undefined,
    },
  ]
    .filter((step) => visibleSteps.value.includes(step.id))
    .map((step, index) => ({
      ...step,
      number: index + 1,
      active: wizard.state.currentStep === step.id,
      completed:
        step.id < 4 &&
        (step.id < wizard.state.currentStep || step.id <= wizard.state.maxCompletedStep) &&
        (step.id !== 3 || wizard.hasChanges.value),
    })),
);

const currentStep = computed(() => steps.value.find((step) => step.active));
const stepNumber = computed(() => currentStep.value?.number ?? 1);

const isStepReachable = (stepId: number) =>
  stepId <= wizard.state.currentStep || stepId <= wizard.state.maxCompletedStep + 1;
const handleStepClick = (stepId: number) => {
  if (stepId < wizard.state.currentStep) wizard.showStep(stepId);
  else wizard.goToStep(stepId);
};
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition:
    opacity 0.15s ease,
    transform 0.15s ease;
}

.fade-enter-from {
  opacity: 0;
  transform: translateX(8px);
}

.fade-leave-to {
  opacity: 0;
  transform: translateX(-8px);
}
</style>
