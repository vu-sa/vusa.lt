import preview from '#storybook/preview';
import { tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm, submitForm } from '@/mocks/formStory';

import StudySetForm from './StudySetForm.vue';

/** Set of optional courses with student reviews, all edited together. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Studies/Study set form',
  component: StudySetForm,
  globals: { surface: 'admin' },
  args: {
    studySet: {
      id: 'set-1',
      name: text('Duomenų mokslas', 'Data science'),
      description: text('Dalykai norintiems dirbti su duomenimis.'),
      order: 1,
      is_visible: true,
      tenant_id: 3,
      courses: [
        {
          id: 'course-1',
          _key: 'course-1',
          name: text('Statistika', 'Statistics'),
          semester: 'autumn',
          credits: 5,
          order: 0,
          is_visible: true,
        },
        {
          id: 'course-2',
          _key: 'course-2',
          name: text('Mašininis mokymasis', ''),
          semester: 'spring',
          credits: 5,
          order: 1,
          is_visible: true,
        },
      ],
      reviews: [
        {
          id: 'review-1',
          _key: 'review-1',
          study_set_course_id: 'course-1',
          lecturer: text('Doc. J. Jonaitis', 'Assoc. Prof. J. Jonaitis'),
          comment: text('Daug praktinių užduočių.'),
          is_visible: true,
        },
      ],
      ...timestamps,
    },
    tenants,
    enableDelete: true,
  },
});

export default meta;

export const Create = meta.story({
  args: {
    studySet: {
      name: text(),
      description: text(),
      order: 0,
      is_visible: true,
      tenant_id: null,
      courses: [],
      reviews: [],
    },
    rememberKey: 'CreateStudySet',
    enableDelete: false,
  },
});

export const Edit = meta.story();

/** The list of errors leads to a field of a particular course or review. */
export const ValidationErrors = meta.story({
  args: {
    'onSubmit:form': (form: unknown) =>
      (form as { setError: (errors: Record<string, string>) => void }).setError({
        'courses.1.name.lt': 'Dalyko pavadinimas privalomas.',
        'reviews.0.lecturer.lt': 'Dėstytojas privalomas.',
      }),
  },
  play: submitForm,
});
