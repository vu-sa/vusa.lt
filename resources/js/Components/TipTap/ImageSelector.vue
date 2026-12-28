<template>
  <Dialog :open="showModal" @update:open="showModal = $event">
    <DialogContent class="flex max-h-[90vh] flex-col !p-0 sm:max-w-4xl">
      <div class="px-6 pt-6">
        <DialogHeader>
          <DialogTitle>{{
            $t('accessibility.select_image') || 'Pasirinkti paveikslėlį'
          }}</DialogTitle>
          <DialogDescription>
            {{
              $t('accessibility.image_selection_help_text') ||
              'Pasirink paveikslėlį iš failų tvarkyklės ir nustatyk jo prieinamumo savybes.'
            }}
          </DialogDescription>
        </DialogHeader>

        <!-- Horizontal Stepper -->
        <div v-if="!urlOnly" class="mt-4">
          <Stepper v-model="currentStep" class="w-full items-center justify-center">
            <StepperItem :step="1">
              <StepperTrigger>
                <StepperIndicator>1</StepperIndicator>
                <div>
                  <StepperTitle>{{ $t('common.select') }}</StepperTitle>
                  <StepperDescription class="hidden sm:block">
                    {{ $t('accessibility.select_file_step') || 'Pasirink failą' }}
                  </StepperDescription>
                </div>
              </StepperTrigger>
              <StepperSeparator />
            </StepperItem>
            <StepperItem :step="2" :disabled="!selectedImageUrl">
              <StepperTrigger>
                <StepperIndicator>2</StepperIndicator>
                <div>
                  <StepperTitle>{{ $t('accessibility.details') || 'Aprašas' }}</StepperTitle>
                  <StepperDescription class="hidden sm:block">
                    {{ $t('accessibility.add_alt_title') || 'Pridėk alt ir pavadinimą' }}
                  </StepperDescription>
                </div>
              </StepperTrigger>
            </StepperItem>
          </Stepper>
        </div>
      </div>

      <div class="flex-1 space-y-4 overflow-y-auto px-6 pb-6">
        <!-- Step 1: File selection -->
        <div v-if="currentStep === 1">
          <FileSelector
            :upload-accept="
              selectionType === 'video' ? '.mp4,.webm,.ogg' : '.jpg,.jpeg,.png,.gif,.webp,.svg'
            "
            :upload-extensions="
              selectionType === 'video'
                ? ['mp4', 'webm', 'ogg']
                : ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']
            "
            @submit="handleFileSelected"
          />
        </div>

        <!-- Step 2: Details form with preview -->
        <div v-else-if="currentStep === 2" class="space-y-4">
          <!-- Selected image preview - compact layout -->
          <div class="rounded-md border bg-muted p-3">
            <div class="flex items-center gap-3">
              <img
                :src="selectedImageUrl"
                alt="Preview"
                class="h-12 w-12 flex-shrink-0 rounded-sm border object-cover"
              />
              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-foreground">
                  {{ getImageName(selectedImageUrl) }}
                </p>
                <p class="text-xs text-muted-foreground">
                  {{ $t('accessibility.selected_image') }}
                </p>
              </div>
              <Button variant="ghost" size="sm" @click="goBackToSelection">
                {{ $t('common.change_selection') }}
              </Button>
            </div>
          </div>

          <form id="image-details-form" novalidate @submit.prevent="onSubmitDetails">
            <div class="space-y-4">
              <div class="space-y-2">
                <Label for="image-alt">
                  {{ $t('accessibility.alt_text') }}
                  <span class="text-destructive">*</span>
                </Label>
                <Input
                  id="image-alt"
                  v-model="details.alt"
                  :aria-invalid="!!errors.alt"
                  :aria-describedby="errors.alt ? 'image-alt-error' : undefined"
                  :placeholder="$t('accessibility.alt_text_placeholder')"
                  :disabled="isDecorative"
                  maxlength="125"
                />
                <p
                  v-if="errors.alt"
                  id="image-alt-error"
                  class="text-sm text-destructive"
                  role="alert"
                >
                  {{ errors.alt }}
                </p>

                <Collapsible v-model:open="altHelpOpen">
                  <div class="flex items-center justify-between gap-2">
                    <CollapsibleTrigger as-child>
                      <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="h-auto gap-2 p-0 text-xs font-normal text-muted-foreground hover:bg-transparent hover:text-foreground has-[>svg]:p-0"
                      >
                        <Info class="size-4" />
                        {{ $t('accessibility.why_alt_required') }}
                        <ChevronDown
                          class="size-3 transition-transform duration-200"
                          :class="{ 'rotate-180': altHelpOpen }"
                        />
                      </Button>
                    </CollapsibleTrigger>
                    <span class="text-xs text-muted-foreground tabular-nums">
                      {{ details.alt.length }}/125
                    </span>
                  </div>
                  <CollapsibleContent
                    class="space-y-1 pt-2 text-xs leading-relaxed text-muted-foreground"
                  >
                    <p>{{ $t('accessibility.alt_text_required_explanation') }}</p>
                    <p>{{ $t('accessibility.alt_text_example') }}</p>
                  </CollapsibleContent>
                </Collapsible>

                <div class="flex items-center gap-2">
                  <Checkbox id="image-decorative" v-model="isDecorative" />
                  <Label for="image-decorative" class="text-xs font-normal text-muted-foreground">
                    {{ $t('accessibility.image_is_decorative') }}
                  </Label>
                </div>
              </div>

              <div class="space-y-2">
                <Label for="image-title">
                  {{ $t('accessibility.title_text') }}
                </Label>
                <Input
                  id="image-title"
                  v-model="details.title"
                  maxlength="200"
                  :aria-invalid="!!errors.title"
                  :aria-describedby="
                    errors.title ? 'image-title-error image-title-hint' : 'image-title-hint'
                  "
                  :placeholder="$t('accessibility.title_text_placeholder')"
                />
                <p
                  v-if="errors.title"
                  id="image-title-error"
                  class="text-sm text-destructive"
                  role="alert"
                >
                  {{ errors.title }}
                </p>
                <p id="image-title-hint" class="text-xs text-muted-foreground">
                  {{ $t('accessibility.title_text_help') }}
                </p>
              </div>
            </div>
          </form>
        </div>
      </div>
      <DialogFooter class="px-6 pb-6">
        <Button variant="outline" @click="resetForm">
          {{ $t('common.cancel') }}
        </Button>
        <template v-if="currentStep === 1">
          <Button
            variant="default"
            :disabled="!selectedImageUrl"
            data-testid="image-selector-next"
            @click="goToDetails"
          >
            {{ urlOnly ? $t('common.select') : $t('common.next') }}
          </Button>
        </template>
        <template v-else>
          <Button variant="secondary" @click="goBackToSelection">
            {{ $t('common.back') }}
          </Button>
          <Button type="submit" form="image-details-form" :disabled="!selectedImageUrl">
            {{ $t('common.insert') }}
          </Button>
        </template>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { ChevronDown, Info } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, reactive, ref, watch } from 'vue';

import FileSelector from '@/Components/FileManager/FileSelector.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import {
  Stepper,
  StepperItem,
  StepperTrigger,
  StepperIndicator,
  StepperSeparator,
  StepperTitle,
  StepperDescription,
} from '@/Components/ui/stepper';

const props = defineProps<{
  selectionType?: 'image' | 'video';
  urlOnly?: boolean;
}>();

const showModal = defineModel<boolean>('showModal', { default: false });

const emit =
  defineEmits<(e: 'submit', imageData: { src: string; alt: string; title: string }) => void>();

const selectedImageUrl = ref<string>('');
const currentStep = ref<number>(1);
const altHelpOpen = ref(false);
const isDecorative = ref(false);

const details = reactive({ alt: '', title: '' });
const attempted = ref(false);
const errors = computed(() => {
  const result: { alt?: string; title?: string } = {};
  if (!attempted.value) return result;
  if (!isDecorative.value && !details.alt.trim())
    result.alt = $t('accessibility.alt_text_required');
  else if (!isDecorative.value && details.alt.length > 125)
    result.alt = $t('validation.max.string', { attribute: $t('accessibility.alt_text'), max: 125 });
  if (details.title.length > 200)
    result.title = $t('validation.max.string', {
      attribute: $t('accessibility.title_text'),
      max: 200,
    });
  return result;
});

// Watch for modal close to reset form
watch(showModal, (isOpen) => {
  if (!isOpen) {
    resetForm();
  }
});

// Prevent going to step 2 without a selection
watch(currentStep, (step) => {
  if (step === 2 && !selectedImageUrl.value) {
    currentStep.value = 1;
  }
});

function handleFileSelected(filePath: string, source: 'browse' | 'upload' = 'browse') {
  // Convert from public/files path to uploads URL
  selectedImageUrl.value = filePath.replace('public/', '/uploads/');

  // A newly uploaded file is ready for its details. Browsed files wait for the footer action.
  if (source === 'upload') {
    goToDetails();
  }
}

function goToDetails() {
  if (!selectedImageUrl.value) return;
  if (props.urlOnly) {
    emit('submit', { src: selectedImageUrl.value, alt: '', title: '' });
    showModal.value = false;
    return;
  }
  currentStep.value = 2;
}

function goBackToSelection() {
  currentStep.value = 1;
}

function onSubmitDetails() {
  attempted.value = true;
  if (!selectedImageUrl.value || Object.keys(errors.value).length) return;
  emit('submit', {
    src: selectedImageUrl.value,
    alt: isDecorative.value ? '' : details.alt.trim(),
    title: details.title.trim(),
  });
  showModal.value = false;
}

function resetForm() {
  selectedImageUrl.value = '';
  showModal.value = false;
  currentStep.value = 1;
  isDecorative.value = false;
  details.alt = '';
  details.title = '';
  attempted.value = false;
  altHelpOpen.value = false;
}

function getImageName(url: string): string {
  return url.split('/').pop() || 'Unknown image';
}
</script>
