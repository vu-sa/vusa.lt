<template>
  <div class="space-y-4">
    <!-- Loading state -->
    <div v-if="spinning" class="flex flex-col items-center justify-center gap-3 py-8">
      <Spinner class="size-6" />
      <p class="text-sm text-muted-foreground">
        {{ $t('Kraunami visi resursai...') }}
      </p>
    </div>

    <!-- Form content -->
    <div v-else class="space-y-4">
      <p
        v-for="(error, field) in reservationResourceForm.errors"
        :key="field"
        role="alert"
        class="text-sm text-destructive"
      >
        {{ error }}
      </p>
      <ReservationPeriodFields
        :model-value="resourceDateTimeRange"
        required
        @update:model-value="onPeriodChange"
        @update:valid="periodValid = $event"
      />
      <FormFieldWrapper
        id="resource-select"
        :label="capitalize($tChoice('entities.resource.model', 1))"
        required
      >
        <ResourceSelectDialog
          v-model:open="resourceDialogOpen"
          :multiple="false"
          :date-time-range="resourceDateTimeRange"
          :initial-hits="resourceInitialHits"
          @confirm="onResourceConfirm"
        >
          <template #trigger>
            <Button id="resource-select" type="button" variant="field" class="w-full">
              <span
                class="inline-flex items-center gap-2 truncate"
                :class="{ 'text-muted-foreground': !selectedResource }"
              >
                <component :is="ResourceIcon" class="size-4" />
                {{ selectedResource?.name ?? `${$t('Pasirink')}...` }}
              </span>
              <span class="flex shrink-0 items-center gap-2">
                <Badge v-if="selectedResource?.tenant?.shortname" variant="secondary">
                  {{ selectedResource.tenant.shortname }}
                </Badge>
                <ChevronsUpDown class="size-4 opacity-50" />
              </span>
            </Button>
          </template>
        </ResourceSelectDialog>
      </FormFieldWrapper>
      <FormFieldWrapper
        id="quantity-input"
        :label="$t('forms.fields.quantity')"
        required
        :hint="
          reservationResourceForm.resource_id && capacityMax > 0
            ? `${$t('Maksimalus kiekis')}: ${capacityMax}`
            : undefined
        "
        :error="quantityError"
      >
        <NumberField
          id="quantity-input"
          v-model="reservationResourceForm.quantity"
          :min="1"
          :max="capacityMax"
          :disabled="reservationResourceForm.resource_id === null"
          class="w-full max-w-xs"
        />
      </FormFieldWrapper>
      <Button
        variant="brand"
        :disabled="!canSubmit || reservationResourceForm.processing"
        @click="handleSubmit"
      >
        <Spinner v-if="reservationResourceForm.processing" class="mr-2 size-4" />
        {{ $t('common.submit') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { type InertiaForm, router, useForm } from '@inertiajs/vue3';
import { ChevronsUpDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, ref } from 'vue';

import { ResourceIcon } from '@/Components/icons';
import { ResourceSelectDialog } from '@/Components/Pickers';
import ReservationPeriodFields, {
  type ReservationPeriod,
} from '@/Components/Reservations/ReservationPeriodFields.vue';
import { normalizeHit, type NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { NumberField } from '@/Components/ui/number-field';
import { Spinner } from '@/Components/ui/spinner';
import { capitalize } from '@/Utils/String';

import FormFieldWrapper from './FormFieldWrapper.vue';

const props = defineProps<{
  reservationResourceForm: InertiaForm<{
    id: string | undefined;
    resource_id: string | null;
    reservation_id: string;
    quantity: number;
    start_time: number;
    end_time: number;
  }>;
  reservationResourceFormRouteName: string;
  currentlyUsedCapacity?: number;
  allResources?: App.Entities.Resource[];
  rememberKey?: 'CreateReservationResource';
}>();

// We need this to match the original selected resource for edit
// If this changes, we don't need to consider current amount of resources for capacity
const emit = defineEmits(['success']);
const spinning = ref(true);

const reservationResourceForm = props.rememberKey
  ? useForm(props.rememberKey, props.reservationResourceForm)
  : useForm(props.reservationResourceForm);

const periodValid = ref(false);

// Validation computed properties
const quantityError = computed(() => {
  if (reservationResourceForm.resource_id === null) return null;
  if (reservationResourceForm.quantity < 1) {
    return $t('Kiekis turi būti bent 1');
  }
  if (reservationResourceForm.quantity > capacityMax.value) {
    return `${$t('Kiekis viršija maksimalų leistiną')}: ${capacityMax.value}`;
  }
  return null;
});

const canSubmit = computed(() => {
  return (
    periodValid.value &&
    reservationResourceForm.resource_id !== null &&
    reservationResourceForm.quantity >= 1 &&
    reservationResourceForm.quantity <= capacityMax.value &&
    !quantityError.value
  );
});

// Bridge: SingleSelect operates on full objects, form stores resource_id for server submission
const selectedResource = computed({
  get: () => {
    if (!reservationResourceForm.resource_id) return null;
    return (
      allResourceOptions.value.find((r) => String(r.id) === reservationResourceForm.resource_id) ??
      null
    );
  },
  set: (val: App.Entities.Resource | null) => {
    if (val) {
      reservationResourceForm.resource_id = String(val.id);
      reservationResourceForm.quantity = 1;
    } else {
      reservationResourceForm.resource_id = null;
    }
  },
});

const resourceDialogOpen = ref(false);

const resourceDateTimeRange = computed(() => ({
  start: reservationResourceForm.start_time,
  end: reservationResourceForm.end_time,
}));

const resourceInitialHits = computed<NormalizedSearchHit[]>(() => {
  const current = props.allResources?.find(
    (r) => String(r.id) === reservationResourceForm.resource_id,
  );
  if (!current) {
    return [];
  }
  return [
    normalizeHit('resources', {
      id: current.id,
      name_lt: current.name,
      name_en: current.name,
      capacity: current.capacity,
      is_reservable: current.is_reservable,
      tenant_shortname: current.tenant?.shortname,
    }),
  ];
});

function onResourceConfirm(hits: NormalizedSearchHit[]) {
  const hit = hits[0];
  if (hit) {
    reservationResourceForm.resource_id = hit.recordId;
    reservationResourceForm.quantity = 1;
  }
}

const isReservationResourceSameForUpdate = computed(() => {
  return reservationResourceForm.resource_id === props.reservationResourceForm.resource_id;
});

const getAllResources = (startTime: number, endTime: number) => {
  let exceptReservations: string[] = [];
  let exceptResources: (string | null)[] = [];

  if (isReservationResourceSameForUpdate.value) {
    exceptReservations = [props.reservationResourceForm.reservation_id];
    exceptResources = [props.reservationResourceForm.resource_id];
  }

  router.reload({
    data: {
      dateTimeRange: {
        start: startTime,
        end: endTime,
      },
      'except-reservations': exceptReservations,
      'except-resources': exceptResources,
    },
    only: ['allResources'],
    onSuccess: () => {
      spinning.value = false;
    },
  });
};

// Load resources on mount instead of using top-level await
onMounted(() => {
  getAllResources(props.reservationResourceForm.start_time, props.reservationResourceForm.end_time);
});

const onPeriodChange = ({ start, end }: ReservationPeriod) => {
  spinning.value = true;

  reservationResourceForm.start_time = start;
  reservationResourceForm.end_time = end;

  getAllResources(start, end);

  if (props.reservationResourceFormRouteName === 'reservationResources.store') {
    reservationResourceForm.resource_id = null;
    reservationResourceForm.quantity = 1;
  }
};

const allResourceOptions = computed(() => {
  return (
    props.allResources?.map((resource) => ({
      ...resource,
      disabled: resource.lowestCapacityAtDateTimeRange === 0 || !resource.is_reservable,
    })) ?? []
  );
});

const capacityMax = computed(() => {
  const capacity =
    props.allResources?.find(
      (resource) => String(resource.id) === reservationResourceForm.resource_id,
    )?.lowestCapacityAtDateTimeRange ?? 1;

  return capacity;
});

const handleSubmit = () => {
  if (props.reservationResourceFormRouteName === 'reservationResources.update') {
    reservationResourceForm.put(route('reservationResources.update', reservationResourceForm.id), {
      preserveScroll: true,
      onSuccess: () => {
        reservationResourceForm.reset();
        emit('success');
      },
    });
    return;
  }
  reservationResourceForm.post(route('reservationResources.store'), {
    preserveScroll: true,
    onSuccess: () => {
      reservationResourceForm.reset();
      emit('success');
    },
  });
};
</script>
