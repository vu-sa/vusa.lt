<?php

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Route;

it('gives an error page a language, one main and a heading', function (int $status, bool $hasExplanation): void {
    app()->setLocale('lt');
    Route::get('/error-page-test', fn () => abort($status));

    $page = HTMLDocument::createFromString($this->get('/error-page-test')->assertStatus($status)->getContent(), LIBXML_NOERROR);

    expect($page->documentElement->getAttribute('lang'))->toBe('lt')
        ->and($page->querySelectorAll('main h1')->length)->toBe(1)
        ->and(trim($page->querySelector('h1')->textContent))->not->toBeEmpty()
        ->and($page->querySelector('img')->getAttribute('alt'))->toBe('')
        ->and($page->querySelectorAll('h1 ~ p')->length)->toBe($hasExplanation ? 1 : 0);
})->with([
    'not found, with an explanation' => [404, true],
    'expired, without one' => [419, false],
]);
