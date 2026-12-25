<?php

use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->faculty = Tenant::query()->where('alias', 'chgf')->firstOrFail();
    $this->importer = makeUser($this->faculty);
    $this->importer->givePermissionTo(['studyPrograms.create.*', 'studyPrograms.update.*', 'studyPrograms.delete.*']);
});

test('only signed-in users with all three global grants can access the import', function (): void {
    $show = route('studyPrograms.import.show');
    $this->get($show)->assertRedirect(route('login'));

    $local = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->faculty);
    asUser($local)->get($show)->assertForbidden();
    $this->post(route('studyPrograms.import.preview'))->assertForbidden();
    $this->post(route('studyPrograms.import.apply'))->assertForbidden();
    $this->delete(route('studyPrograms.import.discard'))->assertForbidden();

    asUser($this->importer)->get($show)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/People/ImportStudyPrograms')->where('preview', null));
});

test('the preview supplies the typed payload and discard clears the sources', function (): void {
    $unused = StudyProgram::factory()->forTenant($this->faculty)->create(['name' => ['lt' => 'Vietinė programa']]);
    Dutiable::factory()->create(['study_program_ids' => [$unused->id], 'end_date' => today()]);

    asUser($this->importer)->post(route('studyPrograms.import.preview'), [
        'registry' => UploadedFile::fake()->createWithContent('registry.csv', file_get_contents(base_path('tests/Fixtures/study-programs/registry.csv'))),
        'admission_text' => "CHEMIJOS IR GEOMOKSLŲ FAKULTETAS\n1 6211CX003 Chemija",
    ])->assertRedirect(route('studyPrograms.import.show'));

    $this->get(route('studyPrograms.import.show'))->assertInertia(fn (Assert $page) => $page
        ->whereType('preview.fingerprint', 'string')
        ->whereType('preview.sources.registry.count', 'integer')
        ->where('preview.sources.registry.latest_change', '2025-05-29')
        ->where('preview.sources.admission.count', 1)
        ->where('preview.undecided.0.id', $unused->id)
        ->whereType('preview.undecided.0.name', 'string')
        ->whereType('preview.undecided.0.degree', 'string')
        ->whereType('preview.undecided.0.tenant', 'string')
        ->where('preview.undecided.0.terms_count', 1)
        ->where('preview.undecided.0.current_terms_count', 1)
        ->where('preview.undecided.0.candidates', [])
        ->has('preview.new', 1)
        ->where('preview.new.0.key', '6211CX003')
        ->whereType('preview.new.0.state_code', 'string')
        ->whereType('preview.new.0.name', 'string')
        ->whereType('preview.new.0.name_en', 'string')
        ->whereType('preview.new.0.degree', 'string')
        ->whereType('preview.new.0.tenant', 'string')
        ->where('preview.new.0.languages', ['lt'])
        ->where('preview.new.0.language_note', null)
        ->where('preview.new.0.deregistered_on', null)
        ->where('preview.new.0.restores', false)
        ->where('preview.new.0.changes', [])
        ->where('preview.new.0.programs', [])
        ->where('preview.changed', [])
        ->where('preview.linked', [])
        ->where('preview.deregistered', [])
        ->where('preview.not_listed', [])
        ->where('preview.unchanged_count', 0)
        ->whereType('preview.official.0.state_code', 'string'));

    $this->delete(route('studyPrograms.import.discard'))->assertRedirect(route('studyPrograms.import.show'));
    $this->get(route('studyPrograms.import.show'))->assertInertia(fn (Assert $page) => $page->where('preview', null));
});

test('confirmation rejects a stale catalogue and leaves the preview available', function (): void {
    asUser($this->importer)->post(route('studyPrograms.import.preview'), [
        'admission_text' => "CHEMIJOS IR GEOMOKSLŲ FAKULTETAS\n1 6211CX003 Chemija",
    ])->assertRedirect(route('studyPrograms.import.show'));

    $fingerprint = $this->get(route('studyPrograms.import.show'))->inertiaProps('preview.fingerprint');
    StudyProgram::factory()->forTenant($this->faculty)->create();

    $this->from(route('studyPrograms.import.show'))->post(route('studyPrograms.import.apply'), ['fingerprint' => $fingerprint])
        ->assertRedirect(route('studyPrograms.import.show'))->assertSessionHas('error');
    expect(StudyProgram::where('state_code', '6211CX003')->exists())->toBeFalse();
    $this->get(route('studyPrograms.import.show'))->assertInertia(fn (Assert $page) => $page->has('preview.new', 1));
});

test('confirmation applies the preview and clears it on success', function (): void {
    asUser($this->importer)->post(route('studyPrograms.import.preview'), [
        'admission_text' => "CHEMIJOS IR GEOMOKSLŲ FAKULTETAS\n1 6211CX003 Chemija",
    ])->assertRedirect(route('studyPrograms.import.show'));

    $fingerprint = $this->get(route('studyPrograms.import.show'))->inertiaProps('preview.fingerprint');
    $this->post(route('studyPrograms.import.apply'), ['fingerprint' => $fingerprint])
        ->assertRedirect(route('studyPrograms.index'))->assertSessionHas('success');

    expect(StudyProgram::where('state_code', '6211CX003')->sole()->tenant_id)->toBe($this->faculty->id);
    $this->get(route('studyPrograms.import.show'))->assertInertia(fn (Assert $page) => $page->where('preview', null));
});
