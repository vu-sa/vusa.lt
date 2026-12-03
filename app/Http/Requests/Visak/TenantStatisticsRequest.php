<?php

namespace App\Http\Requests\Visak;

use App\Models\Cadence;
use App\Services\RepMetricReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantStatisticsRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'cadence_id' => ['nullable', 'string', Rule::exists(Cadence::class, 'id')->whereNull('institution_id')],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', Rule::when($this->filled('from'), 'after_or_equal:from')],
            'tenant_ids' => ['nullable', 'array'],
            'tenant_ids.*' => ['integer'],
            'type_ids' => ['nullable', 'array'],
            'type_ids.*' => ['integer'],
        ];
    }

    /** @return list<int> */
    public function typeIds(): array
    {
        return array_values(array_map(intval(...), $this->validated('type_ids') ?? []));
    }

    /**
     * Without any global cadence, the default period is the last 12 months.
     *
     * @return array{cadence: Cadence|null, from: CarbonImmutable, to: CarbonImmutable}
     */
    public function period(): array
    {
        $today = CarbonImmutable::today('Europe/Vilnius');
        $ladder = Cadence::query()->globalLadder();
        $cadenceId = $this->validated('cadence_id');
        $cadence = $cadenceId === null
            ? app(RepMetricReportService::class)->currentCadence()
            : (clone $ladder)->find($cadenceId);
        $cadence ??= (clone $ladder)->whereDate('start_date', '<=', $today->toDateString())->latest('start_date')->first()
            ?? $ladder->oldest('start_date')->first();

        $start = $cadence === null ? $today->subYearNoOverflow() : $this->periodDate($cadence->start_date->toDateString());
        $end = $cadence === null ? $today : $this->periodDate($cadence->end_date->toDateString());
        $from = $this->periodDate($this->validated('from') ?? $start->toDateString());
        $to = $this->periodDate($this->validated('to') ?? $end->toDateString());

        return [
            'cadence' => $cadence,
            'from' => $from->max($start)->min($end),
            'to' => $to->max($start)->min($end)->min($today),
        ];
    }

    private function periodDate(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, 'Europe/Vilnius')->setTimezone('Europe/Vilnius')->startOfDay();
    }
}
