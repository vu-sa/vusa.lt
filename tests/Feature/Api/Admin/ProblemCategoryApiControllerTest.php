<?php

use App\Http\Controllers\Api\Admin\ProblemCategoryApiController;
use App\Models\Problem;
use App\Models\ProblemCategory;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    [$this->tenant, $this->otherTenant] = Tenant::query()->take(2)->get();

    $this->plainUser = makeUser($this->tenant);
    $this->coordinator = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $this->tenant);
    $this->central = makeTenantUserWithRole(ResponsibilitySeeder::FULL_ADMIN, $this->tenant);
    $this->category = ProblemCategory::factory()->create();
});

describe('ProblemCategoryApiController@problems', function (): void {
    test('rejects unauthenticated requests', function (): void {
        $this->getJson(route('api.v1.admin.problemCategories.problems', $this->category))
            ->assertUnauthorized();
    });

    test('refuses users who cannot manage problem categories', function (): void {
        asUser($this->plainUser)
            ->getJson(route('api.v1.admin.problemCategories.problems', $this->category))
            ->assertForbidden();

        asUser($this->coordinator)
            ->getJson(route('api.v1.admin.problemCategories.problems', $this->category))
            ->assertForbidden();
    });

    test('returns non-trashed problems in the category newest first with summary fields across padaliniai', function (): void {
        $otherCategory = ProblemCategory::factory()->create();

        $older = Problem::factory()->create([
            'title' => ['lt' => 'Senesnė problema', 'en' => 'Older problem'],
            'tenant_id' => $this->tenant->id,
            'responsible_user_id' => $this->coordinator->id,
            'status' => Problem::STATUS_OPEN,
            'occurred_at' => '2026-01-10',
        ]);
        $newer = Problem::factory()->create([
            'title' => ['lt' => 'Naujesnė problema', 'en' => 'Newer problem'],
            'tenant_id' => $this->otherTenant->id,
            'responsible_user_id' => null,
            'status' => Problem::STATUS_IN_PROGRESS,
            'occurred_at' => '2026-03-15',
        ]);
        $trashed = Problem::factory()->create([
            'title' => ['lt' => 'Ištrinta problema', 'en' => 'Trashed problem'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => '2026-04-01',
        ]);
        $unrelated = Problem::factory()->create([
            'title' => ['lt' => 'Kitos kategorijos problema', 'en' => 'Other category problem'],
            'tenant_id' => $this->tenant->id,
            'occurred_at' => '2026-04-02',
        ]);

        $this->category->problems()->attach([$older->id, $newer->id, $trashed->id]);
        $otherCategory->problems()->attach($unrelated->id);
        $trashed->delete();

        asUser($this->central)
            ->getJson(route('api.v1.admin.problemCategories.problems', $this->category))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 2)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.id', $newer->id)
            ->assertJsonPath('data.items.0.title', 'Naujesnė problema')
            ->assertJsonPath('data.items.0.status', Problem::STATUS_IN_PROGRESS)
            ->assertJsonPath('data.items.0.occurred_at', '2026-03-15')
            ->assertJsonPath('data.items.0.tenant.shortname', $this->otherTenant->shortname)
            ->assertJsonPath('data.items.0.responsible_user', null)
            ->assertJsonPath('data.items.1.id', $older->id)
            ->assertJsonPath('data.items.1.title', 'Senesnė problema')
            ->assertJsonPath('data.items.1.tenant.shortname', $this->tenant->shortname)
            ->assertJsonPath('data.items.1.responsible_user.name', $this->coordinator->name);
    });

    test('caps the returned list at 20 while reporting the full visible total', function (): void {
        $total = ProblemCategoryApiController::PREVIEW_LIMIT + 2;
        $problems = Problem::factory()
            ->count($total)
            ->sequence(fn ($sequence): array => [
                'tenant_id' => $this->tenant->id,
                'occurred_at' => now()->subDays($total - $sequence->index)->toDateString(),
            ])
            ->create();

        $this->category->problems()->attach($problems->modelKeys());

        asUser($this->central)
            ->getJson(route('api.v1.admin.problemCategories.problems', $this->category))
            ->assertOk()
            ->assertJsonPath('data.total', $total)
            ->assertJsonCount(ProblemCategoryApiController::PREVIEW_LIMIT, 'data.items')
            ->assertJsonPath('data.items.0.id', $problems->last()->id);
    });
});
