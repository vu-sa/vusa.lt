<?php

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = makeUser(Tenant::query()->first());
});

test('translates current password validation errors in both locales', function (string $locale): void {
    app()->setLocale($locale);

    $this->user->forceFill(['password' => Hash::make('secret-password')])->save();

    asUser($this->user)
        ->patch(route('profile.updatePassword'), [
            'current_password' => 'wrong-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])
        ->assertSessionHasErrors([
            'current_password' => trans('users.validation.current_password_incorrect'),
        ]);

    $this->user->forceFill(['password' => null])->save();

    asUser($this->user)
        ->patch(route('profile.updatePassword'), [
            'current_password' => 'anything',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])
        ->assertSessionHasErrors([
            'current_password' => trans('users.validation.current_password_not_set'),
        ]);
})->with(['lt', 'en']);
