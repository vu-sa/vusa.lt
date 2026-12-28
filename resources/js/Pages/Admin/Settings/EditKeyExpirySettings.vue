<template>
  <FormPage
    mode="edit"
    :title="$t('settings.pages.keys.title')"
    :back-href="route('settings.index')"
    :back-label="$t('settings.title')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :available-locales="[]"
    :required-note="form.other_keys.length > 0"
    @submit="handleFormSubmit"
  >
    <FormPanel
      title="Microsoft"
      :description="$t('settings.key_expiry.microsoft_description')"
      :icon="KeyRound"
    >
      <FormFieldWrapper
        v-for="key in MICROSOFT_KEYS"
        :id="key.field"
        :key="key.field"
        :label="$t(`settings.key_expiry.${key.text}`)"
        :hint="$t(`settings.key_expiry.${key.text}_hint`)"
        :error="form.errors[key.field]"
      >
        <DatePicker
          :id="key.field"
          :model-value="form[key.field]"
          clearable
          @update:model-value="(date) => (form[key.field] = toIsoDay(date) ?? null)"
        />
      </FormFieldWrapper>
    </FormPanel>

    <FormPanel :title="$t('settings.key_expiry.other_title')" :icon="KeyRound">
      <ul v-if="form.other_keys.length" class="divide-y divide-border" data-slot="other-keys">
        <li
          v-for="(key, index) in form.other_keys"
          :key="rowKeys[index]"
          class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-2 gap-y-4 py-4 first:pt-0 sm:grid-cols-[minmax(0,1fr)_12rem_auto]"
        >
          <FormFieldWrapper
            :id="`other_keys.${index}.name`"
            :label="$t('settings.key_expiry.name')"
            :error="errorFor(`other_keys.${index}.name`)"
            required
          >
            <Input
              :id="`other_keys.${index}.name`"
              v-model="key.name"
              maxlength="100"
              :placeholder="$t('settings.key_expiry.name_placeholder')"
            />
          </FormFieldWrapper>
          <FormFieldWrapper
            :id="`other_keys.${index}.expires_on`"
            :label="$t('settings.key_expiry.expires_on')"
            :error="errorFor(`other_keys.${index}.expires_on`)"
            class="col-start-1 sm:col-start-2"
            required
          >
            <DatePicker
              :id="`other_keys.${index}.expires_on`"
              :model-value="key.expires_on"
              @update:model-value="(date) => (key.expires_on = toIsoDay(date) ?? null)"
            />
          </FormFieldWrapper>
          <!-- Below the label's line, level with the inputs. -->
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="col-start-2 row-start-1 mt-7 u-touch sm:col-start-3"
            :aria-label="
              key.name
                ? $t('settings.key_expiry.remove', { name: key.name })
                : $t('settings.key_expiry.remove_unnamed')
            "
            @click="removeKey(index)"
          >
            <Trash2 class="size-4" />
          </Button>
        </li>
      </ul>
      <FillActionButton
        :label="$t('settings.key_expiry.add')"
        data-testid="add-key"
        @click="addKey"
      />
    </FormPanel>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { KeyRound, Trash2 } from '@lucide/vue';
import { nextTick, ref } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import FormPanel from '@/Components/Patterns/FormPanel.vue';
import { Button } from '@/Components/ui/button';
import { DatePicker } from '@/Components/ui/date-picker';
import { Input } from '@/Components/ui/input';
import { toIsoDay } from '@/Utils/dateTime';

interface OtherKey {
  id: string | null;
  name: string;
  expires_on: string | null;
}

const props = defineProps<{
  microsoft_login_expires_on: string | null;
  sharepoint_expires_on: string | null;
  other_keys: OtherKey[];
}>();

const MICROSOFT_KEYS = [
  { field: 'microsoft_login_expires_on', text: 'microsoft_login' },
  { field: 'sharepoint_expires_on', text: 'sharepoint' },
] as const;

const form = useForm({
  microsoft_login_expires_on: props.microsoft_login_expires_on,
  sharepoint_expires_on: props.sharepoint_expires_on,
  other_keys: props.other_keys.map((key) => ({ ...key })),
});

// New rows have no id until saved, so each row carries its own key for rendering.
let nextRowKey = 0;
const rowKeys = ref(props.other_keys.map(() => nextRowKey++));

const errorFor = (field: string): string | undefined =>
  (form.errors as Record<string, string | undefined>)[field];

async function addKey(): Promise<void> {
  form.other_keys.push({ id: null, name: '', expires_on: null });
  rowKeys.value.push(nextRowKey++);
  await nextTick();
  document.getElementById(`other_keys.${form.other_keys.length - 1}.name`)?.focus();
}

function removeKey(index: number): void {
  form.other_keys.splice(index, 1);
  rowKeys.value.splice(index, 1);
  form.clearErrors();
}

function handleFormSubmit(): void {
  form.post(route('settings.keys.update'), {
    preserveScroll: true,
    // The server gives new rows their ids; without them the next save would create the rows again.
    onSuccess: () => {
      form.other_keys = props.other_keys.map((key) => ({ ...key }));
      form.defaults();
    },
  });
}
</script>
