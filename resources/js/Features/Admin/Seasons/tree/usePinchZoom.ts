import { computed, reactive, ref, type Ref } from 'vue';

export const ZOOM = { min: 1, max: 3, step: 0.5 } as const;

export interface ZoomView {
  scale: number;
  x: number;
  y: number;
}

const clamp = (value: number, min: number, max: number) => Math.min(max, Math.max(min, value));

/**
 * Keeps a view scaled about a screen point and never panned past the frame's edges, with the
 * transform origin at the frame's top-left corner.
 */
export function zoomAbout(
  view: ZoomView,
  scale: number,
  focus: { x: number; y: number },
  frame: { width: number; height: number },
): ZoomView {
  const next = clamp(scale, ZOOM.min, ZOOM.max);
  const ratio = next / view.scale;
  return clampView(
    {
      scale: next,
      x: focus.x - (focus.x - view.x) * ratio,
      y: focus.y - (focus.y - view.y) * ratio,
    },
    frame,
  );
}

export function clampView(view: ZoomView, frame: { width: number; height: number }): ZoomView {
  return {
    scale: view.scale,
    x: clamp(view.x, frame.width * (1 - view.scale), 0),
    y: clamp(view.y, frame.height * (1 - view.scale), 0),
  };
}

/** How far a finger or mouse must move before a press becomes a pan rather than a tap. */
const PAN_THRESHOLD = 8;

/**
 * Two fingers pinch and pan the tree, Ctrl + wheel zooms on a desktop, and buttons do both for anyone
 * who can't pinch. Once zoomed in, one finger or the mouse drags the tree around too, unless
 * `canPan` says no (an ornament is being carried); a press that barely moves is still a tap.
 */
export function usePinchZoom(frame: Ref<HTMLElement | null>, canPan: () => boolean = () => true) {
  const view = reactive<ZoomView>({ scale: 1, x: 0, y: 0 });
  const pointers = new Map<number, { x: number; y: number }>();
  /** True from the moment a second finger lands until every finger is up, so no tap fires mid-pinch. */
  const gesturing = ref(false);
  let start: { distance: number; mid: { x: number; y: number }; view: ZoomView } | null = null;
  let pan: { id: number; from: { x: number; y: number }; view: ZoomView; moved: boolean } | null =
    null;

  const box = () =>
    frame.value?.getBoundingClientRect() ?? { left: 0, top: 0, width: 0, height: 0 };
  const local = (event: { clientX: number; clientY: number }) => {
    const rect = box();
    return { x: event.clientX - rect.left, y: event.clientY - rect.top };
  };
  const set = (next: ZoomView) => Object.assign(view, next);

  const pinch = () => {
    const [a, b] = [...pointers.values()];
    return a && b
      ? {
          distance: Math.hypot(a.x - b.x, a.y - b.y),
          mid: { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 },
        }
      : null;
  };

  const endGesture = () => {
    // The click that follows the last finger must not count as a tap on the tree.
    setTimeout(() => {
      gesturing.value = false;
    }, 0);
  };

  const onPointerDown = (event: PointerEvent) => {
    if (
      pan === null &&
      pointers.size === 0 &&
      view.scale > 1.001 &&
      canPan() &&
      (event.pointerType !== 'mouse' || event.button === 0)
    ) {
      pan = { id: event.pointerId, from: local(event), view: { ...view }, moved: false };
    }
    if (event.pointerType !== 'touch') {
      return;
    }
    pointers.set(event.pointerId, local(event));
    const current = pinch();
    if (pointers.size === 2 && current) {
      // A second finger turns a one-finger pan into a pinch.
      pan = null;
      gesturing.value = true;
      start = { ...current, view: { ...view } };
    }
  };

  const onPan = (event: PointerEvent): boolean => {
    if (pan === null || pan.id !== event.pointerId) {
      return false;
    }
    // Released outside the tree: the up never reached us.
    if (event.pointerType === 'mouse' && event.buttons === 0) {
      if (pan.moved) {
        endGesture();
      }
      pan = null;
      return false;
    }
    const at = local(event);
    const [dx, dy] = [at.x - pan.from.x, at.y - pan.from.y];
    if (!pan.moved && Math.hypot(dx, dy) < PAN_THRESHOLD) {
      return true;
    }
    pan.moved = true;
    gesturing.value = true;
    set(clampView({ ...pan.view, x: pan.view.x + dx, y: pan.view.y + dy }, box()));
    return true;
  };

  const onPointerMove = (event: PointerEvent) => {
    if (onPan(event) && pointers.size < 2) {
      return;
    }
    if (!pointers.has(event.pointerId)) {
      return;
    }
    pointers.set(event.pointerId, local(event));
    const current = pinch();
    if (!start || !current || start.distance === 0) {
      return;
    }
    const rect = box();
    const scaled = zoomAbout(
      start.view,
      (start.view.scale * current.distance) / start.distance,
      start.mid,
      rect,
    );
    // The two fingers' midpoint carries the tree along as they move together.
    set(
      clampView(
        {
          ...scaled,
          x: scaled.x + current.mid.x - start.mid.x,
          y: scaled.y + current.mid.y - start.mid.y,
        },
        rect,
      ),
    );
  };

  const onPointerUp = (event: PointerEvent) => {
    if (pan?.id === event.pointerId) {
      pan = null;
    }
    pointers.delete(event.pointerId);
    if (pointers.size < 2) {
      start = null;
    }
    if (pointers.size === 0 && gesturing.value) {
      endGesture();
    }
  };

  const onWheel = (event: WheelEvent) => {
    if (!event.ctrlKey) {
      return;
    }
    event.preventDefault();
    set(zoomAbout(view, view.scale * Math.exp(-event.deltaY * 0.01), local(event), box()));
  };

  const zoomBy = (delta: number) => {
    const rect = box();
    set(zoomAbout(view, view.scale + delta, { x: rect.width / 2, y: rect.height / 2 }, rect));
  };
  const reset = () => set({ scale: 1, x: 0, y: 0 });

  const zoomed = computed(() => view.scale > 1.001);
  const transform = computed(() => `translate(${view.x}px, ${view.y}px) scale(${view.scale})`);

  return {
    view,
    zoomed,
    gesturing,
    transform,
    zoomIn: () => zoomBy(ZOOM.step),
    zoomOut: () => zoomBy(-ZOOM.step),
    reset,
    handlers: {
      pointerdown: onPointerDown,
      pointermove: onPointerMove,
      pointerup: onPointerUp,
      pointercancel: onPointerUp,
      wheel: onWheel,
    },
  };
}
