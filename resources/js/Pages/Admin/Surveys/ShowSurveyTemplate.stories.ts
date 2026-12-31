import preview from '#storybook/preview';
import {
  ALL_QUESTION_TYPES,
  makeServerQuestion,
  makeServerSection,
  makeTemplateMeta,
  makeTemplateVersion,
  TEST_SCALES,
} from '@/Features/Admin/Surveys/__tests__/testFixtures';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';
import { SurveyStatus, TenantType } from '@/Types/enums';

import ShowSurveyTemplate from './ShowSurveyTemplate.vue';

const versionPayload = makeTemplateVersion({ id: 'ver-2', template_id: 'tpl-1', number: 2 });

/** Survey template record page: editable draft content, published version history and usage across surveys. */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowSurveyTemplate, {
    states: {
      survey: 'Survey template (dirty)',
      section: 'Section template',
      question: 'Question template',
      unpublished: 'Unpublished',
    },
    tabs: ['content', 'usage', 'versions'],
    apiRoutes: {
      'surveyTemplates.versions.show': { success: true, data: versionPayload },
    },
    props: (args, title) => {
      const editor = isEditor(args);
      const kind =
        args.state === 'section' ? 'section' : args.state === 'question' ? 'question' : 'survey';
      const isUnpublished = args.state === 'unpublished';

      return {
        template: makeTemplateMeta({
          kind,
          name: { lt: title('Metinė dėstymo kokybės apklausa'), en: 'Annual teaching survey' },
        }),
        kind,
        draft: {
          settings:
            kind === 'survey'
              ? {
                  description: { lt: 'Standartinė semestro studijų kokybės apklausa.', en: '' },
                  welcome_text: { lt: 'Ačiū už tavo atsakymus!', en: '' },
                  is_anonymous: true,
                }
              : null,
          sections: [
            makeServerSection({
              questions: [
                makeServerQuestion({
                  question: {
                    lt: 'Kaip vertini paskaitų aiškumą?',
                    en: 'How clear were the lectures?',
                  },
                }),
              ],
            }),
          ],
        },
        revision: 4,
        latestVersion: isUnpublished
          ? null
          : { id: 'ver-2', number: 2, created_at: '2026-09-02T10:00:00Z', author: 'Ona Onaitė' },
        versions: isUnpublished
          ? []
          : [
              { id: 'ver-2', number: 2, created_at: '2026-09-02T10:00:00Z', author: 'Ona Onaitė' },
              { id: 'ver-1', number: 1, created_at: '2026-08-20T10:00:00Z', author: 'Ona Onaitė' },
            ],
        is_dirty: args.state === 'survey' || isUnpublished,
        can: { view: true, update: editor, delete: editor, restore: false, forceDelete: false },
        questionTypes: ALL_QUESTION_TYPES,
        scales: TEST_SCALES,
        assignableTenants: [
          { id: 1, shortname: 'VU SA', type: TenantType.Pagrindinis },
          { id: 2, shortname: 'VU SA MIF', type: TenantType.Padalinys },
        ],
        canShareGlobally: true,
        usage: {
          surveys: [
            {
              id: 'survey-1',
              name: 'Rudens semestro dėstymo kokybės apklausa',
              tenant: 'VU SA MIF',
              status: SurveyStatus.Active,
              version_number: 2,
              kind: 'survey',
              can_view: true,
            },
          ],
          hidden_count: 2,
          templates: [],
          hidden_template_count: 0,
        },
      };
    },
  }),
  title: 'Admin/Surveys/Survey template',
  component: ShowSurveyTemplate,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const Default = meta.story();
export const SectionTemplate = meta.story({ args: { state: 'section' } });
export const QuestionTemplate = meta.story({ args: { state: 'question' } });
export const Reader = meta.story({ args: { access: 'reader' } });
export const UnpublishedReader = meta.story({ args: { access: 'reader', state: 'unpublished' } });
