<?php

use App\Rules\FacebookUrl;
use Illuminate\Support\Facades\Validator;

test('accepts Facebook links', function (string $url): void {
    expect(Validator::make(['url' => $url], ['url' => [new FacebookUrl]])->passes())->toBeTrue();
})->with([
    'https://www.facebook.com/events/123',
    'https://facebook.com/vusa.lt',
    'https://m.facebook.com/events/123',
    'https://fb.me/e/abc',
    'https://fb.watch/abc',
]);

test('refuses anything else', function (string $url): void {
    expect(Validator::make(['url' => $url], ['url' => [new FacebookUrl]])->passes())->toBeFalse();
})->with([
    'https://www.instagram.com/vusa.lt',
    'https://notfacebook.com/events/123',
    'https://facebook.com.example.org/events/123',
    'https://facebook.com@example.org/',
    'facebook.com/events/123',
    'javascript:alert(1)',
]);
