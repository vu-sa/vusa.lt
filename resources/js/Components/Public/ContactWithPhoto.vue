<template>
  <article
    data-slot="public-contact-card"
    :class="[
      'group relative flex min-w-0 bg-white/40 transition-colors hover:bg-black/[0.03] dark:bg-black/40 dark:hover:bg-black/55',
      compact ? 'gap-4 p-4' : 'flex-col p-5 sm:p-6',
    ]"
  >
    <!-- Photo section (no avatars, no initials overlay) -->
    <div v-if="photo.url" :class="['relative overflow-hidden bg-secondary', photoFrameClass]">
      <MediaImage
        :image="photo.media"
        :sizes="compact ? '80px' : '(min-width: 1280px) 357px, (min-width: 1024px) calc((100vw - 208px) / 3), (min-width: 640px) calc((100vw - 144px) / 2), calc(100vw - 80px)'"
        :src="photo.url"
        :focal-point="photo.focal"
        :alt="contact?.name"
        class="size-full object-cover transition-transform duration-400 group-hover:scale-103" />
    </div>
    <div v-else :class="['relative flex items-center justify-center bg-secondary/60 text-muted-foreground/40', photoFrameClass]">
      <IFluentPerson24Regular :class="compact ? 'size-8' : 'size-12'" />
    </div>

    <!-- Content section -->
    <div :class="['flex min-w-0 flex-1 flex-col justify-between', !compact && 'mt-5']">
      <div>
        <!-- Name -->
        <component :is="compact ? 'h4' : 'h3'" :class="['text-base font-bold leading-tight text-foreground', !compact && 'sm:text-lg']">
          {{ contact.name }}
          <span v-if="contact.show_pronouns" class="text-xs font-normal text-muted-foreground">
            ({{ contact.pronouns }})
          </span>
        </component>

        <div v-if="duties" class="mt-1.5 space-y-1">
          <p
            v-for="duty in duties"
            :key="duty.id"
            class="flex items-center gap-1 text-sm leading-relaxed text-muted-foreground"
          >
            <span class="min-w-0">
              <span class="relative min-w-0">{{ inflectedDutyName(duty) }}</span>
              <span v-if="duty.contact_tenant" data-testid="contact-duty-tenant" class="text-muted-foreground">
                · {{ duty.contact_tenant }}
              </span>
              <span v-if="showAdditionalInfo(duty)" class="text-muted-foreground">
                {{ ` ${showAdditionalInfo(duty)}` }}
              </span>
              <span
                v-if="duty.languages?.some(language => language !== 'lt')"
                data-testid="contact-duty-languages"
                class="ml-1 inline-block border border-border px-1 text-[0.6875rem] font-bold uppercase leading-4 text-foreground"
              >
                <span aria-hidden="true">{{ duty.languages.join(' / ') }}</span>
                <span class="sr-only">{{ $t('Kuravimo kalba') }}: {{ studyLanguagesLabel(duty.languages) }}</span>
              </span>
            </span>
            <InfoPopover v-if="hasDutyDescription(duty)" compact style="max-width: 400px" trigger="hover" color="gray">
              <!-- v-html: sanitized on write (Duty / Dutiable::sanitizedHtmlTranslations) -->
              <span v-html="dutyDescription(duty)" />
            </InfoPopover>
          </p>
        </div>
      </div>

      <!-- Main email in a separate line, below a separator, in brand color + action buttons -->
      <div v-if="primaryEmail || contact.phone || contact.facebook_url" :class="compact ? 'mt-3' : 'mt-5 border-t border-border pt-4 pb-1'">
        <div class="flex items-center justify-between gap-2">
          <div v-if="primaryEmail" class="flex min-w-0 items-center gap-1.5">
            <a
              :href="`mailto:${primaryEmail.email}`"
              class="truncate text-sm font-bold text-brand transition-colors hover:text-foreground"
              :title="primaryEmail.email"
            >
              {{ primaryEmail.email }}
            </a>
            <Popover v-if="shownContactEmail.length > 1">
              <PopoverTrigger as-child>
                <button
                  type="button"
                  :class="[
                    'inline-flex size-5 shrink-0 items-center justify-center',
                    'border border-border bg-secondary text-[0.625rem] font-medium',
                    'text-muted-foreground transition-colors hover:text-foreground',
                  ]"
                >
                  +{{ shownContactEmail.length - 1 }}
                  <span class="sr-only">{{ $t('Kiti el. pašto adresai') }}</span>
                </button>
              </PopoverTrigger>
              <PopoverContent align="start" class="w-auto max-w-xs p-3">
                <div class="flex flex-col gap-2 text-sm">
                  <template v-for="(email, index) in shownContactEmail" :key="email.email">
                    <div>
                      <span class="block text-xs font-medium text-muted-foreground">{{ email.name }}</span>
                      <a
                        :href="`mailto:${email.email}`"
                        class="text-sm font-bold text-brand transition-colors hover:text-foreground"
                      >
                        {{ email.email }}
                      </a>
                    </div>
                    <div v-if="index < shownContactEmail.length - 1" class="h-px bg-border" />
                  </template>
                </div>
              </PopoverContent>
            </Popover>
          </div>

          <!-- Action buttons (Phone, Facebook) -->
          <div v-if="contact.phone || contact.facebook_url" class="flex items-center gap-1.5 shrink-0">
            <TooltipProvider v-if="contact.phone">
              <Tooltip>
                <TooltipTrigger as-child>
                  <a :href="`tel:${contact.phone}`" :aria-label="contact.phone" :class="actionButtonClass">
                    <IFluentPhone20Regular class="size-4" />
                  </a>
                </TooltipTrigger>
                <TooltipContent side="bottom" class="px-3 py-1.5">
                  <span class="text-xs">{{ contact.phone }}</span>
                </TooltipContent>
              </Tooltip>
            </TooltipProvider>

            <a
              v-if="contact.facebook_url"
              :href="safeHref(contact.facebook_url)"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="Facebook"
              :class="actionButtonClass"
            >
              <ISimpleIconsFacebook class="size-4" />
            </a>
          </div>
        </div>
      </div>
    </div>
  </article>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import type { ContactDuty, CuratorSection } from '@/Types/contacts';
import type { ImageData } from '@/Types/media';
import MediaImage from '@/Components/Brand/MediaImage.vue';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { changeDutyNameEndings, type DutyPronouns } from '@/Utils/String';
import { studyLanguagesLabel } from '@/Utils/studyLanguages';
import { wholeLevelLabel } from '@/Utils/studyLevels';
import { stripHtml } from '@/Utils/html';
import { safeHref } from '@/Utils/safeHref';

import InfoPopover from '../Shared/InfoPopover.vue';

import ISimpleIconsFacebook from '~icons/simple-icons/facebook';
import IFluentPerson24Regular from '~icons/fluent/person-24-regular';
import IFluentPhone20Regular from '~icons/fluent/phone-20-regular';

const props = defineProps<{
  contact: App.Entities.User & { duty_pronouns?: DutyPronouns; profile_photo_media?: ImageData | null };
  /** `contact_tenant` is set for tenant-ordered duties, `languages` for curators only. */
  duties: ContactDuty[];
  /** A small row for a section with few people. */
  compact?: boolean;
  /** The section the card stands in; its heading already names this programme or level. */
  section?: CuratorSection;
}>();

const photoFrameClass = computed(() => (props.compact ? 'size-20 shrink-0' : 'aspect-[4/3] w-full'));

const actionButtonClass = [
  'inline-flex size-9 items-center justify-center border border-border',
  'bg-background text-muted-foreground transition-colors hover:border-brand hover:text-brand',
];

const dutyHolder = computed(() => ({
  name: props.contact.name,
  pronouns: props.contact.duty_pronouns ?? props.contact.pronouns,
}));

// Pivot-level description takes precedence over the duty-level one, matching the
// data model where a duty assigned to a specific user can override the generic text.
const dutyDescription = (duty: ContactDuty) => {
  return duty.pivot?.description ?? duty.description;
};

// The popover should only appear when there is visible text content. Empty HTML
// wrappers such as "<p></p>" or "<p><br></p>" must not trigger it.
const hasDutyDescription = (duty: ContactDuty): boolean => {
  const desc = dutyDescription(duty);
  if (!desc) {
    return false;
  }

  return stripHtml(desc).trim().length > 0;
};

const inflectedDutyName = (duty: ContactDuty) =>
  changeDutyNameEndings(dutyHolder.value, duty.name, usePage().props.app.locale, dutyHolder.value.pronouns, duty.pivot?.use_original_duty_name);

// Some users have multiple duties, so we need to show all of their emails AND duty name
// alongside the email
const shownContactEmail = computed(() => {
  return props.duties.reduce<{ name: string; email: string }[]>((acc, duty) => {
    acc.push({
      name: inflectedDutyName(duty),
      email: duty.pivot?.additional_email ?? duty.email ?? props.contact.email ?? '',
    });
    return acc;
  }, []);
});

// The first email is shown as a visible mailto link; the rest are reachable via the "+N" popover.
const primaryEmail = computed(() => shownContactEmail.value[0] ?? null);

// The note qualifies the programme rather than replacing it — several curators share one
// programme and are told apart only by their group.
const showAdditionalInfo = (duty: ContactDuty) => {
  const { section } = props;
  const scope = [
    ...(duty.pivot?.study_degrees ?? [])
      .filter(degree => section?.key !== `level:${degree}`)
      .map(wholeLevelLabel),
    ...(duty.pivot?.study_programs ?? [])
      .filter(program => section?.key !== `program:${program.id}`)
      .map(program => program.name),
  ];
  const programs = scope.join(', ');
  const parts = [section && programs ? $t('taip pat: :programs', { programs }) : programs, duty.pivot?.study_program_note].filter(Boolean);

  return parts.length > 0 ? `(${parts.join(', ')})` : null;
};

interface PhotoPivot {
  additional_photo?: string | null;
  additional_photo_focal_point?: string | null;
  photo_media?: ImageData | null;
}

// The first assignment decides: its own photo wins, otherwise the profile photo. Url, srcset and
// focal point always come from the same photo. Object.values since `duties` may be keyed.
function photoSource(media: ImageData | null | undefined, url?: string | null, focal?: string | null) {
  return {
    url: media?.url || url || '',
    media: media ?? null,
    focal: media?.focal_point ?? focal ?? '50% 30%',
  };
}

const photo = computed(() => {
  const pivot = (Object.values(props.contact.duties ?? []).find(duty => duty.pivot)?.pivot
    ?? props.contact.pivot) as PhotoPivot | undefined;

  if (pivot?.photo_media?.url || pivot?.additional_photo) {
    return photoSource(pivot.photo_media, pivot.additional_photo, pivot.additional_photo_focal_point);
  }

  return photoSource(props.contact.profile_photo_media, props.contact.profile_photo_path, props.contact.profile_photo_focal_point);
});
</script>
