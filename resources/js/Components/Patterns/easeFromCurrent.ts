interface EaseOptions {
  duration: number;
  delay?: number;
  easing?: string;
}

const holds = new WeakMap<Element, number>();

/**
 * Turns the element's own transition off until the returned function is called. Firefox starts it again
 * from the middle of a scripted animation, which drags the element back and then lets it jump.
 */
function holdTransition(element: Element, property: string): () => void {
  const { transitionProperty } = getComputedStyle(element);
  const held = holds.get(element) ?? 0;
  const own = transitionProperty.split(', ').some((name) => name === property || name === 'all');
  if (!(element instanceof SVGElement || element instanceof HTMLElement) || !(held || own)) {
    return () => undefined;
  }

  holds.set(element, held + 1);
  element.style.transition = 'none';
  return () => {
    const left = (holds.get(element) ?? 1) - 1;
    holds.set(element, left);
    if (left === 0) element.style.transition = '';
  };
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
      if (!element.animate) continue;

      const release = holdTransition(element, property);
      const animation = element.animate([{ offset: 0, [property]: value, easing }], {
        duration,
        delay,
        fill: 'backwards',
      });
      animation.onfinish = release;
      animation.oncancel = release;
    }
  };
}
