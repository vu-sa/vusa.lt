import { usePage } from '@inertiajs/vue3';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, reactive } from 'vue';

import { createMockPage } from '@/tests/helpers/createMockPage';

import {
  clearTrail,
  enterAgendaItem,
  enterInstitution,
  enterKnowledgeRecord,
  enterLearningStep,
  enterMeeting,
  useRecordTrail,
} from '../useRecordTrail';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const loadedTranslations = vi.hoisted((): Record<string, string> => ({}));
vi.mock('laravel-vue-i18n', () => ({
  trans: (key: string, replace: Record<string, string> = {}) =>
    Object.entries(replace).reduce(
      (text, [name, value]) => text.replace(`:${name}`, value),
      loadedTranslations[key] ?? key,
    ),
}));

const senatas = { id: 'senatas', name: 'Vilniaus universiteto senatas' };
const taryba = { id: 'taryba', name: 'Vilniaus universiteto taryba' };
const meeting = { id: 'm1', start_time: '2026-09-12T10:00:00', institutions: [senatas] };
const jointMeeting = {
  id: 'm2',
  start_time: '2026-09-20T10:00:00',
  institutions: [senatas, taryba],
};

const page = reactive({ ...createMockPage(), component: 'Admin/Representation/ShowMeeting' });

function mountTrail() {
  return effectScope().run(() => useRecordTrail())!;
}

describe('useRecordTrail', () => {
  afterEach(() => vi.restoreAllMocks());

  beforeEach(() => {
    clearTrail();
    page.component = 'Admin/Representation/ShowMeeting';
    vi.mocked(usePage).mockReturnValue(page as ReturnType<typeof usePage>);
  });

  it('builds the whole trail walking from an institution down to an agenda item', () => {
    const { crumbFor } = mountTrail();

    enterInstitution(senatas);
    enterMeeting(meeting);
    enterAgendaItem({ id: 'a1', title: 'Dėl studijų programų' }, 3, meeting);

    expect(crumbFor('institucijos')).toMatchObject({
      href: '/mocked-route/institutions.show?institution=senatas',
      label: senatas.name,
    });
    expect(crumbFor('posedziai')).toMatchObject({
      href: '/mocked-route/meetings.show?meeting=m1',
      label: '2026-09-12',
    });
    expect(crumbFor('darbotvarkes_klausimai')).toMatchObject({
      href: '/mocked-route/agendaItems.show?agendaItem=a1',
      title: 'Dėl studijų programų',
    });
    expect(crumbFor('apzvalga')).toBeUndefined();
  });

  it('uses a learning step as the Mano kelias crumb and forgets it on leaving the record', async () => {
    page.component = 'Admin/Learning/ShowLearningStep';
    const { crumbFor } = mountTrail();
    const routeSpy = vi.spyOn(globalThis, 'route');

    enterLearningStep({ id: 42, title: 'Pasiruošk posėdžiui' });

    expect(routeSpy).toHaveBeenCalledWith('learningSteps.show', 42);
    expect(crumbFor('kelias')).toEqual({
      id: '42',
      href: '/mocked-route/learningSteps.show',
      label: 'Pasiruošk posėdžiui',
      title: 'Pasiruošk posėdžiui',
    });

    page.component = 'Admin/Learning/Documents';
    await nextTick();

    expect(crumbFor('kelias')).toBeUndefined();
  });

  it('uses a Wiki article as the Rodyklė crumb', () => {
    page.component = 'Admin/Knowledge/ShowKnowledgeItem';
    const { crumbFor } = mountTrail();
    const record = { id: 'k1', title: 'Kvorumas', href: '/mano/knowledge/items/k1' };

    enterKnowledgeRecord(record);

    expect(crumbFor('rodykle')).toEqual({ ...record, label: record.title });
    expect(crumbFor('wiki')).toBeUndefined();
  });

  it('names the agenda item crumb with translations that arrive after it was entered', () => {
    const { crumbFor } = mountTrail();

    enterAgendaItem({ id: 'a1', title: 'Dėl studijų programų' }, 3, meeting);
    loadedTranslations['shell.trail.agenda_item'] = ':position punktas';

    expect(crumbFor('darbotvarkes_klausimai')?.label).toBe('3 punktas');
  });

  it('derives the parents when an agenda item is opened directly', () => {
    const { crumbFor } = mountTrail();

    enterAgendaItem({ id: 'a1', title: 'Dėl studijų programų' }, 3, meeting);

    expect(crumbFor('institucijos')?.id).toBe('senatas');
    expect(crumbFor('posedziai')?.id).toBe('m1');
  });

  it('remembers the agenda item after stepping back up to its meeting and institution', () => {
    const { crumbFor } = mountTrail();

    enterAgendaItem({ id: 'a1', title: 'Dėl studijų programų' }, 3, meeting);
    enterMeeting(meeting);
    enterInstitution(senatas);

    expect(crumbFor('posedziai')?.id).toBe('m1');
    expect(crumbFor('darbotvarkes_klausimai')?.id).toBe('a1');
  });

  it('drops the children that do not belong to a newly opened record', () => {
    const { crumbFor } = mountTrail();

    enterAgendaItem({ id: 'a1', title: 'Dėl studijų programų' }, 3, meeting);
    enterMeeting(jointMeeting);

    expect(crumbFor('darbotvarkes_klausimai')).toBeUndefined();

    enterInstitution(taryba);

    expect(crumbFor('posedziai')?.id).toBe('m2');

    enterInstitution({ id: 'kita', name: 'Kita institucija' });

    expect(crumbFor('posedziai')).toBeUndefined();
  });

  it('keeps the institution the user came through on a joint meeting', () => {
    const { crumbFor } = mountTrail();

    enterInstitution(taryba);
    enterMeeting(jointMeeting);

    expect(crumbFor('institucijos')?.id).toBe('taryba');
  });

  it('forgets the trail once the user leaves the record pages', async () => {
    const { crumbFor } = mountTrail();

    enterMeeting(meeting);
    page.component = 'Admin/Representation/IndexMeeting';
    await nextTick();

    expect(crumbFor('posedziai')).toBeUndefined();
    expect(crumbFor('institucijos')).toBeUndefined();
  });
});
