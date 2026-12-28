import type { InertiaForm } from '@inertiajs/vue3';
import { describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, reactive } from 'vue';

import {
  createSaveQueue,
  createVote,
  useAgendaItemAutosave,
  type AgendaItemFormData,
  type EditableVote,
} from '../useAgendaItemAutosave';

interface PatchOptions {
  onSuccess: (page?: { props: { flash: { data: unknown; error?: string } } }) => void;
  onFinish: () => void;
}

/** Just enough of an Inertia form to drive one request at a time by hand. */
function fakeForm() {
  const requests: PatchOptions[] = [];
  const form = reactive({
    type: null as AgendaItemFormData['type'],
    votes: [] as EditableVote[],
    isDirty: false,
    processing: false,
    data() {
      return { type: form.type, votes: form.votes };
    },
    transform() {
      return form;
    },
    defaults: vi.fn(),
    patch: vi.fn((_url: string, options: PatchOptions) => {
      form.processing = true;
      requests.push(options);
    }),
  });

  const respond = (success = true, flashData: unknown = null) => {
    const options = requests.at(-1)!;
    if (success) {
      options.onSuccess({ props: { flash: { data: flashData } } });
    }
    form.processing = false;
    options.onFinish();
  };

  return { form, requests, respond };
}

const setup = () => {
  const fake = fakeForm();
  const scope = effectScope();
  const autosave = scope.run(() =>
    useAgendaItemAutosave(fake.form as unknown as InertiaForm<AgendaItemFormData>, 'item-1'),
  )!;

  return { ...fake, autosave };
};

describe('useAgendaItemAutosave', () => {
  it('sends the template only when it changed, so a stale tab cannot undo a conversion', () => {
    const { form, respond } = fakeForm();
    Object.assign(form, { template: null, template_data: { full_name: 'Minerva Makgonagal' } });
    const live = form as unknown as AgendaItemFormData;
    form.data = (() => ({
      type: live.type,
      votes: live.votes,
      template: live.template,
      template_data: live.template_data,
    })) as typeof form.data;
    const autosave = effectScope().run(() =>
      useAgendaItemAutosave(form as unknown as InertiaForm<AgendaItemFormData>, 'item-1'),
    )!;
    let payload: Record<string, unknown> = {};
    form.transform = ((callback: (data: Record<string, unknown>) => Record<string, unknown>) => {
      payload = callback(form.data());
      return form;
    }) as typeof form.transform;

    form.type = 'voting';
    form.isDirty = true;
    autosave.submit();
    expect(payload).not.toHaveProperty('template');
    expect(payload).not.toHaveProperty('template_data');
    respond();

    Object.assign(form, { template: 'staff_evaluation' });
    autosave.submit();
    expect(payload).toMatchObject({
      template: 'staff_evaluation',
      template_data: { full_name: 'Minerva Makgonagal' },
    });
    respond();

    autosave.submit();
    expect(payload).not.toHaveProperty('template');
    expect(payload).not.toHaveProperty('template_data');
    respond();

    Object.assign(form, {
      template_data: { full_name: 'Minerva Makgonagal', student_opinion: 'Aiškios paskaitos' },
    });
    autosave.submit();
    expect(payload.template_data).toEqual({ student_opinion: 'Aiškios paskaitos' });
  });

  it('never posts a templated title, and takes the server’s one when the template is removed', () => {
    const personal = 'Minerva Makgonagal — profesorius (atestacija)';
    const { form } = fakeForm();
    Object.assign(form, {
      title: { lt: personal, en: '' },
      public_title: { lt: '', en: '' },
      is_private: false,
      template: 'staff_evaluation',
      template_data: { full_name: 'Minerva Makgonagal' },
    });
    const live = form as unknown as AgendaItemFormData;
    form.data = (() => ({
      title: live.title,
      public_title: live.public_title,
      is_private: live.is_private,
      type: live.type,
      votes: live.votes,
      template: live.template,
      template_data: live.template_data,
    })) as typeof form.data;
    let payload: Record<string, unknown> = {};
    form.transform = ((callback: (data: unknown) => Record<string, unknown>) => {
      payload = callback(form.data());
      return form;
    }) as typeof form.transform;
    const autosave = effectScope().run(() =>
      useAgendaItemAutosave(form as unknown as InertiaForm<AgendaItemFormData>, 'item-1'),
    )!;
    const respondWith = (agendaItem: unknown) => {
      const options = form.patch.mock.calls.at(-1)![1];
      options.onSuccess({ props: { flash: { data: null }, agendaItem } } as never);
      form.processing = false;
      options.onFinish();
    };

    live.type = 'informational';
    autosave.submit();
    expect(payload).not.toHaveProperty('title');
    expect(payload).not.toHaveProperty('template_data');
    respondWith({
      id: 'item-1',
      title: { lt: personal },
      type: 'informational',
      template: 'staff_evaluation',
      template_data: { full_name: 'Minerva Makgonagal' },
    });

    Object.assign(live, { template: null, template_data: null });
    autosave.submit();
    respondWith({
      id: 'item-1',
      type: 'informational',
      title: { lt: 'Uždaras klausimas' },
      public_title: { lt: 'Uždaras klausimas' },
      is_private: true,
    });
    expect(live.title.lt).toBe('Uždaras klausimas');
    expect(live.is_private).toBe(true);
    expect(form.patch).toHaveBeenCalledTimes(2);

    live.type = 'deferred';
    autosave.submit();
    expect(JSON.stringify(payload)).not.toContain('Makgonagal');
  });

  it('leaves the given deferred props out of the reload after a save, so their panels keep the scroll', () => {
    const { form } = fakeForm();
    const autosave = effectScope().run(() =>
      useAgendaItemAutosave(form as unknown as InertiaForm<AgendaItemFormData>, 'item-1', 700, [
        'goalLinks',
      ]),
    )!;

    form.type = 'voting';
    form.isDirty = true;
    autosave.submit();

    expect(form.patch).toHaveBeenCalledWith(
      expect.any(String),
      expect.objectContaining({ preserveScroll: true, except: ['goalLinks'] }),
    );
  });

  it('navigates only after a save that was already in flight has landed', () => {
    const { form, autosave, respond } = setup();
    const navigate = vi.fn();

    form.type = 'voting';
    form.isDirty = true;
    autosave.submit();
    autosave.saveThen(navigate);

    expect(navigate).not.toHaveBeenCalled();

    respond();

    expect(navigate).toHaveBeenCalledOnce();
  });

  it('saves again an edit made while the previous save was in flight, before navigating', () => {
    const { form, autosave, respond, requests } = setup();
    const navigate = vi.fn();

    form.type = 'voting';
    form.isDirty = true;
    autosave.submit();

    form.type = 'informational';
    autosave.saveThen(navigate);
    respond();

    expect(requests).toHaveLength(2);
    expect(navigate).not.toHaveBeenCalled();

    respond();

    expect(navigate).toHaveBeenCalledOnce();
    expect(form.defaults).toHaveBeenLastCalledWith({ type: 'informational', votes: [] });
  });

  it('stays on a save the server rejected', () => {
    const { form, autosave, respond } = setup();
    const navigate = vi.fn();

    form.type = 'voting';
    form.isDirty = true;
    autosave.saveThen(navigate);
    respond(false);

    expect(navigate).not.toHaveBeenCalled();
  });

  it('keeps the ids the server gave new votes, so the next save updates them instead of recreating them', () => {
    const { form, autosave, respond, requests } = setup();
    form.votes = [{ ...createVote(), id: 'vote-old' }, createVote()];
    form.isDirty = true;
    autosave.submit();

    respond(true, { voteIds: ['vote-old', 'vote-new'] });

    expect(form.votes.map((vote) => vote.id)).toEqual(['vote-old', 'vote-new']);
    expect(form.defaults).toHaveBeenLastCalledWith(
      expect.objectContaining({
        votes: [
          expect.objectContaining({ id: 'vote-old' }),
          expect.objectContaining({ id: 'vote-new' }),
        ],
      }),
    );
    expect(requests).toHaveLength(1);
  });

  it('gives a vote added while a save was in flight no id of its own, and saves it next', () => {
    const { form, autosave, respond, requests } = setup();
    form.votes = [createVote()];
    form.isDirty = true;
    autosave.submit();

    form.votes.push(createVote());
    respond(true, { voteIds: ['vote-first'] });

    expect(form.votes.map((vote) => vote.id)).toEqual(['vote-first', null]);
    expect(requests).toHaveLength(2);
  });

  it('sends of a saved vote only the answer given here, and the order only when it changed', () => {
    const { form } = fakeForm();
    const [first, second] = [
      { ...createVote(), id: 'a', order: 0 },
      { ...createVote(), id: 'b', order: 1 },
    ];
    form.votes = [first, second];
    let payload: { votes?: unknown[] } = {};
    form.transform = ((callback: (data: unknown) => typeof payload) => {
      payload = callback(form.data());
      return form;
    }) as unknown as typeof form.transform;
    const autosave = effectScope().run(() =>
      useAgendaItemAutosave(form as unknown as InertiaForm<AgendaItemFormData>, 'item-1'),
    )!;

    form.votes[0]!.decision = 'positive';
    form.votes[0]!.title = { lt: 'Pirmas', en: '' };
    autosave.submit();
    expect(payload.votes).toEqual([
      { id: 'a', decision: 'positive', title: { lt: 'Pirmas' } },
      { id: 'b' },
    ]);

    form.processing = false;
    form.votes.reverse();
    autosave.submit();
    expect(payload.votes).toMatchObject([
      { id: 'b', order: 0 },
      { id: 'a', order: 1 },
    ]);
  });

  it('sends only the changed fields, and names the votes it knew', () => {
    const { form } = fakeForm();
    form.votes = [
      { ...createVote(), id: 'vote-1' },
      { ...createVote(), id: 'vote-2' },
    ];
    let payload: Record<string, unknown> = {};
    form.transform = ((callback: (data: unknown) => Record<string, unknown>) => {
      payload = callback(form.data());
      return form;
    }) as typeof form.transform;
    const autosave = effectScope().run(() =>
      useAgendaItemAutosave(form as unknown as InertiaForm<AgendaItemFormData>, 'item-1'),
    )!;

    form.votes = form.votes.slice(0, 1);
    form.isDirty = true;
    autosave.submit();

    expect(payload).toEqual({
      votes: [expect.objectContaining({ id: 'vote-1', order: 0 })],
      known_vote_ids: ['vote-1', 'vote-2'],
    });
  });

  it('says a refused save failed, tells whoever was leaving, and saves on the next try', () => {
    const { form, autosave, respond } = setup();
    const [saved, failed] = [vi.fn(), vi.fn()];
    form.isDirty = true;
    autosave.saveThen(saved, failed);
    respond(false);

    expect(failed).toHaveBeenCalledOnce();
    expect(autosave.saveStatus.value).toBe('failed');

    autosave.saveThen(saved);
    form.isDirty = false;
    respond();
    expect(saved).toHaveBeenCalledOnce();
    expect(autosave.saveStatus.value).toBe('saved');
  });

  it('treats a redirect with an error message as a refused save', () => {
    const { form, requests, autosave } = setup();
    const saved = vi.fn();
    form.isDirty = true;
    autosave.saveThen(saved);
    requests[0]!.onSuccess({
      props: { flash: { data: null, error: 'Vote does not belong to this agenda item.' } },
    });
    form.processing = false;
    requests[0]!.onFinish();

    expect(saved).not.toHaveBeenCalled();
    expect(autosave.saveStatus.value).toBe('failed');
  });

  it('drops a waiting save when its row is gone, and lets the next one through', () => {
    const queue = createSaveQueue();
    const [first, gone, last] = [fakeForm(), fakeForm(), fakeForm()].map((fake, index) => {
      const scope = effectScope();
      return {
        ...fake,
        scope,
        autosave: scope.run(() =>
          useAgendaItemAutosave(
            fake.form as unknown as InertiaForm<AgendaItemFormData>,
            `item-${index}`,
            700,
            [],
            queue,
          ),
        )!,
      };
    });
    [first, gone, last].forEach((row) => row!.autosave.submit());
    gone!.scope.stop();
    first!.respond();

    expect(gone!.requests).toHaveLength(0);
    expect(last!.requests).toHaveLength(1);
  });

  it('saves the items of one page in turn, as a second visit would cancel the first', () => {
    const queue = createSaveQueue();
    const [first, second] = [fakeForm(), fakeForm()].map((fake, index) => ({
      ...fake,
      autosave: effectScope().run(() =>
        useAgendaItemAutosave(
          fake.form as unknown as InertiaForm<AgendaItemFormData>,
          `item-${index}`,
          700,
          [],
          queue,
        ),
      )!,
    }));

    first!.autosave.submit();
    second!.autosave.submit();
    expect(second!.requests).toHaveLength(0);

    first!.respond(false);
    expect(second!.requests).toHaveLength(1);
  });
});
