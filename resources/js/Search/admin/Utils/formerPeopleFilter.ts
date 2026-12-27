/** Leaves out people whose last term has ended; `last_term_day` is that day at midnight UTC. */
export function withoutFormerPeople(today = new Date()): string {
  return `last_term_day:>=${Date.UTC(today.getFullYear(), today.getMonth(), today.getDate()) / 1000}`;
}
