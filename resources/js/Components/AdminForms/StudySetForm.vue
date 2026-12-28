<template>
  <FormPage
    :title="
      getTranslatedValue(form.name) || (isCreate ? entityText('new', 'studySet') : $t('Komplektas'))
    "
    :bar-title="
      isCreate
        ? entityText('new', 'studySet')
        : getTranslatedValue(studySet.name, undefined, $t('Komplektas'))
    "
    :entity-type="ModelEnum.STUDY_SET"
    required-note
    :back-href="route('studySets.index')"
    :back-label="$t('Individualių studijų komplektai')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="isCreate ? 'create' : 'edit'"
    :locale="activeLocale"
    :available-locales="['lt', 'en']"
    :missing-locale-counts
    :created-at="!isCreate ? props.studySet.created_at : undefined"
    :updated-at="!isCreate ? props.studySet.updated_at : undefined"
    :activity-subject="
      !isCreate && props.studySet.id
        ? { type: 'study_set', id: String(props.studySet.id) }
        : undefined
    "
    @update:locale="activeLocale = $event"
    @submit="$emit('submit:form', form)"
  >
    <template v-if="!isCreate" #title-status>
      <StatusBadge
        :status="studySet.is_visible ? bannerStatuses.active : bannerStatuses.inactive"
      />
    </template>

    <div class="space-y-4">
      <FormFieldWrapper
        id="name"
        :label="$t('forms.fields.title')"
        required
        :error="form.errors[`name.${activeLocale}`]"
      >
        <Input
          id="name"
          v-model="form.name[activeLocale]"
          :placeholder="FIELD_EXAMPLES.studySet[activeLocale]"
        />
      </FormFieldWrapper>

      <FormFieldWrapper
        id="description"
        :label="$t('forms.fields.description')"
        :error="form.errors[`description.${activeLocale}`]"
      >
        <Textarea id="description" v-model="form.description[activeLocale]" />
      </FormFieldWrapper>
    </div>

    <FormSection :title="$t('Dalykai')" :badge="String(form.courses.length)">
      <DynamicListInput
        v-model="courses"
        :item-key="(course) => course._key"
        :create-item="newCourse"
        :empty-text="entityText('empty', 'studySetCourse')"
        :add-first-text="entityText('add', 'studySetCourse')"
        :add-text="entityText('add', 'studySetCourse')"
        allow-empty
      >
        <template #item="{ item: course, index }">
          <div class="space-y-4">
            <FormFieldWrapper
              :id="`course-name-${index}`"
              :label="$t('forms.fields.title')"
              required
              :error="form.errors[`courses.${index}.name.${activeLocale}`]"
            >
              <Input
                :id="`course-name-${index}`"
                v-model="course.name[activeLocale]"
                :placeholder="FIELD_EXAMPLES.course[activeLocale]"
              />
            </FormFieldWrapper>

            <div class="grid grid-cols-2 gap-4 sm:grid-cols-[minmax(0,1fr)_6.5rem]">
              <FormFieldWrapper
                :id="`course-semester-${index}`"
                class="col-span-2 sm:col-span-1"
                :label="$t('Semestras')"
              >
                <FormSegmentedControl
                  :id="`course-semester-${index}`"
                  v-model="course.semester"
                  :options="semesterOptions"
                  :label="$t('Semestras')"
                />
              </FormFieldWrapper>

              <FormFieldWrapper :id="`course-credits-${index}`" :label="$t('Kreditai')">
                <Input
                  :id="`course-credits-${index}`"
                  v-model.number="course.credits"
                  type="number"
                  min="1"
                  step="1"
                />
              </FormFieldWrapper>
            </div>

            <FormCheckboxRow
              v-model="course.is_visible"
              class="w-fit border-0 p-0 hover:bg-transparent pointer-coarse:py-3"
              :label="$t('Matomas')"
            />
          </div>
        </template>
      </DynamicListInput>
    </FormSection>

    <FormSection :title="$t('Dėstytojų atsiliepimai')" :badge="String(form.reviews.length)">
      <DynamicListInput
        v-if="savedCourses.length"
        v-model="form.reviews"
        :item-key="(review) => review._key"
        :create-item="newReview"
        :empty-text="$t('forms.study_set.no_reviews')"
        :add-first-text="$t('Pridėti atsiliepimą')"
        :add-text="$t('Pridėti atsiliepimą')"
        :sortable="false"
        allow-empty
      >
        <template #item="{ item: review, index }">
          <div class="space-y-4">
            <FormFieldWrapper
              :id="`review-course-${index}`"
              :label="$t('Dalykas')"
              required
              :error="form.errors[`reviews.${index}.study_set_course_id`]"
            >
              <NativeSelect
                :id="`review-course-${index}`"
                v-model="review.study_set_course_id"
                :options="
                  savedCourses.map((course) => ({
                    value: course.id!,
                    label: getCourseName(course),
                  }))
                "
                :placeholder="entityText('choose', 'studySetCourse')"
              />
            </FormFieldWrapper>

            <FormFieldWrapper
              :id="`review-lecturer-${index}`"
              :label="$t('Dėstytojas')"
              required
              :error="form.errors[`reviews.${index}.lecturer.${activeLocale}`]"
            >
              <Input :id="`review-lecturer-${index}`" v-model="review.lecturer[activeLocale]" />
            </FormFieldWrapper>

            <FormFieldWrapper :id="`review-comment-${index}`" :label="$t('Komentaras')">
              <Textarea :id="`review-comment-${index}`" v-model="review.comment[activeLocale]" />
            </FormFieldWrapper>

            <FormCheckboxRow
              v-model="review.is_visible"
              class="w-fit border-0 p-0 hover:bg-transparent pointer-coarse:py-3"
              :label="$t('Matomas')"
            />
          </div>
        </template>
      </DynamicListInput>
      <p v-else class="text-sm text-muted-foreground">
        {{ $t('Pirmiausia išsaugok dalykus. Atsiliepimus galėsi pridėti redaguodamas rinkinį.') }}
      </p>
    </FormSection>

    <template #aside>
      <FormPanel :title="$t('Nustatymai')" :icon="SlidersHorizontal">
        <FormCheckboxRow
          v-model="form.is_visible"
          class="-mx-4 -mt-4"
          :label="$t('Matomas')"
          :hint="$t('Ar šis komplektas rodomas viešai studentams.')"
        />

        <TenantSelectField
          id="tenant_id"
          v-model="form.tenant_id"
          :tenants
          required
          :error="form.errors.tenant_id"
        />

        <FormFieldWrapper id="order" :label="$t('Eilės nr.')" :error="form.errors.order">
          <Input id="order" v-model.number="form.order" type="number" min="0" />
        </FormFieldWrapper>
      </FormPanel>
    </template>

    <template v-if="enableDelete && !isCreate" #danger-zone>
      <FormDangerZone
        entity="studySet"
        :name="getTranslatedValue(form.name)"
        @confirm="$emit('delete')"
      />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { SlidersHorizontal } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormDangerZone } from '@/Components/Patterns';
import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import FormSection from '@/Components/Patterns/FormSection.vue';
import FormSegmentedControl, {
  type FormSegmentOption,
} from '@/Components/Patterns/FormSegmentedControl.vue';
import StatusBadge from '@/Components/Patterns/StatusBadge.vue';
import { DynamicListInput } from '@/Components/ui/dynamic-list-input';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { FIELD_EXAMPLES } from '@/Constants/I18n/Placeholders';
import { bannerStatuses } from '@/Constants/statusIcons';
import { ModelEnum } from '@/Types/enums';
import { entityText } from '@/Utils/entityText';

import FormFieldWrapper from './FormFieldWrapper.vue';
import TenantSelectField from './TenantSelectField.vue';

interface CourseForm {
  id?: string;
  _key: string;
  name: { lt: string; en: string };
  semester: string;
  credits: number;
  order: number;
  is_visible: boolean;
}

interface ReviewForm {
  id?: string;
  _key: string;
  study_set_course_id: string;
  lecturer: { lt: string; en: string };
  comment: { lt: string; en: string };
  is_visible: boolean;
}

interface StudySetFormData {
  id?: string | number;
  name: { lt: string; en: string };
  description: { lt: string; en: string };
  order: number;
  is_visible: boolean;
  tenant_id: number | null;
  courses: CourseForm[];
  reviews: ReviewForm[];
  created_at?: string;
  updated_at?: string;
}

const props = defineProps<{
  studySet: StudySetFormData;
  tenants: Array<{ id: number; shortname: string }>;
  rememberKey?: string;
  enableDelete?: boolean;
}>();

defineEmits<{
  (event: 'submit:form', form: unknown): void;
  (event: 'delete'): void;
}>();

const isCreate = computed(() => props.rememberKey === 'CreateStudySet' || !props.studySet.id);
const activeLocale = ref<'lt' | 'en'>('lt');

const fieldIds = computed(() => ({
  'name.lt': 'name',
  'name.en': 'name',
  'description.lt': 'description',
  'description.en': 'description',
  tenant_id: 'tenant_id',
  order: 'order',
  ...Object.fromEntries(
    (['lt', 'en'] as const).flatMap((locale) => [
      ...form.courses.map((_, index) => [
        `courses.${index}.name.${locale}`,
        `course-name-${index}`,
      ]),
      ...form.reviews.map((_, index) => [
        `reviews.${index}.lecturer.${locale}`,
        `review-lecturer-${index}`,
      ]),
    ]),
  ),
  ...Object.fromEntries(
    form.reviews.map((_, index) => [
      `reviews.${index}.study_set_course_id`,
      `review-course-${index}`,
    ]),
  ),
}));

let keyCounter = 0;
const generateKey = () => `item-${++keyCounter}`;

/** Nullable translatable columns arrive as `null`; the fields bind `.lt` / `.en` directly. */
const asTranslations = (value: unknown): { lt: string; en: string } => ({
  lt: '',
  en: '',
  ...(value && typeof value === 'object' ? value : {}),
});

const initialData: StudySetFormData = {
  ...props.studySet,
  name: asTranslations(props.studySet.name),
  description: asTranslations(props.studySet.description),
  courses: (props.studySet.courses || []).map((c) => ({
    ...c,
    name: asTranslations(c.name),
    _key: c._key || c.id || generateKey(),
  })),
  reviews: (props.studySet.reviews || []).map((r) => ({
    ...r,
    lecturer: asTranslations(r.lecturer),
    comment: asTranslations(r.comment),
    _key: r._key || r.id || generateKey(),
  })),
};

const form = props.rememberKey ? useForm(props.rememberKey, initialData) : useForm(initialData);

const missingLocaleCounts = computed(() => {
  const required = [
    form.name,
    ...form.courses.map((course) => course.name),
    ...form.reviews.map((review) => review.lecturer),
  ];

  return {
    lt: required.filter((value) => !value?.lt).length,
    en: required.filter((value) => !value?.en).length,
  };
});

const semesterOptions = computed<FormSegmentOption<string>[]>(() => [
  { value: 'autumn', label: $t('Rudens') },
  { value: 'spring', label: $t('Pavasario') },
]);

const savedCourses = computed(() => form.courses.filter((c) => c.id));

const getCourseName = (course: CourseForm) => getTranslatedValue(course.name, undefined, '—');

const courses = computed({
  get: () => form.courses,
  set: (items: CourseForm[]) => {
    const ids = new Set(items.map((course) => course.id).filter(Boolean));
    form.reviews = form.reviews.filter(
      (review) => !review.study_set_course_id || ids.has(review.study_set_course_id),
    );
    form.courses = items;
  },
});

form.transform((data) => ({
  ...data,
  courses: data.courses.map(({ _key, ...course }, order) => ({ ...course, order })),
  reviews: data.reviews.map(({ _key, ...review }) => review),
}));

const newCourse = (): CourseForm => ({
  _key: generateKey(),
  name: { lt: '', en: '' },
  semester: 'autumn',
  credits: 5,
  order: form.courses.length,
  is_visible: true,
});

const newReview = (): ReviewForm => ({
  _key: generateKey(),
  study_set_course_id: '',
  lecturer: { lt: '', en: '' },
  comment: { lt: '', en: '' },
  is_visible: true,
});
</script>
