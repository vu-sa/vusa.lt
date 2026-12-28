import { expect, userEvent, within } from 'storybook/test';
import { computed, provide, ref } from 'vue';

import preview from '#storybook/preview';
import { formRows } from '@/mocks/adminCollectionFixtures';
import { stubApi } from '@/mocks/emptyApi';
import { trans } from '@/mocks/i18n';
import { inDocsFrame } from '@/mocks/overlayStory';
import { withPageProps } from '@/mocks/withPageProps';

import { CONTENT_TENANT_ID } from './formBlockAccess';
import FormBlockFields from './FormBlockFields.vue';

const [form] = formRows();
const row = { ...form!, can: { ...form!.can, embed: true } };
const access = (canPick: boolean, canCreate: boolean) =>
  withPageProps({ app: { locale: 'lt' }, formBlock: { canPick, canCreate } });

/** Chooses the form a content block embeds, or creates a one-question form for it. The form builder edits longer forms. */
const meta = preview.type<{ args: { formId: string | null } }>().meta({
  title: 'Admin/Registrations/Form block settings',
  component: FormBlockFields,
  globals: { surface: 'admin' },
  args: { formId: null },
  beforeEach: () => {
    const fetchSpy = stubApi({ items: [row] }, {});
    fetchSpy.mockImplementation((_input, init) =>
      Promise.resolve(
        new Response(
          JSON.stringify({
            success: true,
            data:
              init?.method === 'POST'
                ? {
                    ...row,
                    id: 'form-new',
                    name: { lt: 'Ko trūksta bibliotekoje?', en: '' },
                    registrations_count: 0,
                  }
                : { items: [row] },
          }),
          { headers: { 'Content-Type': 'application/json' } },
        ),
      ),
    );
    return () => fetchSpy.mockRestore();
  },
  render: (args) => ({
    components: { FormBlockFields },
    setup() {
      provide(
        CONTENT_TENANT_ID,
        computed(() => 1),
      );
      return { formId: ref(args.formId) };
    },
    template: '<div class="max-w-sm"><FormBlockFields v-model:form-id="formId" /></div>',
  }),
});

export default meta;

export const QuickQuestion = meta.story({
  decorators: [access(true, true)],
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.type(canvas.getAllByRole('textbox')[0]!, 'Ko trūksta bibliotekoje?');
    await userEvent.click(canvas.getByTestId('form-block-create'));
    await expect(await canvas.findByTestId('form-block-answers')).toHaveTextContent(
      trans('rich-content.form_answers'),
    );
  },
});

export const Chosen = meta.story({ args: { formId: form!.id }, decorators: [access(true, true)] });

export const Reader = meta.story({ decorators: [access(true, false)] });

/** An editor without form rights, on a page that already embeds one. */
export const NoAccess = meta.story({
  args: { formId: 'form-1' },
  decorators: [access(false, false)],
});
