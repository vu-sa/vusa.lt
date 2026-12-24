<template>
  <FormPage
    :title="form.name || (isCreate ? $t('navigation.form.new_link') : unnamedTitle)"
    :bar-title
    entity-type="navigation"
    :required-note="!isDivider"
    :back-href="route('navigation.index')"
    :back-label="$t('navigation.title')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="isCreate ? 'create' : 'edit'"
    :activity-subject="navigation?.id ? { type: 'navigation', id: navigation.id } : undefined"
    :created-at="isCreate ? undefined : (navigation?.created_at as string | undefined)"
    :updated-at="isCreate ? undefined : (navigation?.updated_at as string | undefined)"
    sticky-aside
    @submit="submit"
  >
    <template v-if="!isCreate" #title-status>
      <StatusBadge :status="form.is_active ? bannerStatuses.active : bannerStatuses.inactive" />
    </template>

    <div class="flex flex-col gap-8">
      <NavigationItemPreview v-if="!isWide" :item="form" :menu-items :footer="isFooter" />

      <FormFieldWrapper v-if="!isFooter" id="type" :label="$t('navigation.form.type')" required :error="fieldError('extra_attributes.type')">
        <VisualOptionSelect v-model="linkType" :options="linkStyleOptions" :columns="3" icon-class="h-8 w-14" />
      </FormFieldWrapper>

      <div v-if="!isDivider" class="space-y-6">
        <div v-if="!isHeading" class="space-y-3">
          <LinkField
            id="url"
            v-model="form.url"
            :required="!isUrlOptional"
            :error="form.errors.url"
            :hint="isFooterRoot ? $t('navigation.form.footer_category_url_hint') : undefined"
            :topic-options
            @linked="fillTitle"
          />
          <label v-if="!isFooterRoot" class="ml-4 flex w-fit cursor-pointer items-center gap-2.5 text-sm pointer-coarse:min-h-11">
            <Checkbox :model-value="Boolean(form.extra_attributes.new_tab)" @update:model-value="value => form.extra_attributes.new_tab = value === true" />
            {{ $t('navigation.form.new_tab') }}
          </label>
        </div>

        <FormFieldWrapper id="name" :label="$t('navigation.form.name')" required :error="form.errors.name">
          <Input id="name" v-model="form.name" type="text" />
        </FormFieldWrapper>

        <FormFieldWrapper v-if="!isHeading && showsDescription" id="description" :label="$t('navigation.form.description')" :error="fieldError('extra_attributes.description')">
          <Textarea id="description" v-model="form.extra_attributes.description" rows="2" />
        </FormFieldWrapper>
      </div>

      <template v-if="!isDivider && !isHeading && !isFooter">
        <div class="space-y-6">
          <FormFieldWrapper id="image" :label="$t('navigation.form.image')" :required="isFullHeight" :error="fieldError('extra_attributes.image')">
            <div class="flex flex-wrap items-center gap-3">
              <img v-if="form.extra_attributes.image" class="h-16 w-24 shrink-0 rounded-md object-cover" :style="{ objectPosition: form.extra_attributes.image_focal ?? '50% 50%' }" :src="form.extra_attributes.image" alt="">
              <TiptapImageButton as-child @submit="form.extra_attributes.image = $event">
                <Button id="image" variant="outline" type="button">
                  <ImagePlus v-if="!form.extra_attributes.image" />
                  {{ form.extra_attributes.image ? $t('Pakeisti') : $t('navigation.form.image_upload') }}
                </Button>
              </TiptapImageButton>
              <Button v-if="form.extra_attributes.image" variant="ghost" type="button" @click="form.extra_attributes.image = null">
                {{ $t('navigation.form.image_remove') }}
              </Button>
            </div>
          </FormFieldWrapper>

          <template v-if="form.extra_attributes.image">
            <FocalPointPicker v-model="form.extra_attributes.image_focal" class="max-w-xs" :image-url="form.extra_attributes.image" />

            <FormFieldWrapper v-if="!isFullHeight" id="image_render" :label="$t('navigation.form.image_render')">
              <FormSegmentedControl v-model="imageRender" :options="imageRenderOptions" :label="$t('navigation.form.image_render')" />
            </FormFieldWrapper>

            <!-- A thumbnail has no room for copy and nothing over the photo to darken. -->
            <template v-if="isImageCard">
              <div :class="PAIR_CLASS">
                <FormFieldWrapper id="eyebrow" :label="$t('navigation.form.eyebrow')" :hint="$t('navigation.form.eyebrow_hint')">
                  <Input id="eyebrow" v-model="form.extra_attributes.eyebrow" type="text" />
                </FormFieldWrapper>
                <FormFieldWrapper id="cta" :label="$t('navigation.form.cta')" :hint="$t('navigation.form.cta_hint')">
                  <Input id="cta" v-model="form.extra_attributes.cta" type="text" />
                </FormFieldWrapper>
              </div>

              <NavigationImageStyle
                v-model:overlay="imageOverlay"
                v-model:blur="imageBlur"
                v-model:gradient="imageGradient"
                v-model:height="imageHeight"
                class="@container/style"
                :image="form.extra_attributes.image"
                :focal="form.extra_attributes.image_focal"
              />
            </template>
          </template>
        </div>

        <FormSection :title="$t('navigation.form.section_appearance')" :icon="Palette">
          <!-- The menu draws the image in the icon's place. -->
          <FormFieldWrapper v-if="!form.extra_attributes.image" id="icon" :label="$t('navigation.form.icon')">
            <IconPicker id="icon" :icon="form.extra_attributes.icon ?? null" @update:icon="value => form.extra_attributes.icon = value" />
          </FormFieldWrapper>

          <FormFieldWrapper id="small_text" :label="$t('navigation.form.small_text')">
            <Input id="small_text" v-model="form.extra_attributes.small_text" type="text" />
          </FormFieldWrapper>

          <FormFieldWrapper v-if="form.extra_attributes.small_text" id="badge_variant" :label="$t('navigation.form.badge_variant')" :error="fieldError('extra_attributes.badge_variant')">
            <div role="group" :aria-label="$t('navigation.form.badge_variant')" class="flex flex-wrap gap-2">
              <button
                v-for="option in badgeVariantOptions"
                :key="option.value"
                type="button"
                :class="[
                  'inline-flex min-h-9 cursor-pointer items-center rounded-md border bg-field px-2.5 transition-colors pointer-coarse:min-h-11',
                  'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring',
                  badgeVariant === option.value ? 'border-brand ring-1 ring-brand' : 'border-border hover:border-foreground/30',
                ]"
                :title="option.label"
                :aria-label="`${form.extra_attributes.small_text}: ${option.label}`"
                :aria-pressed="badgeVariant === option.value"
                :data-testid="`badge-${option.value}`"
                @click="badgeVariant = option.value"
              >
                <Badge :variant="option.value" class="max-w-40 px-2 py-0 text-[0.625rem]">
                  <span class="truncate">{{ form.extra_attributes.small_text }}</span>
                </Badge>
              </button>
            </div>
          </FormFieldWrapper>

          <div class="u-panel overflow-hidden">
            <FormCheckboxRow v-model="form.extra_attributes.featured" class="py-2 pointer-coarse:min-h-11" :label="$t('navigation.form.featured')" />
          </div>
        </FormSection>
      </template>
    </div>

    <template #aside>
      <NavigationItemPreview v-if="isWide" :item="form" :menu-items :footer="isFooter" />

      <FormPanel :title="$t('navigation.form.section_placement')" :icon="LayoutPanelTop" flush>
        <!-- A footer column is a root itself, so it has no place to choose. -->
        <div v-if="!isFooterRoot" class="space-y-5 border-b border-border p-4">
          <FormFieldWrapper id="parent_id" :label="$t('navigation.form.parent')" required :error="form.errors.parent_id">
            <NativeSelect id="parent_id" v-model="form.parent_id" :options="parentOptions" />
          </FormFieldWrapper>

          <FormFieldWrapper v-if="!isFooter" id="column" :label="$t('navigation.form.column')" :hint="$t('navigation.form.order_hint')">
            <FormSegmentedControl v-model="column" :options="columnOptions" :label="$t('navigation.form.column')" test-id-prefix="navigation-column" />
          </FormFieldWrapper>
        </div>

        <FormCheckboxRow v-model="form.is_active" :label="$t('navigation.form.is_active')" />
      </FormPanel>
    </template>

    <template v-if="enableDelete && !isCreate" #danger-zone>
      <FormDangerZone
        :label="$t('navigation.form.delete_link')"
        :title="$t('Ištrinti navigacijos elementą?')"
        :description="$t('Ar tikrai nori perkelti šį elementą į šiukšliadėžę?')"
        @confirm="emit('delete')"
      />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { computed, h } from 'vue';
import { useForm, type InertiaForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ImagePlus, LayoutPanelTop, Palette } from '@lucide/vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import IconPicker from '@/Components/AdminForms/IconPicker.vue';
import LinkField, { type LinkTopicOption } from '@/Components/AdminForms/LinkField.vue';
import VisualOptionSelect from '@/Components/AdminForms/VisualOptionSelect.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormDangerZone } from '@/Components/Patterns';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import FormSection from '@/Components/Patterns/FormSection.vue';
import FormSegmentedControl, { type FormSegmentOption } from '@/Components/Patterns/FormSegmentedControl.vue';
import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import StatusBadge from '@/Components/Patterns/StatusBadge.vue';
import type { NavBadgeVariant } from '@/Components/Public/Nav/types';
import TiptapImageButton from '@/Components/TipTap/TiptapImageButton.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import FocalPointPicker from '@/Components/ui/upload/FocalPointPicker.vue';
import { useAtLeast } from '@/Composables/useAtLeast';
import { useTitleFromLink } from '@/Composables/useTitleFromLink';
import { bannerStatuses } from '@/Constants/statusIcons';

import NavigationImageStyle from './NavigationImageStyle.vue';
import NavigationItemPreview from './NavigationItemPreview.vue';
import type { AdminNavigationExtraAttributes, AdminNavigationLink, NavigationDraft } from './types';

const props = withDefaults(defineProps<{
  navigation: App.Entities.Navigation;
  parentElements: App.Entities.Navigation[];
  /** Every item of the same menu and language, for the preview. */
  menuItems?: AdminNavigationLink[];
  topicOptions?: LinkTopicOption[];
  rememberKey?: 'CreateNavigation';
  enableDelete?: boolean;
}>(), {
  menuItems: () => [],
  topicOptions: () => [],
  rememberKey: undefined,
});

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

type NavigationFormData = NavigationDraft & { name: string };

// Widened on purpose: the free-form attributes are deeper than useForm's own typing accepts.
const createForm = useForm as unknown as (...args: unknown[]) => InertiaForm<NavigationFormData>;
const form = props.rememberKey ? createForm(props.rememberKey, props.navigation) : createForm(props.navigation);

if (!form.extra_attributes) {
  form.extra_attributes = {};
}

const isCreate = computed(() => !form.id);

const isWide = useAtLeast('lg');
const fillTitle = useTitleFromLink(() => form.name, (title) => {
  form.name = title;
});

/** Two short fields side by side where the column has room. */
const PAIR_CLASS = 'grid gap-4 grid-cols-[repeat(auto-fit,minmax(min(100%,16rem),1fr))]';

const fieldIds = {
  'extra_attributes.type': 'type',
  'extra_attributes.image': 'image',
  'extra_attributes.description': 'description',
  'extra_attributes.badge_variant': 'badge_variant',
};
const fieldError = (key: string) => (form.errors as Record<string, string | undefined>)[key];

const barTitle = computed(() =>
  isCreate.value ? $t('navigation.form.new_link') : (props.navigation.name?.trim() || unnamedTitle.value));

// A divider has neither a name nor an address worth showing.
const unnamedTitle = computed(() => (isDivider.value ? $t('navigation.form.type_divider') : $t('navigation.form.edit_link')));

// Footer links only ever take two fixed shapes — see NavigationRequest, which is the
// authoritative source for this. Forced here too so the rest of the form (icons, type
// name in the type picker it never renders, etc.) never observes a stale/mismatched type.
const isFooter = computed(() => form.extra_attributes.location === 'footer');
const isFooterRoot = computed(() => isFooter.value && (form.parent_id === 0 || form.parent_id == null));

if (isFooter.value) {
  form.extra_attributes.type = isFooterRoot.value ? 'category-link' : 'link';
}

// Type preview icons — a small skeleton of each element style, mirroring the
// pattern in NewsForm/PageForm's layout pickers.
const LinkTypeIcon = () => h('svg', { viewBox: '0 0 80 48', fill: 'none', stroke: 'currentColor', strokeWidth: 2 }, [
  h('rect', { x: 10, y: 22, width: 60, height: 4, rx: 1 }),
  h('rect', { x: 10, y: 30, width: 36, height: 2, rx: 1 }),
]);

const BlockLinkTypeIcon = () => h('svg', { viewBox: '0 0 80 48', fill: 'none', stroke: 'currentColor', strokeWidth: 2 }, [
  h('rect', { x: 6, y: 6, width: 68, height: 36, rx: 3 }),
  h('rect', { x: 14, y: 16, width: 40, height: 4, rx: 1 }),
  h('rect', { x: 14, y: 26, width: 52, height: 2, rx: 1 }),
  h('rect', { x: 14, y: 32, width: 30, height: 2, rx: 1 }),
]);

const CategoryLinkTypeIcon = () => h('svg', { viewBox: '0 0 80 48', fill: 'none', stroke: 'currentColor', strokeWidth: 2 }, [
  h('rect', { x: 6, y: 6, width: 68, height: 36, rx: 3 }),
  h('rect', { x: 16, y: 16, width: 12, height: 12, rx: 2 }),
  h('rect', { x: 34, y: 18, width: 30, height: 3, rx: 1 }),
  h('rect', { x: 34, y: 26, width: 22, height: 2, rx: 1 }),
]);

const FullHeightBackgroundLinkTypeIcon = () => h('svg', { viewBox: '0 0 80 48', fill: 'none', stroke: 'currentColor', strokeWidth: 2 }, [
  h('rect', { x: 6, y: 6, width: 68, height: 36, rx: 3, fill: 'currentColor', opacity: 0.15 }),
  h('rect', { x: 14, y: 30, width: 40, height: 4, rx: 1 }),
]);

const HeadingTypeIcon = () => h('svg', { viewBox: '0 0 80 48', fill: 'none', stroke: 'currentColor', strokeWidth: 2 }, [
  h('rect', { x: 10, y: 16, width: 44, height: 6, rx: 1 }),
  h('rect', { x: 10, y: 30, width: 60, height: 2, rx: 1 }),
]);

const DividerTypeIcon = () => h('svg', { viewBox: '0 0 80 48', fill: 'none', stroke: 'currentColor', strokeWidth: 2 }, [
  h('rect', { x: 10, y: 22, width: 60, height: 3, rx: 1.5 }),
]);

const linkStyleOptions = computed(() => [
  { value: 'link', label: $t('navigation.form.type_link'), icon: LinkTypeIcon },
  {
    value: 'block-link',
    label: $t('navigation.form.type_block_link'),
    description: $t('navigation.form.type_block_link_hint'),
    icon: BlockLinkTypeIcon,
  },
  { value: 'category-link', label: $t('navigation.form.type_category_link'), icon: CategoryLinkTypeIcon },
  { value: 'full-height-background-link', label: $t('navigation.form.type_full_height_background_link'), icon: FullHeightBackgroundLinkTypeIcon },
  { value: 'heading', label: $t('navigation.form.type_heading'), icon: HeadingTypeIcon },
  { value: 'divider', label: $t('navigation.form.type_divider'), icon: DividerTypeIcon },
]);

type Attributes = AdminNavigationExtraAttributes;

const linkType = computed<NonNullable<Attributes['type']>>({
  get: () => form.extra_attributes.type ?? 'link',
  set: (val) => {
    form.extra_attributes.type = val;
    if (val === 'full-height-background-link') {
      form.extra_attributes.image_render = 'card';
    }
  },
});

const isDivider = computed(() => linkType.value === 'divider');
const isHeading = computed(() => linkType.value === 'heading');
const isFullHeight = computed(() => linkType.value === 'full-height-background-link');
const isImageCard = computed(() => Boolean(form.extra_attributes.image) && imageRender.value === 'card');
const savedDescription = form.extra_attributes.description;
// A plain link's description shows only on phones; one already written stays editable.
const showsDescription = computed(() => !isFooter.value
  && (linkType.value !== 'link' || isImageCard.value || Boolean(savedDescription)));

/** Nothing to click on, or a category that may only head its links. */
const isUrlOptional = computed(() => isFooterRoot.value || isDivider.value || isHeading.value || linkType.value === 'category-link');

function submit(): void {
  // The column is NOT NULL; `#` is what the menu reads as "leads nowhere".
  if (isDivider.value || isHeading.value || (!form.url?.trim() && isUrlOptional.value && !isFooterRoot.value)) {
    form.url = '#';
  }
  emit('submit:form', form);
}

type Column = NonNullable<Attributes['column']>;
const columnOptions = ([1, 2, 3] as const).map((value): FormSegmentOption<Column> => ({ value, label: String(value) }));

const column = computed<Column>({
  get: () => Number(form.extra_attributes.column ?? 1) as Column,
  set: (val) => { form.extra_attributes.column = val; },
});

const badgeVariantOptions = computed<FormSegmentOption<NavBadgeVariant>[]>(() => [
  { value: 'rose', label: $t('navigation.form.badge_rose') },
  { value: 'emerald', label: $t('navigation.form.badge_emerald') },
  { value: 'amber', label: $t('navigation.form.badge_amber') },
  { value: 'sky', label: $t('navigation.form.badge_sky') },
  { value: 'zinc', label: $t('navigation.form.badge_zinc') },
]);

const badgeVariant = computed<NavBadgeVariant>({
  get: () => form.extra_attributes.badge_variant ?? 'rose',
  set: (val) => { form.extra_attributes.badge_variant = val; },
});

const imageRenderOptions = computed<FormSegmentOption<NonNullable<Attributes['image_render']>>[]>(() => [
  { value: 'card', label: $t('navigation.form.image_render_card') },
  { value: 'thumbnail', label: $t('navigation.form.image_render_thumbnail') },
]);

const imageRender = computed<NonNullable<Attributes['image_render']>>({
  get: () => form.extra_attributes.image_render ?? 'card',
  set: (val) => { form.extra_attributes.image_render = val; },
});

const imageHeight = computed<NonNullable<Attributes['image_height']>>({
  get: () => form.extra_attributes.image_height ?? 'short',
  set: (val) => { form.extra_attributes.image_height = val; },
});

const imageOverlay = computed<NonNullable<Attributes['image_overlay']>>({
  get: () => form.extra_attributes.image_overlay ?? 'medium',
  set: (val) => { form.extra_attributes.image_overlay = val; },
});

const imageBlur = computed<NonNullable<Attributes['image_blur']>>({
  get: () => Number(form.extra_attributes.image_blur ?? 0) as NonNullable<Attributes['image_blur']>,
  set: (val) => { form.extra_attributes.image_blur = val; },
});

const imageGradient = computed<NonNullable<Attributes['image_gradient']>>({
  get: () => form.extra_attributes.image_gradient ?? 'bottom',
  set: (val) => { form.extra_attributes.image_gradient = val; },
});

const parentOptions = computed(() => props.parentElements
  .filter(parent => parent.id !== form.id && (!form.lang || parent.lang === form.lang))
  .map(parent => ({ label: parent.name || `#${parent.id}`, value: parent.id })));

defineExpose({
  form,
});
</script>
