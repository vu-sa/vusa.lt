<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('the known-password super admin is never created on a server', function (string $environment): void {
    User::where('email', 'test@test.com')->forceDelete();
    app()->detectEnvironment(fn (): string => $environment);

    expect(fn () => app(AdminSeeder::class)->run())->toThrow(RuntimeException::class)
        ->and(User::where('email', 'test@test.com')->exists())->toBeFalse();
})->with(['production', 'staging']);

test('the local test login can be created', function (): void {
    User::where('email', 'test@test.com')->forceDelete();

    app(AdminSeeder::class)->run();

    expect(User::firstWhere('email', 'test@test.com')?->isSuperAdmin())->toBeTrue();
});
