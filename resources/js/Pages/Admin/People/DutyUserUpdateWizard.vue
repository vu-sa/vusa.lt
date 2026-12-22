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
        <span class="flex size-9 items-center justify-center border border-border transition-colors group-hover:border-brand pointer-coarse:size-11">
          <ArrowLeft class="size-4" />
        </span>
        <span :class="shellFocus ? 'sr-only lg:not-sr-only' : ''">{{ !hasPrevious ? $t('Grįžti') : $t('Atgal') }}</span>
      </button>

      <div class="min-w-0 flex-1 border-l border-border pl-3">
        <div class="flex items-center gap-2 min-w-0">
          <p class="truncate text-sm font-semibold text-foreground">
            {{ pageTitle }}
          </p>
          <span class="hidden sm:inline-block text-xs text-muted-foreground font-mono tabular-nums">
            {{ stepNumber }} / {{ steps.length }}
          </span>
        </div>
        <p class="hidden md:block truncate text-xs text-muted-foreground">
          {{ currentStep?.title }}
        </p>
      </div>

      <div class="flex shrink-0 items-center gap-2">
        <Button
          v-if="wizard.state.currentStep === wizard.totalSteps.value"
          variant="brand"
          size="sm"
          class="hidden sm:inline-flex pointer-coarse:h-11"
          :disabled="!wizard.canProceedToNext.value || wizard.state.loading.submission"
          @click="wizard.nextStep"
        >
          <Loader2 v-if="wizard.state.loading.submission" class="size-4 animate-spin" />
          <UserCheck v-else class="size-4" />
          {{ $t('Patvirtinti') }}
        </Button>
        <Button
          v-else
          variant="brand"
          size="sm"
          class="hidden sm:inline-flex pointer-coarse:h-11"
          :disabled="!wizard.canProceedToNext.value"
          @click="wizard.nextStep"
        >
          <span>{{ $t('Toliau') }}</span>
          <ArrowRight class="size-4 ml-1" />
        </Button>
      </div>
    </div>
  </Teleport>

  <div class="w-full pb-20 sm:pb-0" data-slot="duty-wizard-page">
    <!-- Header band: title + entity mark -->
    <header class="space-y-1.5 border-b border-border pt-2 sm:pt-3 pb-3 sm:pb-4">
      <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
        <EntityTypeMark type="duty" size="sm" class="text-xs font-semibold uppercase tracking-[0.06em]" />
        <span class="h-3 border-l border-border" aria-hidden="true" />
        <p class="text-xs font-semibold uppercase tracking-[0.06em] text-brand">
          {{ $t('shell.workspaces.organizacija.title') }}
        </p>
      </div>

      <h1 class="u-display text-balance text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">
        {{ pageTitle }}
      </h1>
    </header>

    <!-- Mobile Stepper Strip (< lg) -->
    <nav aria-label="Žingsniai" class="lg:hidden my-3 border border-border bg-card p-2.5">
      <div class="flex items-center justify-between text-xs font-medium text-foreground mb-2">
        <div class="flex items-center gap-2">
          <span class="font-mono tabular-nums text-muted-foreground">{{ $t('Žingsnis') }} {{ stepNumber }} / {{ steps.length }}</span>
          <span class="text-border">·</span>
          <span class="font-semibold text-foreground">{{ currentStep?.title }}</span>
        </div>
        <span v-if="currentStep?.hint" class="truncate max-w-[140px] text-brand text-[11px]">
          {{ currentStep.hint }}
        </span>
      </div>
      <div class="h-1.5 w-full bg-muted overflow-hidden">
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
          class="flex-1 py-1 text-center text-[11px] font-medium border-b-2 transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
          :class="[
            step.active
              ? 'border-brand-fill text-foreground font-semibold'
              : step.completed
                ? 'border-status-success text-status-success'
                : 'border-transparent text-muted-foreground'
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
      <aside class="hidden lg:block lg:col-span-4 xl:col-span-3">
        <div class="lg:sticky lg:top-24 space-y-4">
          <section class="border border-border bg-card">
            <h2 class="border-b border-border px-4 py-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
              {{ $t('Žingsniai') }}
            </h2>
            <nav class="flex flex-col divide-y divide-border">
              <button
                v-for="step in steps"
                :key="step.id"
                type="button"
                :disabled="!isStepReachable(step.id)"
                class="group relative flex items-start gap-3.5 px-4 py-3.5 text-left transition-colors hover:bg-accent disabled:cursor-not-allowed disabled:opacity-40"
                :class="{
                  'bg-muted/50 border-l-2 border-l-brand': step.active,
                  'border-l-2 border-l-transparent': !step.active,
                }"
                @click="handleStepClick(step.id)"
              >
                <div
                  class="flex size-7 shrink-0 items-center justify-center border text-xs font-semibold transition-colors"
                  :class="{
                    'border-brand-fill bg-brand-fill text-brand-foreground': step.active,
                    'border-status-success bg-status-success-surface text-status-success': step.completed && !step.active,
                    'border-border bg-background text-muted-foreground group-hover:border-foreground/40': !step.active && !step.completed
                  }"
                >
                  <CheckCircle2 v-if="step.completed && !step.active" class="size-4" />
                  <span v-else>{{ step.number }}</span>
                </div>

                <div class="flex-1 min-w-0">
                  <p
                    class="text-sm font-semibold leading-none transition-colors"
                    :class="step.active ? 'text-foreground' : 'text-foreground/90'"
                  >
                    {{ step.title }}
                  </p>
                  <p class="text-xs text-muted-foreground mt-1 line-clamp-2">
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
      <main class="lg:col-span-8 xl:col-span-9 space-y-4">
        <section class="border border-border bg-card">
          <div class="border-b border-border px-4 py-2.5 sm:px-6 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <div class="flex size-7 shrink-0 items-center justify-center border border-brand-fill bg-brand-fill text-brand-foreground">
                <component :is="currentStep?.icon" class="size-3.5" />
              </div>
              <div class="min-w-0">
                <h2 class="text-sm font-semibold text-foreground truncate">
                  {{ currentStep?.title }}
                </h2>
                <p class="text-[11px] text-muted-foreground truncate">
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
                @choose="group => group === curatorGroup ? chooseTenant(group) : confirmDiscard(() => chooseTenant(group))"
              />
              <div v-else-if="wizard.state.currentStep === 1" class="space-y-6">
                <button
                  v-if="curatorGroups.length"
                  type="button"
                  class="group flex w-full items-center gap-3 rounded-md border border-border bg-secondary/40 p-4 text-left transition-colors hover:border-foreground/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                  data-testid="wizard-start-curators"
                  @click="confirmDiscard(startCurators)"
                >
                  <GraduationCap class="size-5 shrink-0 text-muted-foreground" aria-hidden="true" />
                  <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold text-foreground">{{ $t('Atnaujinti kuratorius') }}</span>
                    <span class="block text-xs text-muted-foreground">{{ $t('Iš karto prie kuratorių: perduok pareigas su studijų programomis, kalba ir pastaba.') }}</span>
                  </span>
                  <ChevronRight class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                </button>
                <Step1InstitutionSelect :institutions="institutionsList" />
              </div>
              <Step2DutySelect
                v-else-if="wizard.state.currentStep === 2"
                :curator-group="isCuratorMode ? curatorGroup : null"
              />
              <Step3UserAssignment
                v-else-if="wizard.state.currentStep === 3"
              />
              <Step4Review
                v-else-if="wizard.state.currentStep === 4"
              />
            </Transition>
          </div>

          <!-- Desktop Bottom Action Bar -->
          <div class="border-t border-border px-4 py-2.5 sm:px-6 hidden sm:flex items-center justify-between">
            <Button
              variant="ghost"
              :disabled="wizard.state.loading.submission"
              @click="goBack"
            >
              <ArrowLeft class="size-4 mr-1.5" />
              {{ !hasPrevious ? $t('Atšaukti') : $t('Atgal') }}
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
                  <Loader2 class="size-4 mr-1.5 animate-spin" />
                  <span>{{ $t('Vykdoma...') }}</span>
                </template>
                <template v-else-if="wizard.state.currentStep === wizard.totalSteps.value">
                  <UserCheck class="size-4 mr-1.5" />
                  {{ $t('Patvirtinti') }}
                </template>
                <template v-else>
                  {{ $t('Toliau') }}
                  <ArrowRight class="size-4 ml-1.5" />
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
    <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 border-t border-border bg-background/95 backdrop-blur-sm p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom,0px))] flex items-center justify-between gap-3 shadow-none">
      <Button
        variant="outline"
        size="default"
        class="flex-1 pointer-coarse:h-11"
        :disabled="wizard.state.loading.submission"
        @click="goBack"
      >
        <ArrowLeft class="size-4 mr-1.5" />
        {{ !hasPrevious ? $t('Atšaukti') : $t('Atgal') }}
      </Button>
      <Button
        variant="brand"
        size="default"
        class="flex-1 pointer-coarse:h-11"
        :disabled="!wizard.canProceedToNext.value || wizard.state.loading.submission"
        @click="wizard.nextStep"
      >
        <template v-if="wizard.state.loading.submission">
          <Loader2 class="size-4 mr-1.5 animate-spin" />
          {{ $t('Vykdoma...') }}
        </template>
        <template v-else-if="wizard.state.currentStep === wizard.totalSteps.value">
          <UserCheck class="size-4 mr-1.5" />
          {{ $t('Patvirtinti') }}
        </template>
        <template v-else>
          {{ $t('Toliau') }}
          <ArrowRight class="size-4 ml-1.5" />
        </template>
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, provide, ref, shallowRef, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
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
import { toast } from 'vue-sonner';

import AccessChangeWarningDialog from '@/Components/AdminForms/AccessChangeWarningDialog.vue';
import CuratorTenantSelect from '@/Components/DutyUserWizard/CuratorTenantSelect.vue';
import Step1InstitutionSelect from '@/Components/DutyUserWizard/Step1InstitutionSelect.vue';
import Step2DutySelect from '@/Components/DutyUserWizard/Step2DutySelect.vue';
import Step3UserAssignment from '@/Components/DutyUserWizard/Step3UserAssignment.vue';
import Step4Review from '@/Components/DutyUserWizard/Step4Review.vue';
import { dropWizardDraft, useDutyWizardSteps, wizardDraft } from '@/Components/DutyUserWizard/useDutyWizardSteps';
import { DUTY_WIZARD_CONTEXT, type WizardProgram } from '@/Components/DutyUserWizard/wizardContext';
import { DutyIcon } from '@/Components/icons';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import { Button } from '@/Components/ui/button';
import { useAccessChangeGuard } from '@/Composables/useAccessChangeGuard';
import { useDutyUserWizard, type DutyAssignmentQuota } from '@/Composables/useDutyUserWizard';
import { SHELL_FORM_BAR_ID, useShellFocus } from '@/Composables/useShellFocus';

const props = defineProps<{
  institutions: App.Entities.Institution[];
  assignmentQuotas?: DutyAssignmentQuota[];
  assignableTenants: App.Entities.Tenant[];
  institutionTypes: App.Entities.InstitutionType[];
  curatorDutyIds?: string[];
}>();

// Shell focus mode: swaps shell navigation for the wizard's editor bar
const shellFocus = useShellFocus();
if (shellFocus) {
  onUnmounted(shellFocus.enter());
}

const page = usePage();
const dutyTypes = computed(() => (page.props.dutyTypes as App.Entities.DutyType[] | undefined) ?? []);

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
  returnTo: () => (isCuratorMode.value && (curatorGroup.value?.duties.length ?? 0) > 1 ? 'curators' : undefined),
  submit: () => guardedSubmit(acknowledge => wizard.submitChanges(acknowledge)),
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
} = useDutyWizardSteps(wizard, { institutions: props.institutions, curatorDutyIds: props.curatorDutyIds ?? [] });

const hasPrevious = computed(() => previousVisible.value !== undefined);
const pageTitle = computed(() => (isCuratorMode.value ? $t('Kuratorių atnaujinimas') : $t('Pareigybių atnaujinimas')));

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
  if (leaving || !wizard.hasChanges.value || visit.method !== 'get' || visit.prefetch || visit.only?.length) return;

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

// A refused save answers without this optional prop, so the list is kept once it has loaded.
const listedPrograms = shallowRef<WizardProgram[]>([]);
watch(() => page.props.studyPrograms as WizardProgram[] | undefined, (loaded) => {
  if (loaded) listedPrograms.value = loaded;
}, { immediate: true });

// The duty's own padalinys first; joint programmes elsewhere stay selectable.
const programs = computed(() => {
  const all = listedPrograms.value;
  const tenantId = wizard.state.institution?.tenant_id;
  const isOwn = (program: WizardProgram) => program.tenant_id === tenantId;

  return [...all.filter(isOwn), ...all.filter(program => !isOwn(program))];
});

provide('dutyUserWizard', wizard);
provide('assignableTenants', props.assignableTenants);
provide('institutionTypes', props.institutionTypes);
provide('dutyTypes', dutyTypes);
provide('addInstitution', addInstitution);
provide(DUTY_WIZARD_CONTEXT, {
  isCuratorDuty: computed(() => Boolean(wizard.state.duty && props.curatorDutyIds?.includes(wizard.state.duty.id))),
  programs,
  canChangeDuty: hasPrevious,
  goBack,
  confirmDiscard,
});

const countOf = (action: 'add' | 'remove') => wizard.state.userChanges.filter(change => change.action === action).length;

const steps = computed(() => [
  {
    id: 1,
    title: isCuratorMode.value ? $t('Padalinys') : $t('Institucija'),
    description: isCuratorMode.value ? $t('Pasirink, kurio padalinio kuratorius atnaujini') : $t('Pasirink instituciją, kuriai nori atnaujinti pareigybes'),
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
    hint: [
      countOf('add') && `${countOf('add')} ${$t('pridedama')}`,
      countOf('remove') && `${countOf('remove')} ${$t('baigia')}`,
    ].filter(Boolean).join(', ') || undefined,
  },
  {
    id: 4,
    title: $t('Peržiūra'),
    description: $t('Peržiūrėk ir patvirtink pakeitimus'),
    icon: ClipboardCheck,
    hint: undefined,
  },
]
  .filter(step => visibleSteps.value.includes(step.id))
  .map((step, index) => ({
    ...step,
    number: index + 1,
    active: wizard.state.currentStep === step.id,
    completed: step.id < 4 && (step.id < wizard.state.currentStep || step.id <= wizard.state.maxCompletedStep) && (step.id !== 3 || wizard.hasChanges.value),
  })));

const currentStep = computed(() => steps.value.find(step => step.active));
const stepNumber = computed(() => currentStep.value?.number ?? 1);

const isStepReachable = (stepId: number) => stepId <= wizard.state.currentStep || stepId <= wizard.state.maxCompletedStep + 1;
const handleStepClick = (stepId: number) => {
  if (stepId < wizard.state.currentStep) wizard.showStep(stepId);
  else wizard.goToStep(stepId);
};
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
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
