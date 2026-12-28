import { mount } from '@vue/test-utils';
import { describe, it, expect, beforeEach, afterEach, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import StudySetForm from '@/Components/AdminForms/StudySetForm.vue';
import { DynamicListInput } from '@/Components/ui/dynamic-list-input';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

interface StudySetFormVm {
  form: {
    name: { lt: string; en: string };
    description: { lt: string; en: string };
    tenant_id: number | null;
    courses: Array<{
      semester: string;
      credits: number;
      is_visible: boolean;
      [key: string]: unknown;
    }>;
    reviews: Array<{
      study_set_course_id: string;
      is_visible: boolean;
      [key: string]: unknown;
    }>;
  };
  activeLocale: 'lt' | 'en';
}

describe('StudySetForm.vue', () => {
  let wrapper: ReturnType<typeof mount>;

  const defaultStudySet = {
    name: { lt: 'Testinis komplektas', en: 'Test Set' },
    description: { lt: 'Aprašymas', en: 'Description' },
    order: 1,
    is_visible: true,
    tenant_id: 1,
    courses: [],
    reviews: [],
  };

  const tenants = [
    { id: 1, shortname: 'VU SA' },
    { id: 2, shortname: 'VU MIF' },
  ];

  const createWrapper = (props = {}) => {
    return mount(StudySetForm, {
      props: {
        studySet: defaultStudySet,
        tenants,
        ...props,
      },
      global: {
        stubs: {
          ...commonStubs,
          FormPage: {
            template:
              '<form @submit.prevent><slot /><slot name="aside" /><slot name="danger-zone" /></form>',
            props: ['title', 'locale', 'barTitle', 'activitySubject', 'timestamps'],
          },
          ConfirmDialog: {
            props: ['open'],
            template:
              '<div v-if="open"><button data-testid="confirm-delete" @click="$emit(\'confirm\')">Confirm</button></div>',
          },
          FormSection: {
            template: '<section><slot /></section>',
            props: ['title'],
          },
          FormFieldWrapper: {
            template: '<div><label>{{ label }}</label><slot /></div>',
            props: ['id', 'label', 'required', 'error'],
          },
          Textarea: {
            template:
              '<textarea data-testid="textarea" :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
            props: ['modelValue'],
          },
          Input: {
            template:
              '<input data-testid="input" :id="id" :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
            props: ['modelValue', 'type', 'min', 'step', 'id'],
          },
          Checkbox: {
            template:
              '<button type="button" role="checkbox" :aria-checked="modelValue" @click="$emit(\'update:modelValue\', !modelValue)"><slot /></button>',
            props: ['modelValue'],
          },
          Button: {
            template:
              '<button type="button" :disabled="disabled" @click="$emit(\'click\', $event)"><slot /></button>',
            props: ['variant', 'size', 'disabled'],
          },
          PlusIcon: { template: '<span class="icon-plus" />' },
          Trash2Icon: { template: '<span class="icon-trash" />' },
        },
      },
    });
  };

  beforeEach(() => {
    vi.clearAllMocks();
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  describe('rendering', () => {
    it('renders tenant select with options', () => {
      wrapper = createWrapper();
      const options = wrapper.findAll('option');
      expect(options.length).toBeGreaterThanOrEqual(2);
    });
  });

  describe('courses', () => {
    it('adds a course through the course list', async () => {
      wrapper = createWrapper();
      const vm = wrapper.vm as unknown as StudySetFormVm;

      await wrapper.get('[data-dynamic-list] button').trigger('click');

      expect(vm.form.courses).toHaveLength(1);
      expect(vm.form.courses[0].semester).toBe('autumn');
      expect(vm.form.courses[0].credits).toBe(5);
      expect(vm.form.courses[0].is_visible).toBe(true);
    });

    it('removes a course through the course card', async () => {
      const studySetWithCourse = {
        ...defaultStudySet,
        courses: [
          {
            id: 'course-1',
            _key: 'key-1',
            name: { lt: 'Kursas', en: 'Course' },
            semester: 'autumn',
            credits: 5,
            order: 0,
            is_visible: true,
          },
        ],
      };
      wrapper = createWrapper({ studySet: studySetWithCourse });
      const vm = wrapper.vm as unknown as StudySetFormVm;

      expect(vm.form.courses).toHaveLength(1);

      await wrapper.get('[data-dynamic-list-row] button[aria-label]').trigger('click');

      expect(vm.form.courses).toHaveLength(0);
    });
  });

  describe('reviews', () => {
    it('enables add review button when saved courses exist', () => {
      const studySetWithCourse = {
        ...defaultStudySet,
        courses: [
          {
            id: 'course-1',
            _key: 'key-1',
            name: { lt: 'Kursas', en: 'Course' },
            semester: 'autumn',
            credits: 5,
            order: 0,
            is_visible: true,
          },
        ],
      };
      wrapper = createWrapper({ studySet: studySetWithCourse });
      const buttons = wrapper
        .findAll('button')
        .filter((b) => b.text().includes('Pridėti atsiliepimą'));
      expect(buttons.length).toBe(1);
      expect(buttons[0]!.attributes('disabled')).toBeUndefined();
    });

    it('adds a review through the review list', async () => {
      const studySetWithCourse = {
        ...defaultStudySet,
        courses: [
          {
            id: 'course-1',
            _key: 'key-1',
            name: { lt: 'Kursas', en: 'Course' },
            semester: 'autumn',
            credits: 5,
            order: 0,
            is_visible: true,
          },
        ],
      };
      wrapper = createWrapper({ studySet: studySetWithCourse });
      const vm = wrapper.vm as unknown as StudySetFormVm;

      expect(vm.form.reviews).toHaveLength(0);

      await wrapper.findAll('[data-dynamic-list]')[1]!.get('button').trigger('click');

      expect(vm.form.reviews).toHaveLength(1);
      expect(vm.form.reviews[0].study_set_course_id).toBe('');
      expect(vm.form.reviews[0].is_visible).toBe(true);
    });

    it('removes a review through the review card', async () => {
      const studySetWithReview = {
        ...defaultStudySet,
        courses: [
          {
            id: 'course-1',
            _key: 'key-1',
            name: { lt: 'Kursas', en: 'Course' },
            semester: 'autumn',
            credits: 5,
            order: 0,
            is_visible: true,
          },
        ],
        reviews: [
          {
            id: 'review-1',
            _key: 'key-2',
            study_set_course_id: 'course-1',
            lecturer: { lt: 'Dėstytojas', en: 'Lecturer' },
            comment: { lt: 'Komentaras', en: 'Comment' },
            is_visible: true,
          },
        ],
      };
      wrapper = createWrapper({ studySet: studySetWithReview });
      const vm = wrapper.vm as unknown as StudySetFormVm;

      expect(vm.form.reviews).toHaveLength(1);

      await wrapper
        .findAll('[data-dynamic-list]')[1]!
        .get('[data-dynamic-list-row] button[aria-label]')
        .trigger('click');

      expect(vm.form.reviews).toHaveLength(0);
    });
  });

  describe('locale', () => {
    it('binds translatable fields to the form-level locale', async () => {
      wrapper = createWrapper();
      const vm = wrapper.vm as unknown as StudySetFormVm;

      vm.activeLocale = 'en';
      await nextTick();
      await wrapper.find('#name').setValue('Renamed set');

      expect(vm.form.name).toEqual({ lt: 'Testinis komplektas', en: 'Renamed set' });
    });

    it('fills null translatable columns so both locales can be edited', () => {
      wrapper = createWrapper({ studySet: { ...defaultStudySet, description: null } });
      const vm = wrapper.vm as unknown as StudySetFormVm;

      expect(vm.form.description).toEqual({ lt: '', en: '' });
    });
  });

  describe('tenant select', () => {
    it('binds tenant_id to select element and updates on change', async () => {
      wrapper = createWrapper();
      const vm = wrapper.vm as unknown as StudySetFormVm;
      const select = wrapper.find('select#tenant_id');

      expect(select.exists()).toBe(true);
      expect(select.element.value).toBe('1');
      expect(vm.form.tenant_id).toBe(1);

      await select.setValue('2');
      expect(vm.form.tenant_id).toBe(2);
    });

    it('handles null tenant_id', () => {
      wrapper = createWrapper({ studySet: { ...defaultStudySet, tenant_id: null } });
      const vm = wrapper.vm as unknown as StudySetFormVm;
      const select = wrapper.find('select#tenant_id');

      expect(select.exists()).toBe(true);
      expect(select.element.value).toBe('');
      expect(vm.form.tenant_id).toBeNull();
    });
  });

  describe('danger zone', () => {
    it('shows danger zone when editing and enableDelete is true', () => {
      wrapper = createWrapper({
        studySet: { ...defaultStudySet, id: '1' },
        enableDelete: true,
      });

      const dangerButton = wrapper
        .findAll('button')
        .find((b) => b.text() === 'entity_actions.delete:studySet');
      expect(dangerButton).toBeDefined();
    });

    it('emits delete event when confirmed in dialog', async () => {
      wrapper = createWrapper({
        studySet: { ...defaultStudySet, id: '1' },
        enableDelete: true,
      });

      const deleteBtn = wrapper.find('[data-slot="form-danger-zone"] button');
      expect(deleteBtn.exists()).toBe(true);
      await deleteBtn.trigger('click');

      const confirmBtn = wrapper.find('[data-testid="confirm-delete"]');
      expect(confirmBtn.exists()).toBe(true);
      await confirmBtn.trigger('click');

      expect(wrapper.emitted('delete')).toHaveLength(1);
    });
  });
  it('submits course order by position and retains saved course and review IDs', async () => {
    wrapper = createWrapper({
      studySet: {
        ...defaultStudySet,
        courses: ['first', 'second'].map((id, order) => ({
          id,
          _key: `key-${id}`,
          name: { lt: id, en: id },
          semester: 'autumn',
          credits: 5,
          order,
          is_visible: true,
        })),
        reviews: [
          {
            id: 'review',
            study_set_course_id: 'first',
            lecturer: { lt: 'Dėstytojas', en: 'Lecturer' },
            comment: { lt: 'Komentaras', en: 'Comment' },
            is_visible: true,
          },
        ],
      },
    });
    const courseList = wrapper.findAllComponents(DynamicListInput)[0]!;
    const vm = wrapper.vm as unknown as StudySetFormVm;
    courseList.vm.$emit('update:modelValue', [...vm.form.courses].reverse());
    await nextTick();

    expect(vm.form.courses.map((course) => course._key)).toEqual(['key-second', 'key-first']);
    const transform = (vm.form as unknown as { transform: ReturnType<typeof vi.fn> }).transform.mock
      .calls[0]![0];
    const payload = transform(vm.form);
    expect(payload.courses).toMatchObject([
      { id: 'second', order: 0 },
      { id: 'first', order: 1 },
    ]);
    expect(payload.reviews).toMatchObject([{ id: 'review', study_set_course_id: 'first' }]);
  });

  it('explains the save-first workflow and hides adding reviews without saved courses', () => {
    wrapper = createWrapper();
    expect(wrapper.text()).toContain('Pirmiausia išsaugok dalykus.');
    expect(
      wrapper.findAll('button').some((button) => button.text().includes('Pridėti atsiliepimą')),
    ).toBe(false);
  });

  it('preserves saved reviews and removes them when their course is removed', async () => {
    wrapper = createWrapper({
      studySet: {
        ...defaultStudySet,
        courses: [
          {
            id: 'course-1',
            name: { lt: 'Dalykas', en: 'Course' },
            semester: 'autumn',
            credits: 5,
            order: 0,
            is_visible: true,
          },
        ],
        reviews: [
          {
            id: 'review-1',
            study_set_course_id: 'course-1',
            lecturer: { lt: 'Dėstytojas', en: 'Lecturer' },
            comment: { lt: 'Komentaras', en: 'Comment' },
            is_visible: true,
          },
        ],
      },
    });
    const vm = wrapper.vm as unknown as StudySetFormVm;
    expect(vm.form.reviews).toHaveLength(1);
    expect(wrapper.text()).not.toContain('Pirmiausia išsaugok dalykus.');
    await wrapper.get('[data-dynamic-list-row] button[aria-label]').trigger('click');
    expect(vm.form.reviews).toHaveLength(0);
  });
});
