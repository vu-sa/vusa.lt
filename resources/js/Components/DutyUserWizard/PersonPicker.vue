<template>
  <div class="space-y-3" data-slot="wizard-person-picker">
    <template v-if="!creating">
      <UserSearchField
        :model-value="null"
        purpose="duty-member"
        :input-id
        :label
        :aria-label="label ?? $t('Pridėti narius')"
        :taken-ids
        :taken-label="$t('Jau sąraše')"
        @update:model-value="(hit) => hit && emit('pick', { user: toUser(hit) })"
      />
      <div
        v-if="added?.length"
        class="flex flex-wrap items-center gap-2"
        data-testid="picker-added"
      >
        <span class="text-xs text-muted-foreground">{{ $t('Jau pridėti') }}:</span>
        <Button
          v-for="person in added"
          :key="person.id"
          type="button"
          variant="outline"
          size="sm"
          voice="sentence"
          class="u-touch"
          @click="emit('pick', { user: person })"
        >
          {{ person.name }}
        </Button>
      </div>
      <Button
        v-if="canCreateUser"
        type="button"
        variant="outline"
        size="sm"
        voice="sentence"
        class="u-touch"
        @click="creating = true"
      >
        <UserPlus class="size-4" />
        {{ $t('Sukurti naują narį') }}
      </Button>
    </template>

    <form
      v-else
      class="space-y-4 u-inset border border-border p-4"
      data-testid="wizard-new-person"
      @submit.prevent="create"
    >
      <p class="text-sm font-semibold text-foreground">
        {{ entityText('new', 'user') }}
      </p>
      <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_14rem]">
        <div class="space-y-4">
          <div class="space-y-1.5">
            <Label :for="`${uid}-name`" class="text-sm font-medium"
              >{{ $t('Vardas ir pavardė') }} *</Label
            >
            <Input
              :id="`${uid}-name`"
              v-model="draft.name"
              :placeholder="$t('pvz. Vardenis Pavardenis')"
              autocomplete="off"
            />
          </div>
          <div class="space-y-1.5">
            <Label :for="`${uid}-email`" class="text-sm font-medium">{{ $t('El. paštas') }}</Label>
            <Input
              :id="`${uid}-email`"
              v-model="draft.email"
              type="email"
              autocomplete="off"
              placeholder="vardas.pavarde@stud.vu.lt"
            />
          </div>
          <div class="space-y-1.5">
            <Label :for="`${uid}-phone`" class="text-sm font-medium">{{ $t('Telefonas') }}</Label>
            <Input
              :id="`${uid}-phone`"
              v-model="draft.phone"
              type="tel"
              placeholder="+370 612 34 567"
              autocomplete="off"
            />
          </div>
        </div>
        <div class="space-y-1.5">
          <p class="text-sm leading-none font-medium">
            {{ $t('Nuotrauka') }}
          </p>
          <ImageUpload
            v-model:image="photo"
            mode="media"
            cropper
            focal-point
            preview-aspect="4/3"
            full-width
          />
          <p class="text-xs text-muted-foreground">
            {{ $t('Taps nario profilio nuotrauka, matoma vusa.lt.') }}
          </p>
        </div>
      </div>
      <DuplicateUserWarning :matches show-use-action :taken-ids @use="useExisting" />
      <div class="flex flex-wrap gap-2">
        <Button
          type="submit"
          variant="default"
          size="sm"
          voice="sentence"
          class="u-touch"
          :disabled="draft.name.trim().length < 3"
        >
          <Check class="size-4" />
          {{ $t('common.add') }}
        </Button>
        <Button
          type="button"
          variant="ghost"
          size="sm"
          voice="sentence"
          class="u-touch"
          @click="reset"
        >
          {{ $t('common.cancel') }}
        </Button>
      </div>
    </form>
  </div>
</template>

<script lang="ts">
import type { ImageData } from '@/Types/media';

export interface PickedPerson {
  user: App.Entities.User;
  /** Set for someone not in the system yet. */
  created?: { name: string; email: string; phone: string; temp_id: string };
  photo?: ImageData | null;
}
</script>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Check, UserPlus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, reactive, ref, useId } from 'vue';

import DuplicateUserWarning from '@/Components/AdminForms/DuplicateUserWarning.vue';
import { useDuplicateUserCheck } from '@/Components/AdminForms/useDuplicateUserCheck';
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';
import UserSearchField, { type MemberHit } from '@/Components/Pickers/UserSearchField.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { entityText } from '@/Utils/entityText';

defineProps<{
  label?: string;
  inputId?: string;
  takenIds: string[];
  /** People already being added, who can take over from someone else too. */
  added?: App.Entities.User[];
}>();

const emit = defineEmits<{ pick: [person: PickedPerson] }>();

const uid = useId();
const page = usePage();
const canCreateUser = computed(() => Boolean(page.props.auth?.can?.create?.user));

const creating = ref(false);
const draft = reactive({ name: '', email: '', phone: '' });
const photo = ref<ImageData | null>(null);
const { matches } = useDuplicateUserCheck(
  () => draft.name,
  () => draft.email,
);

const toUser = (hit: Pick<MemberHit, 'id' | 'name' | 'email' | 'profile_photo_path'>) =>
  ({
    id: hit.id,
    name: hit.name,
    email: hit.email ?? '',
    profile_photo_path: hit.profile_photo_path ?? null,
  }) as App.Entities.User;

const reset = () => {
  Object.assign(draft, { name: '', email: '', phone: '' });
  photo.value = null;
  creating.value = false;
};

const create = () => {
  const name = draft.name.trim();
  if (name.length < 3) return;

  const created = {
    name,
    email: draft.email.trim(),
    phone: draft.phone.trim(),
    temp_id: `new-${crypto.randomUUID?.() ?? Date.now()}`,
  };
  emit('pick', {
    user: toUser({ id: created.temp_id, name, email: created.email }),
    created,
    photo: photo.value,
  });
  reset();
};

const useExisting = (match: { id: string; name: string }) => {
  emit('pick', { user: toUser(match) });
  reset();
};
</script>
