<template>
  <FormPage
    :title="form.title || (isCreate ? entityText('new', 'news') : $t('Naujiena'))"
    :bar-title
    entity-type="news"
    :required-note="true"
    :back-href="route('news.index')"
    :back-label="$t('Naujienos')"
    :processing="form.processing"
    :disabled="!editor.ready.value"
    :dirty="form.isDirty"
    :dirty-note="editor.copyKept.value ? $t('editor.copy_kept') : undefined"
    :errors="form.errors"
    :field-ids
    :mode="isCreate ? 'create' : 'edit'"
    :available-locales="[]"
    :docs-href="isCreate ? docsHref : undefined"
    :public-url="publicNewsUrl"
    :activity-subject="news?.id ? { type: 'news', id: news.id } : undefined"
    :created-at="isCreate ? undefined : news?.created_at"
    :updated-at="isCreate ? undefined : news?.updated_at"
    @submit="editor.save()"
  >
    <template v-if="!isCreate && news" #title-status>
      <StatusBadge :status="newsStatus(editor.savedRecord.value)" />
    </template>

    <ContentRecoveryPanel :editor :field-errors-listed="form.hasErrors" />

    <FormFieldWrapper
      id="title"
      :label="$t('forms.fields.title')"
      required
      :char-count="form.title?.length || 0"
      :max-length="60"
      :error="form.errors.title"
      v-bind="fieldState('title')"
    >
      <Input
        id="title"
        v-model="form.title"
        type="text"
        :placeholder="$t('pvz. Prasideda registracija į stovyklą')"
        @change="check('title')"
      />
      <PermalinkPreviewHint
        v-if="isCreate"
        :preview="permalinkPreview.preview.value"
        :is-checking="permalinkPreview.isChecking.value"
      />
    </FormFieldWrapper>

    <div v-if="!isCreate && news" class="flex flex-col gap-2">
      <PermalinkField
        v-model:keep-old-url="keepOldUrl"
        :permalink="form.permalink ?? undefined"
        :base-url="newsBaseUrl"
        :view-url="publicNewsUrl"
        :changed="permalinkChanged"
        :keep-old-url-label="$t('Sena nuoroda ir toliau nukreips į šią naujieną')"
        v-bind="fieldState('permalink')"
        @update:permalink="form.permalink = $event"
        @change="check('permalink')"
      />
      <PublicUrlHistoryCard
        :urls="news.public_urls ?? []"
        :links-inactive="!publicNewsUrl"
        :destroy-route="(id) => route('news.publicUrls.destroy', [news!.id, id])"
      />
    </div>

    <FormFieldWrapper
      id="short"
      :label="$t('Įvadinis tekstas')"
      :required="isCreate"
      :hint="$t('Rodomas naujienos pradžioje, naujienų sąraše ir paieškos rezultatuose.')"
      :char-count="shortPlainText.length"
      :max-length="200"
      :error="form.errors.short"
    >
      <TiptapEditor
        v-model="form.short"
        preset="marks"
        disable-links
        :max-characters="200"
        html
        framed
        :placeholder="$t('pvz. Registracija vyksta iki rugsėjo 14 d., vietų skaičius ribotas.')"
      />
    </FormFieldWrapper>

    <FormFieldWrapper id="content" :label="$t('Turinys')">
      <RichContentFormElement
        v-model="form.content.parts"
        :tenant-id="form.tenant_id"
        @save="editor.save()"
      />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="highlights"
      :label="$t('Svarbiausi punktai')"
      :hint="$t('Iki trijų svarbiausių minčių, išskiriamų naujienos puslapyje.')"
      :char-count="filledHighlightCount"
      :max-length="3"
    >
      <HighlightsInput v-model="form.highlights" />
    </FormFieldWrapper>

    <FormFieldWrapper
      id="image_media"
      :label="$t('Nuotrauka')"
      :hint="$t('Rodoma naujienos viršuje, naujienų sąraše ir dalinantis nuoroda.')"
      :error="form.errors['image_media.id']"
    >
      <ImageUpload v-model:image="form.image_media" mode="media" cropper focal-point full-width />
    </FormFieldWrapper>

    <FormFieldWrapper
      v-if="form.image_media"
      id="image_author"
      :label="$t('Nuotraukos autorius')"
      :hint="$t('Žmogus arba organizacija, kurie sukūrė nuotrauką')"
      :error="form.errors['image_media.author']"
    >
      <Input
        id="image_author"
        v-model="imageAuthor"
        type="text"
        :placeholder="$t('pvz. Vardenis Pavardenis')"
      />
    </FormFieldWrapper>

    <template #aside>
      <ContentPublishPanel
        :published="!form.draft"
        :publish-time="form.publish_time"
        :time-hint="$t('Nuo šio laiko naujieną gali atidaryti visi svetainės lankytojai.')"
        :publish-time-error="form.errors.publish_time"
        :callout="statusCallout"
        test-id-prefix="news"
        @update:published="form.draft = !$event"
        @update:publish-time="updatePublishTime"
      >
        <TenantSelectField
          v-if="isCreate"
          v-model="form.tenant_id"
          :tenants="assignableTenants"
          :error="form.errors.tenant_id"
          v-bind="fieldState('tenant_id')"
          @update:model-value="check('tenant_id')"
        />
      </ContentPublishPanel>

      <ContentAnalyticsCard v-if="!isCreate && news?.id" :id="news.id" type="news" />

      <FormPanel :title="$t('Temos')" :icon="Tags">
        <TagMultiSelect
          v-model="form.tags"
          :available-tags="props.availableTags"
          :hint="$t('Temos, pagal kurias naujieną galima rasti.')"
        />
      </FormPanel>

      <ContentLanguagePanel
        v-model:lang="form.lang"
        v-model:other-lang-id="form.other_lang_id"
        v-model:pairing-confirmation="form.pairing_confirmation"
        collection="news"
        :is-create
        :tenant-id="form.tenant_id"
        :record-id="form.id"
        :labels="languageLabels"
        :lang-error="form.errors.lang"
        :lang-valid="fieldState('lang').valid"
        :lang-invalid="fieldState('lang').invalid"
        test-id-prefix="news"
        @update:lang="check('lang')"
      />

      <FormPanel :title="$t('Rodymo nustatymai')" :icon="LayoutTemplate" flush>
        <FormCheckboxRow
          v-model="form.show_breadcrumbs"
          :label="$t('Rodyti naujienos kelią')"
          :hint="$t('„Pradžia / Naujienos / …“ navigacija viršuje.')"
          data-testid="toggle-breadcrumbs"
        />
      </FormPanel>
    </template>

    <template v-if="!isCreate && enableDelete" #danger-zone>
      <FormDangerZone entity="news" :name="form.title" @confirm="emit('delete')" />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LayoutTemplate, Tags } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { provide, computed, ref, watch } from 'vue';

import ContentAnalyticsCard from '@/Components/Analytics/ContentAnalyticsCard.vue';
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormCheckboxRow, FormDangerZone, FormPanel, StatusBadge } from '@/Components/Patterns';
import {
  CONTENT_EDITOR_CONTEXT,
  type ContentEditorContext,
} from '@/Components/RichContent/contentEditorContext';
import TiptapEditor from '@/Components/TipTap/TiptapEditor.vue';
import { Input } from '@/Components/ui/input';
import { useContentEditor } from '@/Composables/useContentEditor';
import { useDocsHref } from '@/Composables/useDocsHref';
import { useLiveValidation } from '@/Composables/useLiveValidation';
import { usePermalinkPreview } from '@/Composables/usePermalinkPreview';
import { resolveTenantPublicHost, resolveTenantSubdomain } from '@/Composables/useTenantSubdomain';
import { contentStatuses } from '@/Constants/statusIcons';
import { newsStatus } from '@/Search/admin/Utils/newsStatus';
import { newsTemplate } from '@/Types/formTemplates';
import type { ImageData } from '@/Types/media';
import { formatDateTime, parseDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import { localizedRoute, localizedSlug } from '@/Utils/LocalizedRoutes';
import { stripHtmlTags } from '@/Utils/String';

import RichContentFormElement from '../RichContent/RichContentFormElement.vue';
import type { ContentPart } from '../RichContent/Types';
import ContentLanguagePanel from './ContentLanguagePanel.vue';
import ContentPublishPanel from './ContentPublishPanel.vue';
import ContentRecoveryPanel from './ContentRecoveryPanel.vue';
import FormFieldWrapper from './FormFieldWrapper.vue';
import HighlightsInput from './HighlightsInput.vue';
import PermalinkField from './PermalinkField.vue';
import PermalinkPreviewHint from './PermalinkPreviewHint.vue';
import PublicUrlHistoryCard from './PublicUrlHistoryCard.vue';
import TagMultiSelect from './TagMultiSelect.vue';
import TenantSelectField, { pickDefaultTenantId } from './TenantSelectField.vue';

const docsHref = useDocsHref('/darbu-eigos/naujienos-skelbimas');

const props = withDefaults(
  defineProps<{
    news?: App.Entities.News;
    availableTags?: App.Entities.Tag[];
    /** Tenants the user may create news in — only meaningful (and rendered) on create. */
    assignableTenants?: App.Entities.Tenant[];
    rememberKey?: 'CreateNews';
    submitUrl: string;
    submitMethod: 'post' | 'patch';
    enableDelete?: boolean;
  }>(),
  {
    news: undefined,
    availableTags: () => [],
    assignableTenants: () => [],
    rememberKey: undefined,
  },
);

const emit = defineEmits<(event: 'delete') => void>();

const isCreate = computed(() => props.rememberKey === 'CreateNews');

const fieldIds: Record<string, string> = {
  title: 'title',
  tenant_id: 'tenant',
  lang: 'lang',
  permalink: 'permalink',
};

/** Only the fields this form edits: the model's relations are too deep for useForm's types. */
type NewsFormData = Pick<
  App.Entities.News,
  'title' | 'permalink' | 'short' | 'other_lang_id' | 'publish_time' | 'draft' | 'show_breadcrumbs'
> & {
  id?: number;
  lang: 'lt' | 'en';
  tenant_id: number | null;
  highlights: string[];
  image_media: ImageData | null;
  pairing_confirmation?: string;
  tags: number[];
  content: { parts: ContentPart[] };
};

const formData = {
  id: props.news?.id,
  content_version: (props.news as unknown as { content_version?: string })?.content_version,
  pairing_confirmation: undefined,
  ...newsTemplate,
  ...props.news,
  show_breadcrumbs: props.news?.show_breadcrumbs ?? true,
  highlights: props.news?.highlights || [],
} as unknown as NewsFormData;

const form = props.rememberKey
  ? useForm(props.rememberKey, formData).withPrecognition(props.submitMethod, props.submitUrl)
  : useForm(formData).withPrecognition(props.submitMethod, props.submitUrl);

// The author belongs to the photo, so it travels inside image_media.
const imageAuthor = computed({
  get: () => (form.image_media as ImageData | null)?.author ?? '',
  set: (author: string) => {
    if (form.image_media) {
      form.image_media = { ...(form.image_media as ImageData), author: author || null };
    }
  },
});

// Default to the sole assignable tenant; a multi-tenant actor (e.g. super admin) picks explicitly.
if (isCreate.value && form.tenant_id == null) {
  form.tenant_id = pickDefaultTenantId(props.assignableTenants);
}

const { check, fieldState } = useLiveValidation(form);

const keepOldUrl = ref(true);
const editor = useContentEditor('news', form, {
  requestFields: () => ({ keep_old_url: keepOldUrl.value }),
});
provide(CONTENT_EDITOR_CONTEXT, {
  kind: 'news',
  form,
  save: editor.save,
  ready: editor.ready,
  error: editor.saveError,
  acknowledgePairing: editor.acknowledgePairing,
  recovery: editor,
} as unknown as ContentEditorContext);

// Preview-only: the actual permalink is generated server-side on create (GenerateUniqueSlug).
// Title getter returns '' outside create mode so the composable's own length guard no-ops it.
const permalinkPreview = usePermalinkPreview(
  'news',
  () => (isCreate.value ? (form.title ?? '') : ''),
  () => form.lang ?? 'lt',
);

if (!Array.isArray(form.highlights)) {
  form.highlights = [];
}

const newsBaseUrl = computed(() => {
  const lang = form.lang ?? 'lt';

  return `${resolveTenantPublicHost(form.tenant_id as number)}/${lang}/${localizedSlug('newsString', lang)}`;
});

const publicNewsUrl = computed(() => {
  const saved = editor.savedRecord.value;
  if (
    !saved.id ||
    newsStatus(saved) !== contentStatuses.published ||
    !saved.permalink ||
    !saved.tenant_id
  )
    return undefined;

  return localizedRoute(
    'news',
    {
      subdomain: resolveTenantSubdomain(saved.tenant_id as number),
      news: saved.permalink,
    },
    saved.lang ?? 'lt',
  );
});

const barTitle = computed(() =>
  isCreate.value ? entityText('new', 'news') : editor.savedRecord.value.title || $t('Naujiena'),
);

// The redirect note is a consequence of an edit, so it appears only once there is one.
const permalinkChanged = computed(
  () =>
    Boolean(editor.savedRecord.value.permalink) &&
    form.permalink !== editor.savedRecord.value.permalink,
);
watch(permalinkChanged, () => {
  keepOldUrl.value = true;
});

const shortPlainText = computed(() => stripHtmlTags(form.short ?? '').trim());

const filledHighlightCount = computed(() => (form.highlights as string[] | null)?.length ?? 0);

function updatePublishTime(value: string | null | undefined) {
  form.publish_time = value ?? null;
  if (value) {
    check('publish_time');
  }
}

const statusCallout = computed(() => {
  if (form.draft) {
    return $t(
      'Juodraštis matomas tik sistemoje. Svetainės lankytojai jo negali atidaryti net turėdami dabartinę ar ankstesnę nuorodą.',
    );
  }

  const publishTime = parseDate(form.publish_time as string | null);

  if (!publishTime) {
    return $t('editor.news_publish_time_required');
  }

  if (publishTime.getTime() > Date.now()) {
    return $t('Naujiena taps vieša :date. Nuo tada veiks ir jos nuoroda.', {
      date: formatDateTime(publishTime),
    });
  }

  return $t('Paskelbta naujiena matoma visiems svetainės lankytojams.');
});

const languageLabels = computed(() => ({
  lang: $t('Naujienos kalba'),
  otherLangLt: $t('Naujiena lietuvių kalba'),
  otherLangEn: $t('Naujiena anglų kalba'),
  createHint: $t('Susiesi išsaugojęs naujieną.'),
  editHint: $t('Susieja tą patį turinį kita kalba.'),
  dialogTitle: $t('Kitos kalbos naujiena'),
  searchPlaceholder: $t('Ieškoti naujienos pagal pavadinimą...'),
  emptyMessage: entityText('not_found', 'news'),
}));
</script>
