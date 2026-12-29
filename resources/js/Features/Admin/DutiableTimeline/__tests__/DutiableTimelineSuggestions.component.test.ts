import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import DutiableTimelineSuggestions from '../DutiableTimelineSuggestions.vue';
import type { ParsedRow, TimelineDiagnostic } from '../types';

function makeRow(overrides: Partial<ParsedRow> = {}): ParsedRow {
  return {
    id: 'row-1',
    group_key: 'duty:duty-1',
    duty_id: 'duty-1',
    duty_name: 'Pirmininkas',
    institution_id: 'inst-1',
    institution_name: 'Parlamentas',
    cadence_ids: [],
    cadence_windows: [],
    cadence_threshold_days: 45,
    holder_id: 'u1',
    holder_name: 'Vardas Pavardė',
    holder_photo: null,
    tenant_id: null,
    tenant_shortname: null,
    cadence_id: 'cad-1',
    start_date: '2024-06-01',
    end_date: '2025-06-30',
    via_dutiable_id: null,
    extras: null,
    source: null,
    derived_ids: [],
    is_derived: false,
    editable: true,
    edit_url: '/mano/dutiables/row-1/edit',
    startDate: new Date(2024, 5, 1, 12),
    endDate: new Date(2025, 5, 30, 12),
    ...overrides,
  };
}

function mountPanel(findings: TimelineDiagnostic[], rows = [makeRow()]) {
  return mount(DutiableTimelineSuggestions, {
    props: {
      findings,
      counts: {
        error: findings.filter((f) => f.severity === 'error').length,
        warning: findings.filter((f) => f.severity === 'warning').length,
        info: findings.filter((f) => f.severity === 'info').length,
      },
      rows,
    },
    global: { stubs: commonStubs },
  });
}

const overlap: TimelineDiagnostic = {
  code: 'overlap',
  severity: 'error',
  row_ids: ['row-1'],
  duty_id: 'duty-1',
  detail: { suggested_end: '2025-05-17' },
};

function spans(rowId: string): TimelineDiagnostic {
  return {
    code: 'spans_cadences',
    severity: 'info',
    row_ids: [rowId],
    duty_id: 'duty-1',
    detail: { count: 2, suggested_start: '2023-07-01', suggested_end: '2025-06-30' },
  };
}

describe('DutiableTimelineSuggestions', () => {
  describe('folding the noisy codes', () => {
    /**
     * `spans_cadences` fires on every re-elected member, so on a real institution it is
     * most of the list and none of the news.
     */
    it('folds every spans_cadences finding into one closed line', () => {
      const rows = ['row-1', 'row-2', 'row-3'].map((id) => makeRow({ id }));
      const wrapper = mountPanel(
        rows.map((row) => spans(row.id)),
        rows,
      );

      expect(wrapper.findAll('li')).toHaveLength(1);
      expect(wrapper.text()).toContain('dutiables.timeline.diagnostics.codes.spans_cadences');
      // The count is what tells you how much is behind the fold.
      expect(wrapper.text()).toContain('3');
    });

    it('reveals them on click and hides them again', async () => {
      const rows = ['row-1', 'row-2'].map((id) => makeRow({ id }));
      const wrapper = mountPanel(
        rows.map((row) => spans(row.id)),
        rows,
      );

      await wrapper.find('li button').trigger('click');
      expect(wrapper.findAll('li')).toHaveLength(3);

      await wrapper.find('li button').trigger('click');
      expect(wrapper.findAll('li')).toHaveLength(1);
    });

    /** An open row from an earlier term is usually a re-elected member, not a stale seat. */
    it('folds open-ended rows from earlier cadences too, unchecked', () => {
      const rows = ['row-1', 'row-2'].map((id) => makeRow({ id, end_date: null }));
      const wrapper = mountPanel(
        rows.map((row) => ({
          code: 'open_ended_stale',
          severity: 'info' as const,
          row_ids: [row.id],
          duty_id: 'duty-1',
          detail: { suggested_end: '2025-06-30' },
        })),
        rows,
      );

      expect(wrapper.findAll('li')).toHaveLength(1);
      expect(wrapper.text()).toContain('dutiables.timeline.diagnostics.codes.open_ended_stale');

      const apply = wrapper
        .findAll('button')
        .find((button) => button.text().includes('apply_selected'))!;
      expect(apply.attributes('disabled')).toBeDefined();
    });

    it('leaves the codes that are actually worth reading unfolded', () => {
      const wrapper = mountPanel([overlap, spans('row-1')]);

      // The overlap keeps its own row; only the spans finding is behind a disclosure.
      expect(wrapper.findAll('li')).toHaveLength(2);
      expect(wrapper.text()).toContain('dutiables.timeline.diagnostics.codes.overlap');
    });
  });

  it('says nothing was found when there is nothing to fix', () => {
    expect(mountPanel([]).text()).toContain('dutiables.timeline.diagnostics.empty');
  });

  it('names the row a finding is about, not just the code', () => {
    expect(mountPanel([overlap]).text()).toContain('Vardas Pavardė');
  });

  /** The point of the rewrite: a bare code never said what "Fix" would write. */
  it('shows the dates the fix would write', () => {
    expect(mountPanel([overlap]).text()).toContain(
      'dutiables.timeline.diagnostics.detail.end_move',
    );
  });

  it('explains why derived term dates need attention', () => {
    const wrapper = mountPanel([
      {
        code: 'ex_officio_drift',
        severity: 'warning',
        row_ids: ['row-1'],
      },
    ]);

    expect(wrapper.text()).toContain('dutiables.timeline.diagnostics.detail.ex_officio_drift');
  });

  it('pre-checks errors and applies them as one batch', async () => {
    const wrapper = mountPanel([overlap]);

    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('apply_selected'))!
      .trigger('click');

    expect(wrapper.emitted('apply')?.[0]?.[0]).toEqual([
      { type: 'set_dates', row_ids: ['row-1'], end_date: '2025-05-17' },
    ]);
  });

  it('leaves an informational finding unchecked, so applying does nothing by default', async () => {
    const wrapper = mountPanel([
      {
        code: 'off_cadence',
        severity: 'info',
        row_ids: ['row-1'],
        duty_id: 'duty-1',
        detail: { cadence_id: 'cad-1', drift_days: { start: 30 } },
      },
    ]);

    const apply = wrapper
      .findAll('button')
      .find((button) => button.text().includes('apply_selected'))!;

    expect(apply.attributes('disabled')).toBeDefined();
  });

  /** Its fix clears the end date, which reopens access — so the admin opts in. */
  it('leaves an inverted row unchecked even though it is an error', () => {
    const wrapper = mountPanel([
      { code: 'inverted', severity: 'error', row_ids: ['row-1'], duty_id: 'duty-1' },
    ]);

    const apply = wrapper
      .findAll('button')
      .find((button) => button.text().includes('apply_selected'))!;

    expect(apply.attributes('disabled')).toBeDefined();
  });

  it('batches every checked finding into one operation list', async () => {
    const second: TimelineDiagnostic = {
      code: 'overlap',
      severity: 'error',
      row_ids: ['row-2'],
      duty_id: 'duty-1',
      detail: { suggested_end: '2025-06-30' },
    };

    const wrapper = mountPanel([overlap, second], [makeRow(), makeRow({ id: 'row-2' })]);

    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('apply_selected'))!
      .trigger('click');

    expect(wrapper.emitted('apply')?.[0]?.[0]).toHaveLength(2);
  });

  it('focuses the rows a finding names when its label is clicked', async () => {
    const wrapper = mountPanel([overlap]);

    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('overlap'))!
      .trigger('click');

    expect(wrapper.emitted('focus')?.[0]).toEqual([['row-1']]);
  });
});
