import { onUnmounted, ref } from 'vue';

/** A short shine on a touched ornament; the reduced-motion answer to the snow. */
export function useSparkle(duration = 1200) {
  const sparkling = ref(false);
  let timer: ReturnType<typeof setTimeout> | null = null;

  const sparkle = () => {
    sparkling.value = true;
    if (timer !== null) {
      clearTimeout(timer);
    }
    timer = setTimeout(() => {
      sparkling.value = false;
      timer = null;
    }, duration);
  };

  onUnmounted(() => {
    if (timer !== null) {
      clearTimeout(timer);
      timer = null;
    }
  });

  return { sparkling, sparkle };
}
