<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Defaults for a fresh database. Settings that already exist keep their value. */
return new class extends SettingsMigration
{
    private const array DEFAULTS = [
        'atstovavimas.per_body_type_ids' => [],
        'atstovavimas.student_rep_root_type_id' => null,
        'atstovavimas.study_program_committee_type_ids' => [],
        'cadence.default_end_month_day' => '06-30',
        'cadence.default_start_month_day' => '07-01',
        'document_discovery.delta_link' => null,
        'document_discovery.last_full_run_at' => null,
        'document_discovery.last_run_at' => null,
        'document_discovery.skipped_files' => 0,
        'documents.important_content_types' => [],
        'documents.recommendations' => [],
        'duty_types.board_institution_type_id' => null,
        'duty_types.coordinator_type_id' => null,
        'duty_types.curator_type_id' => null,
        'forms.member_registration_form_id' => null,
        'forms.student_rep_institution_type_ids' => [],
        'forms.student_rep_registration_form_id' => null,
        'meetings.public_meeting_institution_type_ids' => [],
        'rep_metrics.baseline_cadence_id' => null,
        'rep_metrics.counted_institution_scopes' => ['vu'],
        'season.enabled' => false,
        'season.ends_on' => '01-06',
        'season.ornament_adjust_minutes' => 0,
        'season.ornament_cooldown_hours' => 0,
        'season.starts_on' => '12-01',
        'season.tree_locks_on' => '12-25',
        'site.privacy_page_id_en' => null,
        'site.privacy_page_id_lt' => null,
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $property => $default) {
            if (! $this->migrator->exists($property)) {
                $this->migrator->add($property, $default);
            }
        }
    }
};
