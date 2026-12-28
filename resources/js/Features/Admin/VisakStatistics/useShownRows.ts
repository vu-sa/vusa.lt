import { computed, ref, type Ref } from 'vue';

const LIMIT = 12;

/** A long list of institutions opens with its most active ones, in the list's own order. Units always all show. */
export function useShownRows<Row extends { meetings: unknown[] }>(
  rows: Ref<Row[]>,
  limited: Ref<boolean>,
) {
  const expanded = ref(false);
  const long = computed(() => limited.value && rows.value.length > LIMIT);
  const shown = computed(() => {
    if (expanded.value || !long.value) {
      return rows.value;
    }
    const kept = new Set(
      [...rows.value].sort((a, b) => b.meetings.length - a.meetings.length).slice(0, LIMIT),
    );

    return rows.value.filter((row) => kept.has(row));
  });
  return { shown, long, expanded };
}
