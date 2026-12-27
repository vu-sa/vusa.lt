import { ref } from 'vue';

/** Shared, so the fir button and the account menu open the one dialog in SeasonSettingsButton. */
const settingsOpen = ref(false);

export function useSeasonSettings() {
  return { settingsOpen };
}
