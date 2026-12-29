<template>
  <!-- Every choice applies at once, so the page is its own preview and has nothing to save. -->
  <OverviewPage :eyebrow="$t('shell.chrome.account')" :title="$t('appearance.title')">
    <div class="grid gap-10 lg:grid-cols-2 lg:gap-16">
      <div class="flex min-w-0 flex-col gap-10">
        <OverviewSection :title="$t('appearance.theme.title')" data-section="theme">
          <FormSegmentedControl
            v-model="scheme"
            :options="themes"
            :label="$t('appearance.theme.title')"
            test-id-prefix="theme"
          />
        </OverviewSection>

        <OverviewSection :title="$t('appearance.background.title')" data-section="background">
          <template #actions>
            <InfoHint
              :title="$t('appearance.background.auto')"
              :text="$t('appearance.background.auto_hint')"
            />
          </template>
          <p v-if="contrast" class="text-sm text-muted-foreground" data-testid="high-contrast-note">
            {{ $t('appearance.background.high_contrast') }}
          </p>
          <BackgroundPicker />
        </OverviewSection>

        <OverviewSection
          v-if="background.scene"
          :title="$t('appearance.precipitation.title')"
          data-section="precipitation"
        >
          <p
            v-if="isReducedMotion"
            class="text-sm text-muted-foreground"
            data-testid="reduced-motion-note"
          >
            {{ $t('appearance.precipitation.reduced_motion') }}
          </p>
          <FormSegmentedControl
            v-model="falling"
            :options="precipitations"
            :label="$t('appearance.precipitation.title')"
            test-id-prefix="precipitation"
          />
        </OverviewSection>

        <!-- The turtle and the sound bars move without a background as well; reduced motion stops them all. -->
        <OverviewSection
          v-if="!isReducedMotion"
          :title="$t('appearance.animations.title')"
          data-section="animations"
        >
          <template #actions>
            <InfoHint
              :title="$t('appearance.animations.title')"
              :text="$t('appearance.animations.hint')"
            />
          </template>
          <FormSegmentedControl
            v-model="pace"
            :options="paces"
            :label="$t('appearance.animations.title')"
            test-id-prefix="animations"
          />
        </OverviewSection>

        <OverviewSection :title="$t('appearance.weather.title')" data-section="weather">
          <template #actions>
            <WeatherSource />
          </template>
          <div :class="PANEL_CLASS">
            <FormToggleRow v-model="weatherOnHero" :label="$t('appearance.weather.on_hero')" />
            <!-- The city also decides the rain, snow and clouds over a scene. -->
            <div
              v-if="heroWeather || background.scene"
              class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
              data-slot="weather-city-row"
            >
              <span class="text-sm font-semibold text-foreground">{{
                $t('appearance.weather.city')
              }}</span>
              <div class="sm:w-64 sm:shrink-0">
                <FormSegmentedControl
                  v-model="city"
                  :options="cities"
                  :label="$t('appearance.weather.city')"
                  test-id-prefix="city"
                />
              </div>
            </div>
          </div>
        </OverviewSection>

        <SeasonProfileFields />
      </div>

      <OverviewSection :title="$t('appearance.hero_photo.title')" data-section="hero-photo">
        <FormSegmentedControl
          v-model="photoHeight"
          :options="photoHeights"
          :label="$t('appearance.hero_height.title')"
          test-id-prefix="hero-height"
        />
        <HeroPhotoPicker :own-photo :tenant-photos :community-photos />
      </OverviewSection>
    </div>
  </OverviewPage>
</template>

<script setup lang="ts">
import { CloudRain, CloudOff, Leaf, Monitor, Moon, Snowflake, Sun, Waves } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted } from 'vue';

import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import FormSegmentedControl from '@/Components/Patterns/FormSegmentedControl.vue';
import FormToggleRow from '@/Components/Patterns/FormToggleRow.vue';
import InfoHint from '@/Components/Patterns/InfoHint.vue';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useColorScheme } from '@/Composables/useColorScheme';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import { useUIPreferences } from '@/Composables/useUIPreferences';
import BackgroundPicker from '@/Features/Admin/Appearance/BackgroundPicker.vue';
import HeroPhotoPicker from '@/Features/Admin/Appearance/HeroPhotoPicker.vue';
import type { HeroPhoto } from '@/Features/Admin/Appearance/types';
import { useAppearance } from '@/Features/Admin/Appearance/useAppearance';
import { WEATHER_CITIES } from '@/Features/Admin/Appearance/weather/types';
import { useCityWeather } from '@/Features/Admin/Appearance/weather/useCityWeather';
import WeatherSource from '@/Features/Admin/Appearance/weather/WeatherSource.vue';
import { SeasonProfileFields } from '@/Features/Admin/Seasons';

defineProps<{
  ownPhoto: HeroPhoto | null;
  tenantPhotos: HeroPhoto[];
  communityPhotos: HeroPhoto[];
}>();

// Clears the menus' "New" tag, whichever link led here.
const { dismiss: dismissNewTag } = useFeatureSpotlight('appearance-page-v2');
onMounted(dismissNewTag);

const { scheme } = useColorScheme();
const { background, precipitation } = useAppearance();
const {
  setPrecipitation,
  animations,
  setAnimations,
  heroWeather,
  setHeroWeather,
  heroHeight,
  setHeroHeight,
} = useUIPreferences();
const { isReducedMotion, contrast } = useAccessibilityPreferences();
// Only the city is set here; the background asks for its weather itself.
const { city: weatherCity, choose } = useCityWeather(() => false);

const falling = computed({ get: () => precipitation.value, set: setPrecipitation });
const pace = computed({ get: () => animations.value, set: setAnimations });
const weatherOnHero = computed({ get: () => heroWeather.value, set: setHeroWeather });
const photoHeight = computed({ get: () => heroHeight.value, set: setHeroHeight });
const city = computed({ get: () => weatherCity.value, set: choose });

const themes = computed(() => [
  { value: 'light' as const, label: $t('appearance.theme.light'), icon: Sun },
  { value: 'dark' as const, label: $t('appearance.theme.dark'), icon: Moon },
  { value: 'auto' as const, label: $t('appearance.theme.system'), icon: Monitor },
]);

const precipitations = computed(() => [
  { value: 'off' as const, label: $t('appearance.precipitation.off'), icon: CloudOff },
  { value: 'weather' as const, label: $t('appearance.precipitation.weather'), icon: CloudRain },
  ...(background.value.constantSnow
    ? [{ value: 'snow' as const, label: $t('appearance.precipitation.snow'), icon: Snowflake }]
    : []),
]);

const paces = computed(() => [
  { value: 'saving' as const, label: $t('appearance.animations.saving'), icon: Leaf },
  { value: 'smooth' as const, label: $t('appearance.animations.smooth'), icon: Waves },
]);

const photoHeights = computed(() =>
  (['low', 'medium', 'high'] as const).map((value) => ({
    value,
    label: $t(`appearance.hero_height.${value}`),
  })),
);

const cities = computed(() =>
  WEATHER_CITIES.map((value) => ({ value, label: $t(`appearance.city.${value}`) })),
);
</script>
