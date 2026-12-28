import type { InertiaForm } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { computed, onScopeDispose, ref, type MaybeRefOrGetter } from 'vue';

import { apiRequest } from './apiRequest';
import { isTranslated, mergeAgendaItem, sameValue } from './mergeAgendaItem';

export type VoteValue = 'positive' | 'negative' | 'neutral' | null;

/**
 * A Spatie-translatable field as the editor holds it. Read-only surfaces receive the
 * already-localized string instead (`App.Entities.*`), so this shape stays local to the
 * editor, which is the only place that writes translations.
 */
export interface TranslatedField {
  lt: string;
  en: string;
}

/** Server-shaped translations (`toFullArray()`) coerced into a complete `{lt, en}` pair. */
export function toTranslatedField(value: unknown): TranslatedField {
  // Spatie hands back `[]` for a field that has never been set in any locale.
  if (typeof value === 'object' && value !== null && !Array.isArray(value)) {
    const record = value as Record<string, unknown>;

    return {
      lt: typeof record.lt === 'string' ? record.lt : '',
      en: typeof record.en === 'string' ? record.en : '',
    };
  }

  return { lt: typeof value === 'string' ? value : '', en: '' };
}

export interface EditableVote {
  id?: string | null;
  is_main?: boolean;
  is_consensus?: boolean;
  title: TranslatedField;
  note: TranslatedField;
  student_vote?: VoteValue;
  decision?: VoteValue;
  student_benefit?: VoteValue;
  order?: number;
}

/** A blank vote; marking one as main is the editor's choice (see getOutcomeVotes()). */
export function createVote(): EditableVote {
  return {
    id: null,
    is_main: false,
    is_consensus: false,
    title: { lt: '', en: '' },
    note: { lt: '', en: '' },
    student_vote: null,
    decision: null,
    student_benefit: null,
  };
}

export interface AgendaItemFormData {
  title: TranslatedField;
  type: 'voting' | 'informational' | 'deferred' | 'break' | 'withdrawn' | null;
  is_private: boolean;
  public_title: TranslatedField;
  brought_by_students: boolean;
  student_position: TranslatedField;
  description: TranslatedField;
  /** Timetable slot as `HH:MM`; null when the body did not schedule per-item times. */
  start_time: string | null;
  end_time: string | null;
  votes: EditableVote[];
  /** `AgendaItemTemplate` value; a templated item edits `template_data` instead of the free-text fields. */
  template: string | null;
  template_data: Record<string, string | null> | null;
}

/** The item as the server sends it to an editor: every translation, with its votes. */
export interface EditableAgendaItemSource {
  title?: unknown;
  public_title?: unknown;
  student_position?: unknown;
  description?: unknown;
  is_private?: boolean | null;
  type?: string | null;
  brought_by_students?: boolean | null;
  start_time?: string | null;
  end_time?: string | null;
  template?: string | null;
  template_data?: Record<string, string | null> | null;
  votes?: Array<{
    id?: string | null;
    is_main?: boolean | null;
    is_consensus?: boolean | null;
    title?: unknown;
    note?: unknown;
    student_vote?: string | null;
    decision?: string | null;
    student_benefit?: string | null;
    order?: number | null;
  }>;
}

export function agendaItemFormData(item: EditableAgendaItemSource): AgendaItemFormData {
  return {
    title: toTranslatedField(item.title),
    is_private: item.is_private ?? false,
    public_title: toTranslatedField(item.public_title),
    type: (item.type ?? null) as AgendaItemFormData['type'],
    brought_by_students: item.brought_by_students ?? false,
    student_position: toTranslatedField(item.student_position),
    description: toTranslatedField(item.description),
    // The columns are TIME (`HH:MM:SS`); the inputs and the validator both speak `HH:MM`.
    start_time: item.start_time ? String(item.start_time).slice(0, 5) : null,
    end_time: item.end_time ? String(item.end_time).slice(0, 5) : null,
    template: item.template ?? null,
    template_data: item.template_data ?? null,
    votes: (item.votes ?? []).map((vote): EditableVote => ({
      id: vote.id,
      is_main: vote.is_main ?? false,
      is_consensus: vote.is_consensus ?? false,
      title: toTranslatedField(vote.title),
      note: toTranslatedField(vote.note),
      student_vote: (vote.student_vote ?? null) as VoteValue,
      decision: (vote.decision ?? null) as VoteValue,
      student_benefit: (vote.student_benefit ?? null) as VoteValue,
      order: vote.order ?? 0,
    })),
  };
}

export type SaveStatus = 'idle' | 'saving' | 'saved' | 'dirty' | 'failed';

/** Runs a save when its turn comes; `done` lets the next one start. */
export type SaveQueue = (save: (done: () => void) => void) => void;

/** For a page that saves several items: Inertia drops the visit in flight when another one starts. */
export function createSaveQueue(): SaveQueue {
  const waiting: Array<(done: () => void) => void> = [];
  let running = false;
  const next = () => {
    const save = waiting.shift();
    running = save !== undefined;
    save?.(next);
  };

  return (save) => {
    waiting.push(save);
    if (!running) next();
  };
}

/**
 * Give votes created by a save the ids the server assigned (in payload order), or the next
 * autosave sends them without an id and the server recreates them.
 */
function adoptCreatedVoteIds(
  baseline: AgendaItemFormData,
  sentVotes: EditableVote[],
  voteIds: unknown,
): void {
  if (!Array.isArray(voteIds)) {
    return;
  }

  sentVotes.forEach((vote, index) => {
    const id = voteIds[index];
    if (vote.id || typeof id !== 'string') {
      return;
    }
    baseline.votes[index]!.id = id;
    // A vote removed meanwhile is detached here, and the next save deletes it by leaving it out.
    vote.id = id;
  });
}

/** What differs from `before`, down to a single language, so a save never repeats a colleague's old text. */
function changedFields(before: object, after: object): Record<string, unknown> {
  const from = before as Record<string, unknown>;

  return Object.fromEntries(
    Object.entries(after)
      .filter(([key, value]) => !sameValue(value, from[key]))
      .map(([key, value]) => [
        key,
        isTranslated(value) && isTranslated(from[key]) ? changedFields(from[key], value) : value,
      ]),
  );
}

/** Every vote stays listed, so the server can tell a removed one; a saved vote carries only its changes. */
function votesPayload(before: EditableVote[], votes: EditableVote[]): Array<Partial<EditableVote>> {
  const known = new Map(before.filter((vote) => vote.id).map((vote) => [vote.id, vote]));
  const reordered = !sameValue(
    before.map((vote) => vote.id),
    votes.map((vote) => vote.id),
  );

  return votes.map((vote, index) => {
    const saved = vote.id ? known.get(vote.id) : undefined;
    if (!saved) return { ...vote, order: index };

    return {
      ...changedFields({ ...saved, order: 0 }, { ...vote, order: 0 }),
      id: vote.id,
      ...(reordered ? { order: index } : {}),
    };
  });
}

/**
 * Debounced auto-save for the agenda item editor.
 *
 * `flush()` performs an immediate save of any pending changes — call it before
 * navigating away so edits are not lost.
 */
export function useAgendaItemAutosave(
  form: InertiaForm<AgendaItemFormData>,
  agendaItemId: string,
  debounceMs: MaybeRefOrGetter<number> = 1500,
  /** Deferred props a save cannot change: reloading them swaps their panels for skeletons and loses the scroll. */
  except: string[] = [],
  queue: SaveQueue = (save) => save(() => {}),
) {
  const lastSavedAt = ref<Date | null>(null);
  /** Callbacks waiting for the save in flight (and any edits made during it) to land. */
  const pending: Array<{ saved: () => void; failed?: () => void }> = [];
  const failed = ref(false);
  let queued = false;
  let disposed = false;
  onScopeDispose(() => (disposed = true));

  const copy = (data: AgendaItemFormData) => JSON.parse(JSON.stringify(data)) as AgendaItemFormData;
  /** What the server is known to hold; every save sends only what differs from it. */
  let saved = copy(form.data());

  const differs = (from: AgendaItemFormData) => {
    const data = form.data();

    return (Object.keys(data) as Array<keyof AgendaItemFormData>).some(
      (key) => !sameValue(data[key], from[key]),
    );
  };

  const payload = (data: AgendaItemFormData): Record<string, unknown> => {
    const changed = changedFields(saved, data);

    if ('votes' in changed) {
      changed.votes = votesPayload(saved.votes, data.votes);
      changed.known_vote_ids = saved.votes.flatMap((vote) => vote.id ?? []);
    }
    if (data.template) {
      // The server builds a templated title.
      delete changed.title;
      if ('template' in changed) {
        changed.template_data = data.template_data;
      } else if (changed.template_data) {
        changed.template_data = Object.fromEntries(
          Object.entries(data.template_data ?? {}).filter(
            ([key, value]) => !sameValue(value, saved.template_data?.[key]),
          ),
        );
        if (!Object.keys(changed.template_data as object).length) {
          delete changed.template_data;
        }
      }
    } else {
      delete changed.template_data;
    }

    return changed;
  };

  /** Takes in the item as the server now has it, keeping edits made here. */
  const adoptServer = (item: unknown) => {
    if (
      typeof item !== 'object' ||
      item === null ||
      (item as { id?: unknown }).id !== agendaItemId
    ) {
      return;
    }

    const merged = mergeAgendaItem(
      saved,
      form.data(),
      agendaItemFormData(item as EditableAgendaItemSource),
    );
    saved = copy(merged.baseline);
    form.defaults(copy(merged.baseline));
    Object.assign(form, merged.form);
  };

  const submit = (onSaved?: () => void, onFailed?: () => void) => {
    if (onSaved) {
      pending.push({ saved: onSaved, failed: onFailed });
    }

    if (form.processing || queued) {
      return;
    }

    queued = true;
    queue(send);
  };

  const send = (done: () => void) => {
    queued = false;
    // Its row went away while it waited, e.g. a colleague deleted the item.
    if (disposed) {
      done();
      return;
    }
    failed.value = false;
    // Edits made while the request is in flight must stay dirty, so the saved
    // snapshot — not the form as it is on success — becomes the new baseline.
    const sent = copy(form.data());
    const sentVotes = [...form.votes];
    let succeeded = false;

    form.transform(payload).patch(route('agendaItems.update', agendaItemId), {
      preserveScroll: true,
      preserveState: true,
      except,
      onSuccess: (page) => {
        // A 403 comes back as a redirect with an error message, which Inertia counts as a success.
        if (page.props.flash?.error) return;
        succeeded = true;
        const flashData = page.props.flash?.data;
        if (flashData && typeof flashData === 'object' && 'voteIds' in flashData) {
          adoptCreatedVoteIds(sent, sentVotes, flashData.voteIds);
        }
        saved = sent;
        form.defaults(copy(sent));
        // A conversion makes the server replace the title and privacy; a colleague may have changed the rest.
        adoptServer(page.props.agendaItem);
        lastSavedAt.value = new Date();
      },
      onFinish: () => {
        if (!succeeded) {
          // A rejected save stays on screen with its errors; never navigate away from it.
          failed.value = true;
          pending.splice(0).forEach((waiting) => waiting.failed?.());
        } else if (differs(saved)) {
          submit();
        } else {
          pending.splice(0).forEach((waiting) => waiting.saved());
        }
        done();
      },
    });
  };

  const hasPending = () => form.isDirty || form.processing;

  /**
   * Persist any pending changes, then run `callback` — including when a save is
   * already in flight. Used to flush edits before navigating away; `onFailed` runs instead when the server refused.
   */
  const saveThen = (callback: () => void, onFailed?: () => void) => {
    if (hasPending()) {
      submit(callback, onFailed);
      return;
    }

    callback();
  };

  /** For the browser's Back, which cancels the visit in flight and cannot be held: sends what is left on its own. */
  const sendNow = () => {
    const changes = payload(form.data());
    if (Object.keys(changes).length) {
      void apiRequest(route('agendaItems.update', agendaItemId), {
        method: 'PATCH',
        body: changes,
        keepalive: true,
      });
    }
  };

  watchDebounced(
    () => form.data(),
    () => {
      if (!form.isDirty || form.processing) {
        return;
      }
      submit();
    },
    { debounce: debounceMs, deep: true },
  );

  const flush = () => {
    if (form.isDirty && !form.processing) {
      submit();
    }
  };

  const saveStatus = computed<SaveStatus>(() => {
    if (form.processing) {
      return 'saving';
    }
    if (form.isDirty) {
      return failed.value ? 'failed' : 'dirty';
    }
    if (lastSavedAt.value) {
      return 'saved';
    }
    return 'idle';
  });

  return { lastSavedAt, saveStatus, submit, flush, saveThen, sendNow, hasPending, adoptServer };
}
