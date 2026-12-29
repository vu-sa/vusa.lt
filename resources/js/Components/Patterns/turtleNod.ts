/** In ms: what counts as recent, how long a hit pulls the head down, and the shortest time between nods. */
const MEMORY = 600;
const PULL = 180;
const PAUSE = 400;

/** How far the bass must rise above its recent average to be a hit. */
const HIT = 0.12;

/** How readily the head follows, per second; critically damped, so it never jerks or bounces. */
const EAGERNESS = 12;
const MAX_STEP = 34;

/**
 * Turns the bass, frame by frame, into a nod of 0–1. Each hit starts one whole nod of the same shape: following the
 * bass itself twitches with every flicker of it. A steady hum or a pause leaves the head still.
 */
export function createTurtleNod() {
  let average: number | undefined;
  let sinceHit = Infinity;
  let nod = 0;
  let speed = 0;

  return (bass: number, delta: number): number => {
    average ??= bass;
    sinceHit += delta;
    if (bass - average > HIT && sinceHit >= PAUSE) sinceHit = 0;
    average += (bass - average) * (1 - Math.exp(-delta / MEMORY));

    const seconds = Math.min(delta, MAX_STEP) / 1000;
    const target = sinceHit < PULL ? 1 : 0;
    speed += (EAGERNESS ** 2 * (target - nod) - 2 * EAGERNESS * speed) * seconds;
    nod = Math.min(1, Math.max(0, nod + speed * seconds));
    return nod;
  };
}
