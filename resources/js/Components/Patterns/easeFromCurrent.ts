interface EaseOptions {
  duration: number;
  delay?: number;
  easing?: string;
}

/**
 * Remembers how the elements look now and returns a function that eases them from there to whatever
 * they look like by then, a running CSS animation included. CSS transitions cannot: they neither start
 * from an animation's current frame nor survive a theme switch, during which `useDark` turns them off.
 */
export function easeFromCurrent(
  elements: Iterable<Element>,
  property: 'transform' | 'opacity' | 'filter',
): (options: EaseOptions) => void {
  const start = [...elements].map((element) => ({
    element,
    value: getComputedStyle(element)[property],
  }));

  return ({ duration, delay = 0, easing = 'cubic-bezier(0.4, 0, 0.2, 1)' }) => {
    for (const { element, value } of start) {
      // jsdom has no Web Animations.
      element.animate?.([{ offset: 0, [property]: value, easing }], {
        duration,
        delay,
        fill: 'backwards',
      });
    }
  };
}
