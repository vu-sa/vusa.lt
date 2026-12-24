<template>
  <FormPage
    :title="isCreate ? $t('navigation.form.new_link') : (form.name || form.url || $t('navigation.form.edit_link'))"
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
    @submit="emit('submit:form', form)"
  >
    <template v-if="!isCreate" #title-status>
      <StatusBadge :status="form.is_active ? bannerStatuses.active : bannerStatuses.inactive" />
    </template>

    <template v-if="!isCreate" #header-actions>
      <slot name="aside-header" />
    </template>

    <!-- §1 Basics -->
    <div class="space-y-4">
      <FormFieldWrapper id="name" :label="$t('navigation.form.name')" :required="!isNameless" :error="form.errors.name">
        <Input id="name" v-model="form.name" type="text" :disabled="isNameless" />
      </FormFieldWrapper>

      <template v-if="!isNameless">
        <LinkTargetField :topic-options @select="url => form.url = url" />

        <FormFieldWrapper id="url" :label="$t('navigation.form.url')" :required="!isFooterRoot" :error="form.errors.url"
          :hint="isFooterRoot ? $t('navigation.form.footer_category_url_hint') : $t('navigation.form.link_target_manual')">
          <div class="flex gap-1.5">
            <Input id="url" v-model="form.url" type="text" />
            <Button v-if="openableUrl" variant="outline" size="icon" as="a" :href="openableUrl" target="_blank" rel="noopener noreferrer" :aria-label="$t('Atidaryti')" class="size-11 shrink-0">
              <ExternalLink class="size-4" />
            </Button>
          </div>
        </FormFieldWrapper>
      </template>
    </div>

    <!-- §2 Image (collapsible, auto-open when an image is already set) — not supported on
         footer links, which are text-only by design (see AGENTS.md) -->
    <FormSection v-if="!isNameless && !isFooter" :title="$t('navigation.form.section_image')">
      <Collapsible v-model:open="imageSectionOpen" class="w-full">
        <CollapsibleTrigger as-child>
          <Button variant="ghost" class="h-auto w-full justify-between p-0 hover:bg-transparent">
            <span class="text-sm text-muted-foreground">
              {{ imageSectionOpen ? $t('navigation.form.hide_image') : $t('navigation.form.show_image') }}
            </span>
            <ChevronDown class="size-4 shrink-0 text-muted-foreground transition-transform duration-200" :class="{ 'rotate-180': imageSectionOpen }" />
          </Button>
        </CollapsibleTrigger>
        <CollapsibleContent class="space-y-4 pt-4">
          <FormFieldWrapper id="image" :label="$t('navigation.form.image')">
            <div class="flex items-start gap-4">
              <img v-if="form.extra_attributes.image" class="size-24 shrink-0 object-cover" :src="form.extra_attributes.image" alt="">
              <div class="flex flex-col gap-2">
                <ButtonGroup>
                  <TiptapImageButton as-child @submit="form.extra_attributes.image = $event">
                    <Button variant="outline" size="sm" type="button">
                      {{ $t('navigation.form.image_upload') }}
                    </Button>
                  </TiptapImageButton>
                  <Button v-if="form.extra_attributes.image" variant="destructive" size="sm" type="button"
                    @click="form.extra_attributes.image = null">
                    {{ $t('navigation.form.image_remove') }}
                  </Button>
                </ButtonGroup>

                <FocalPointPicker v-if="form.extra_attributes.image" v-model="focalPoint"
                  :image-url="form.extra_attributes.image" />
              </div>
            </div>
          </FormFieldWrapper>

          <template v-if="form.extra_attributes.image">
            <!-- Card copy. Only an image card shows these — a thumbnail link has no room for an
                 eyebrow or a call to action, and a link with no image has no card at all. -->
            <template v-if="imageRender === 'card'">
              <FormFieldWrapper id="eyebrow" :label="$t('navigation.form.eyebrow')" :hint="$t('navigation.form.eyebrow_hint')">
                <Input id="eyebrow" v-model="form.extra_attributes.eyebrow" type="text" />
              </FormFieldWrapper>

              <FormFieldWrapper id="cta" :label="$t('navigation.form.cta')" :hint="$t('navigation.form.cta_hint')">
                <Input id="cta" v-model="form.extra_attributes.cta" type="text" />
              </FormFieldWrapper>

              <FormFieldWrapper id="image_height" :label="$t('navigation.form.image_height')" :hint="$t('navigation.form.image_height_hint')">
                <FormSegmentedControl
                  v-model="imageHeight"
                  :options="imageHeightOptions"
                  :label="$t('navigation.form.image_height')"
                />
              </FormFieldWrapper>
            </template>

            <FormFieldWrapper id="image_render" :label="$t('navigation.form.image_render')">
              <FormSegmentedControl
                v-model="imageRender"
                :options="imageRenderOptions"
                :label="$t('navigation.form.image_render')"
              />
            </FormFieldWrapper>

            <FormFieldWrapper id="image_overlay" :label="$t('navigation.form.image_overlay')">
              <FormSegmentedControl
                v-model="imageOverlay"
                :options="imageOverlayOptions"
                :label="$t('navigation.form.image_overlay')"
                stack-when-narrow
              />
            </FormFieldWrapper>

            <FormFieldWrapper id="image_blur" :label="$t('navigation.form.image_blur')">
              <FormSegmentedControl
                v-model="imageBlur"
                :options="imageBlurOptions"
                :label="$t('navigation.form.image_blur')"
              />
            </FormFieldWrapper>

            <FormFieldWrapper id="image_gradient" :label="$t('navigation.form.image_gradient')">
              <FormSegmentedControl
                v-model="imageGradient"
                :options="imageGradientOptions"
                :label="$t('navigation.form.image_gradient')"
              />
            </FormFieldWrapper>
          </template>
        </CollapsibleContent>
      </Collapsible>
    </FormSection>

    <template #aside>
      <!-- §3 Appearance — footer links have exactly one look, so there is nothing to pick -->
      <FormPanel v-if="!isDivider && !isFooter" :title="$t('navigation.form.section_appearance')" :icon="Palette">
        <FormFieldWrapper id="type" :label="$t('navigation.form.type')" required>
          <VisualOptionSelect v-model="linkType" :options="linkStyleOptions" :columns="3" icon-class="h-8 w-14" />
        </FormFieldWrapper>

        <template v-if="!isHeading">
          <FormFieldWrapper id="icon" :label="$t('navigation.form.icon')">
            <FluentIconSelect :icon="form.extra_attributes.icon ?? null"
              @update:icon="(value) => form.extra_attributes.icon = value" />
          </FormFieldWrapper>

          <FormFieldWrapper id="description" :label="$t('navigation.form.description')">
            <Textarea id="description" v-model="form.extra_attributes.description" />
          </FormFieldWrapper>

          <div class="grid gap-3 grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))]">
            <FormFieldWrapper id="small_text" :label="$t('navigation.form.small_text')">
              <Input id="small_text" v-model="form.extra_attributes.small_text" type="text" />
            </FormFieldWrapper>
            <FormFieldWrapper id="badge_variant" :label="$t('navigation.form.badge_variant')">
              <FormSegmentedControl
                v-model="badgeVariant"
                :options="badgeVariantSegmentOptions"
                :label="$t('navigation.form.badge_variant')"
                stack-when-narrow
                class="[&>button>span:empty]:hidden"
              >
                <template #option="{ option }">
                  <Badge :variant="option.value" size="tiny">
                    {{ form.extra_attributes.small_text || option.value }}
                  </Badge>
                </template>
              </FormSegmentedControl>
            </FormFieldWrapper>
          </div>
        </template>
      </FormPanel>

      <!-- §4 Advanced (collapsible, closed by default) -->
      <FormPanel :title="$t('navigation.form.section_advanced')" :icon="SlidersHorizontal">
        <Collapsible v-model:open="advancedOpen" class="w-full">
          <CollapsibleTrigger as-child>
            <Button variant="ghost" class="h-auto w-full justify-between p-0 hover:bg-transparent">
              <span class="text-sm text-muted-foreground">
                {{ advancedOpen ? $t('navigation.form.hide_advanced') : $t('navigation.form.show_advanced') }}
              </span>
              <ChevronDown class="size-4 shrink-0 text-muted-foreground transition-transform duration-200" :class="{ 'rotate-180': advancedOpen }" />
            </Button>
          </CollapsibleTrigger>
          <CollapsibleContent class="space-y-4 pt-4">
            <FormCheckboxRow
              v-model="form.is_active"
              :label="$t('navigation.form.is_active')"
            />

            <FormCheckboxRow
              v-if="!isNameless && !isFooter"
              v-model="form.extra_attributes.featured"
              :label="$t('navigation.form.featured')"
            />

            <FormCheckboxRow
              v-if="!isNameless && !isFooterRoot"
              v-model="form.extra_attributes.new_tab"
              :label="$t('navigation.form.new_tab')"
            />

            <!-- Column/col-span pick a header link's spot inside its dropdown; a footer column
                 IS a root, so neither concept applies there (see FooterNavigationManager.vue). -->
            <div v-if="!isFooter" class="grid gap-3 grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))]">
              <FormFieldWrapper id="column" :label="$t('navigation.form.column')">
                <FormSegmentedControl
                  :model-value="form.extra_attributes.column ?? 1"
                  :options="columnOptions"
                  :label="$t('navigation.form.column')"
                  test-id-prefix="navigation-column"
                  @update:model-value="val => form.extra_attributes.column = Number(val)"
                />
              </FormFieldWrapper>

              <FormFieldWrapper v-if="!isNameless" id="col_span" :label="$t('navigation.form.col_span')">
                <FormSegmentedControl
                  :model-value="form.extra_attributes.col_span ?? 1"
                  :options="columnOptions"
                  :label="$t('navigation.form.col_span')"
                  test-id-prefix="navigation-col-span"
                  @update:model-value="val => form.extra_attributes.col_span = Number(val)"
                />
              </FormFieldWrapper>
            </div>

            <!-- A footer column is itself a root — it has no parent to reassign. -->
            <FormFieldWrapper v-if="!isFooterRoot" id="parent_id" :label="$t('navigation.form.parent')">
              <SingleSelect
                v-model="selectedParent"
                :options="parentOptions"
                label-field="label"
                value-field="value"
              />
            </FormFieldWrapper>
          </CollapsibleContent>
        </Collapsible>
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
import { computed, h, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ChevronDown, ExternalLink, Palette, SlidersHorizontal } from '@lucide/vue';

import FluentIconSelect from '@/Components/AdminForms/FluentIconSelect.vue';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import LinkTargetField, { type LinkTargetTopicOption } from '@/Components/AdminForms/LinkTargetField.vue';
import VisualOptionSelect from '@/Components/AdminForms/VisualOptionSelect.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormDangerZone } from '@/Components/Patterns';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import FormSection from '@/Components/Patterns/FormSection.vue';
import FormSegmentedControl, { type FormSegmentOption } from '@/Components/Patterns/FormSegmentedControl.vue';
import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import StatusBadge from '@/Components/Patterns/StatusBadge.vue';
import TiptapImageButton from '@/Components/TipTap/TiptapImageButton.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { ButtonGroup } from '@/Components/ui/button-group';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import { Input } from '@/Components/ui/input';
import { SingleSelect } from '@/Components/ui/single-select';
import { Textarea } from '@/Components/ui/textarea';
import FocalPointPicker from '@/Components/ui/upload/FocalPointPicker.vue';
import { bannerStatuses } from '@/Constants/statusIcons';
import { safeHref } from '@/Utils/safeHref';

const props = withDefaults(defineProps<{
  navigation: App.Entities.Navigation;
  parentElements: App.Entities.Navigation[];
  topicOptions?: LinkTargetTopicOption[];
  rememberKey?: 'CreateNavigation';
  enableDelete?: boolean;
}>(), {
  topicOptions: () => [],
  rememberKey: undefined,
});

const emit = defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const form = props.rememberKey
  ? useForm(props.rememberKey, props.navigation)
  : useForm(props.navigation);

if (!form.extra_attributes) {
  form.extra_attributes = {};
}

const isCreate = computed(() => !form.id);

const fieldIds = ['name', 'url', 'parent_id', 'is_active'];

const barTitle = computed(() =>
  isCreate.value ? $t('navigation.form.new_link') : (props.navigation.name?.trim() || props.navigation.url?.trim() || $t('navigation.form.edit_link')));

// Footer links only ever take two fixed shapes — see NavigationRequest, which is the
// authoritative source for this. Forced here too so the rest of the form (icons, type
// name in the type picker it never renders, etc.) never observes a stale/mismatched type.
const isFooter = computed(() => form.extra_attributes.location === 'footer');
const openableUrl = computed(() => safeHref(form.url));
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
  { value: 'link', label: $t('navigation.form.type_link'), icon: LinkTypeIcon, disabled: false },
  {
    value: 'block-link',
    label: $t('navigation.form.type_block_link'),
    description: $t('navigation.form.type_block_link_hint'),
    icon: BlockLinkTypeIcon,
    disabled: false,
  },
  { value: 'category-link', label: $t('navigation.form.type_category_link'), icon: CategoryLinkTypeIcon, disabled: false },
  {
    value: 'full-height-background-link',
    label: $t('navigation.form.type_full_height_background_link'),
    description: !form.extra_attributes?.image ? $t('navigation.form.type_full_height_background_link_hint') : undefined,
    icon: FullHeightBackgroundLinkTypeIcon,
    disabled: !form.extra_attributes?.image,
  },
  { value: 'heading', label: $t('navigation.form.type_heading'), icon: HeadingTypeIcon, disabled: false },
  { value: 'divider', label: $t('navigation.form.type_divider'), icon: DividerTypeIcon, disabled: false },
]);

const linkType = computed({
  get: () => form.extra_attributes.type ?? 'link',
  set: (val: string) => { form.extra_attributes.type = val; },
});

const isDivider = computed(() => linkType.value === 'divider');
const isHeading = computed(() => linkType.value === 'heading');
const isNameless = computed(() => isDivider.value || isHeading.value);

const columnOptions: FormSegmentOption<number>[] = [
  { value: 1, label: '1' },
  { value: 2, label: '2' },
  { value: 3, label: '3' },
];

const badgeVariantOptions = ['default', 'secondary', 'outline', 'destructive'] as const;
type BadgeVariantOption = (typeof badgeVariantOptions)[number];

const badgeVariantSegmentOptions: FormSegmentOption<BadgeVariantOption>[] = badgeVariantOptions.map(variant => ({
  value: variant,
  label: '',
  // Neutral, so each badge stays readable on the chosen tile.
  activeClass: 'border-foreground/25 bg-foreground/[0.12] text-foreground',
}));

const badgeVariant = computed<BadgeVariantOption>({
  get: () => {
    const raw = form.extra_attributes.badge_variant;
    return badgeVariantOptions.includes(raw as BadgeVariantOption) ? (raw as BadgeVariantOption) : 'default';
  },
  set: (val: BadgeVariantOption) => { form.extra_attributes.badge_variant = val; },
});

const imageHeightOptions = computed<FormSegmentOption<string>[]>(() => [
  { value: 'short', label: $t('navigation.form.image_height_short') },
  { value: 'tall', label: $t('navigation.form.image_height_tall') },
]);

const imageRenderOptions = computed<FormSegmentOption<string>[]>(() => [
  { value: 'card', label: $t('navigation.form.image_render_card') },
  { value: 'thumbnail', label: $t('navigation.form.image_render_thumbnail') },
]);

const imageOverlayOptions = computed<FormSegmentOption<string>[]>(() => [
  { value: 'none', label: $t('navigation.form.image_overlay_none') },
  { value: 'light', label: $t('navigation.form.image_overlay_light') },
  { value: 'medium', label: $t('navigation.form.image_overlay_medium') },
  { value: 'heavy', label: $t('navigation.form.image_overlay_heavy') },
]);

const imageBlurOptions: FormSegmentOption<number>[] = [
  { value: 0, label: '0px' },
  { value: 2, label: '2px' },
  { value: 4, label: '4px' },
  { value: 8, label: '8px' },
];

const imageGradientOptions = computed<FormSegmentOption<string>[]>(() => [
  { value: 'none', label: $t('navigation.form.image_gradient_none') },
  { value: 'bottom', label: $t('navigation.form.image_gradient_bottom') },
  { value: 'full', label: $t('navigation.form.image_gradient_full') },
]);

const imageSectionOpen = ref(Boolean(form.extra_attributes?.image));
const advancedOpen = ref(false);

const focalPoint = computed({
  get: () => {
    const raw = form.extra_attributes.image_focal;
    if (!raw) return { x: 50, y: 50 };
    const [x, y] = String(raw).split(' ').map(s => parseFloat(s));
    return { x: Number.isFinite(x) ? x : 50, y: Number.isFinite(y) ? y : 50 };
  },
  set: (pt: { x: number; y: number }) => {
    form.extra_attributes.image_focal = `${Math.round(pt.x)}% ${Math.round(pt.y)}%`;
  },
});

const imageRender = computed({
  get: () => form.extra_attributes.image_render ?? 'card',
  set: (val: string) => { form.extra_attributes.image_render = val; },
});

const imageHeight = computed({
  get: () => form.extra_attributes.image_height ?? 'short',
  set: (val: string) => { form.extra_attributes.image_height = val; },
});

const imageOverlay = computed({
  get: () => form.extra_attributes.image_overlay ?? 'medium',
  set: (val: string) => { form.extra_attributes.image_overlay = val; },
});

const imageBlur = computed<number>({
  get: () => Number(form.extra_attributes.image_blur ?? 0),
  set: (val: number) => { form.extra_attributes.image_blur = val; },
});

const imageGradient = computed({
  get: () => form.extra_attributes.image_gradient ?? 'bottom',
  set: (val: string) => { form.extra_attributes.image_gradient = val; },
});

const parentOptions = computed(() => {
  return props.parentElements
    .filter(p => p.id !== form.id)
    .map(p => ({ label: p.name || `#${p.id}`, value: p.id }));
});

const selectedParent = computed({
  get: () => {
    const parent = props.parentElements.find(p => p.id === form.parent_id);
    return parent ? { label: parent.name || `#${parent.id}`, value: parent.id } : null;
  },
  set: (val: { label: string; value: number } | null) => {
    form.parent_id = val?.value ?? 0;
  },
});

defineExpose({
  form,
});
</script>
