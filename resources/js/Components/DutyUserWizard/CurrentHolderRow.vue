<template>
  <div class="space-y-3 px-3 py-3 sm:px-4" data-slot="wizard-holder" :data-user="user.id">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      <div class="flex min-w-0 items-start gap-3">
        <Checkbox
          v-if="selecting && !readOnly && !removal && !successorName"
          class="mt-2.5"
          :model-value="selected"
          :aria-label="$t('Pažymėti: :name', { name: user.name })"
          @update:model-value="emit('update:selected', $event === true)"
        />
        <UserAvatar :user="{ ...user, profile_photo_path: term?.additional_photo || user.profile_photo_path }" :size="40" class="shrink-0" />
        <div class="min-w-0 space-y-1 text-xs text-muted-foreground">
          <p class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-semibold break-words text-foreground">{{ user.name }}</span>
            <span v-if="exOfficio" :class="chipClass" :title="$t('forms.fields.ex_officio_period_managed')" data-slot="holder-ex-officio">
              {{ $t('forms.fields.ex_officio_badge') }}
            </span>
            <span v-else-if="readOnly" :class="chipClass" data-slot="holder-delegated">{{ $t('Skirta kito padalinio') }}</span>
            <span v-if="edit" :class="chipClass">{{ $t('Pakeista') }}</span>
          </p>
          <p v-if="term?.additional_email || user.email" class="break-all">
            {{ term?.additional_email || user.email }}
          </p>
          <p v-if="term?.start_date" :data-slot="isUpcoming ? 'holder-upcoming' : undefined">
            {{ isUpcoming ? $t('Pradės :date', { date: formatDateForDisplay(term.start_date) }) : formatDateForDisplay(term.start_date) }}
            <template v-if="term.end_date">
              – {{ formatDateForDisplay(term.end_date) }}
            </template>
            <template v-else-if="!isUpcoming">
              – {{ $t('Be pabaigos datos') }}
            </template>
          </p>
          <template v-if="showsStudy">
            <p v-if="scope" class="text-foreground">
              {{ scope }}<template v-if="note">
                ({{ note }})
              </template>
            </p>
            <p v-else class="inline-flex items-center gap-1 text-status-attention" data-testid="holder-no-programme">
              <TriangleAlert class="size-3.5 shrink-0" aria-hidden="true" />
              {{ $t('Studijų programa nenurodyta') }}<template v-if="note">
                ({{ note }})
              </template>
            </p>
            <p>{{ $t('Kuravimo kalba') }}: {{ languages }}</p>
          </template>
          <p v-if="description" class="line-clamp-2" data-testid="holder-description">
            {{ description }}
          </p>
        </div>
      </div>

      <div v-if="!readOnly && !removal && !successorName && !selecting" class="flex flex-wrap items-center gap-1 sm:shrink-0 sm:justify-end">
        <Button type="button" variant="outline" size="sm" voice="sentence" class="u-touch" :aria-expanded="panel === 'handover'" @click="toggle('handover')">
          <ArrowRightLeft class="size-4" />
          {{ $t('Perduoti') }}
        </Button>
        <Button v-if="showsStudy" type="button" variant="ghost" size="sm" voice="sentence" class="u-touch" :aria-expanded="panel === 'edit'" @click="toggle('edit')">
          <PenLine class="size-4" />
          {{ $t('Redaguoti') }}
        </Button>
        <Button type="button" variant="ghost" size="sm" voice="sentence" class="u-touch" @click="end">
          <CalendarCheck class="size-4" />
          {{ $t('Užbaigti') }}
        </Button>
      </div>
    </div>

    <div v-if="removal || successorName" class="flex flex-wrap items-end gap-x-4 gap-y-2 rounded-md border border-border bg-secondary/40 p-3" data-testid="holder-ending">
      <p v-if="successorName" class="w-full text-sm text-foreground">
        {{ $t('Perduoda: :name', { name: successorName }) }}
      </p>
      <div v-if="removal" class="w-44 space-y-1">
        <Label :for="`remove-end-${user.id}`" class="text-xs text-muted-foreground">{{ $t('Paskutinė diena') }}</Label>
        <DatePicker
          :id="`remove-end-${user.id}`"
          size="sm"
          :model-value="removal.endDate"
          :locale
          @update:model-value="date => wizard.updateUserChange(user.id, { endDate: date?.toISOString().slice(0, 10) ?? null })"
        />
      </div>
      <Button v-if="removal" type="button" variant="ghost" size="sm" voice="sentence" class="u-touch" @click="wizard.removeUserChange(user.id)">
        <Undo2 class="size-4" />
        {{ $t('Palikti pareigose') }}
      </Button>
      <p v-if="withdraws" class="w-full text-xs text-muted-foreground">
        {{ $t('Laikotarpis dar neprasidėjęs, todėl bus atšauktas.') }}
      </p>
    </div>

    <div v-else-if="panel === 'handover'" class="space-y-3 rounded-md border border-border p-3 sm:p-4" data-testid="holder-handover">
      <p class="text-sm text-foreground">
        {{ showsStudy
          ? $t('Perims studijų programas, kalbą ir pastabą. :name pareigas baigs dieną prieš pradedant naujam nariui.', { name: user.name })
          : $t(':name pareigas baigs dieną prieš pradedant naujam nariui.', { name: user.name }) }}
      </p>
      <PersonPicker :label="$t('Kas perima?')" :taken-ids @pick="handOver" />
    </div>

    <div v-else-if="panel === 'edit'" class="space-y-4 rounded-md border border-border p-3 sm:p-4" data-testid="holder-edit">
      <StudyDetailsFields :details :held="term?.study_programs" @change="patch => wizard.editTerm(user.id, patch)" />
      <div class="flex flex-wrap gap-2">
        <Button type="button" variant="outline" size="sm" voice="sentence" class="u-touch" @click="panel = null">
          {{ $t('Gerai') }}
        </Button>
        <Button v-if="edit" type="button" variant="ghost" size="sm" voice="sentence" class="u-touch" @click="undoEdit">
          <Undo2 class="size-4" />
          {{ $t('Atšaukti pakeitimus') }}
        </Button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { ArrowRightLeft, CalendarCheck, PenLine, TriangleAlert, Undo2 } from '@lucide/vue';
import { computed, inject, ref } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { DatePicker } from '@/Components/ui/date-picker';
import { Label } from '@/Components/ui/label';
import { formatDateForDisplay, type TermNote, type useDutyUserWizard } from '@/Composables/useDutyUserWizard';
import { todayIso } from '@/Utils/dateTime';
import { inheritedLanguages, studyLanguagesLabel } from '@/Utils/studyLanguages';
import { studyScopeLabel } from '@/Utils/studyLevels';

import PersonPicker, { type PickedPerson } from './PersonPicker.vue';
import StudyDetailsFields from './StudyDetailsFields.vue';
import { DUTY_WIZARD_CONTEXT } from './wizardContext';

const props = defineProps<{
  user: Pick<App.Entities.User, 'id' | 'name' | 'email' | 'profile_photo_path'>;
  takenIds: string[];
  selecting?: boolean;
  selected?: boolean;
}>();

const emit = defineEmits<{ 'update:selected': [value: boolean] }>();

const wizard = inject<ReturnType<typeof useDutyUserWizard>>('dutyUserWizard')!;
const { isCuratorDuty, programs } = inject(DUTY_WIZARD_CONTEXT)!;

const page = usePage();
const locale = computed(() => page.props.app?.locale);
const chipClass = 'border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium text-muted-foreground';
const panel = ref<'handover' | 'edit' | null>(null);
const toggle = (name: 'handover' | 'edit') => {
  panel.value = panel.value === name ? null : name;
};

const term = computed(() => wizard.holderTerm(props.user.id));
const facts = computed(() => wizard.holderFacts.value.get(props.user.id));
const exOfficio = computed(() => Boolean(facts.value?.exOfficioOnly));
const readOnly = computed(() => Boolean(facts.value?.readOnly));
const isUpcoming = computed(() => Boolean(facts.value?.startDate && facts.value.startDate > todayIso()));

const changes = computed(() => wizard.state.userChanges);
const removal = computed(() => changes.value.find(change => change.userId === props.user.id && change.action === 'remove'));
const edit = computed(() => changes.value.find(change => change.userId === props.user.id && change.action === 'edit'));
const successorName = computed(() => changes.value.find(change => change.replacesUserId === props.user.id)?.userName);
const withdraws = computed(() => Boolean(removal.value?.endDate && term.value && removal.value.endDate < term.value.start_date.slice(0, 10)));

const details = computed(() => wizard.holderDetails(props.user.id));
const chosenPrograms = computed(() => details.value.studyProgramIds
  .map(id => programs.value.find(program => program.id === id) ?? term.value?.study_programs?.find(program => program.id === id))
  .filter(program => program !== undefined));
const showsStudy = computed(() => isCuratorDuty.value || details.value.studyProgramIds.length > 0 || details.value.studyDegrees.length > 0);
const scope = computed(() => studyScopeLabel({ study_degrees: details.value.studyDegrees, study_programs: chosenPrograms.value }));
const languages = computed(() => studyLanguagesLabel(details.value.languages ?? inheritedLanguages(chosenPrograms.value)));

const inLocale = (text?: TermNote | null) => {
  if (!text) return '';
  return getActiveLanguage() === 'en' ? text.en || text.lt : text.lt || text.en;
};
const note = computed(() => inLocale(details.value.note));
const description = computed(() => {
  const html = inLocale(term.value?.description);

  return html ? (new DOMParser().parseFromString(html, 'text/html').body.textContent ?? '').trim() : '';
});

const end = () => {
  panel.value = null;
  wizard.addUserToRemove(props.user, todayIso());
};

const undoEdit = () => {
  wizard.removeUserChange(props.user.id);
  panel.value = null;
};

const handOver = (person: PickedPerson) => {
  if (person.created) wizard.addNewUserToCreate(person.created);
  wizard.handOver(props.user.id, person.user, { isNewUser: Boolean(person.created), photo: person.photo });
  panel.value = null;
};
</script>
