<?php

use App\Actions\GenerateUniqueSlug;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::main();
    $this->otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
    $this->superAdmin = makeAdminUser($this->tenant);
});

describe('translation pairing validation (R5-10)', function (): void {
    test('rejects cross-tenant and same-language pairs on page store and update', function (): void {
        $otherTenantEn = Page::factory()->for($this->otherTenant)->create(['lang' => 'en', 'is_active' => true]);
        $sameTenantLt = Page::factory()->for($this->tenant)->create(['lang' => 'lt', 'is_active' => true]);
        $sameTenantEn = Page::factory()->for($this->tenant)->create(['lang' => 'en', 'is_active' => true]);

        $storeData = getControllerTestData('Page')['valid'];
        $storeData['tenant_id'] = $this->tenant->id;
        $storeData['lang'] = 'lt';

        // Cross-tenant on store
        asUser($this->superAdmin)
            ->post(route('pages.store'), [...$storeData, 'other_lang_id' => $otherTenantEn->id])
            ->assertSessionHasErrors('other_lang_id');

        // Same language on store
        asUser($this->superAdmin)
            ->post(route('pages.store'), [...$storeData, 'other_lang_id' => $sameTenantLt->id])
            ->assertSessionHasErrors('other_lang_id');

        // Cross-tenant on update
        $page = Page::factory()->for($this->tenant)->create(['lang' => 'lt', 'is_active' => true]);
        $updateData = getControllerTestData('Page')['valid'];
        $updateData['lang'] = 'lt';

        asUser($this->superAdmin)
            ->patch(route('pages.update', $page), [...$updateData, 'other_lang_id' => $otherTenantEn->id])
            ->assertSessionHasErrors('other_lang_id');

        // Changing lang to match existing paired counterpart without sending other_lang_id
        $page->update(['other_lang_id' => $sameTenantEn->id]);
        $sameTenantEn->update(['other_lang_id' => $page->id]);

        unset($updateData['other_lang_id']);
        $updateData['lang'] = 'en';

        asUser($this->superAdmin)
            ->patch(route('pages.update', $page), $updateData)
            ->assertSessionHasErrors('lang');

        expect($page->fresh()->lang)->toBe('lt');
    });

    test('rejects cross-tenant and same-language pairs on news store and update', function (): void {
        $otherTenantEn = News::factory()->for($this->otherTenant)->create(['lang' => 'en']);
        $sameTenantLt = News::factory()->for($this->tenant)->create(['lang' => 'lt']);
        $sameTenantEn = News::factory()->for($this->tenant)->create(['lang' => 'en']);

        $storeData = getControllerTestData('News')['valid'];
        $storeData['tenant_id'] = $this->tenant->id;
        $storeData['lang'] = 'lt';

        // Cross-tenant on store
        asUser($this->superAdmin)
            ->post(route('news.store'), [...$storeData, 'other_lang_id' => $otherTenantEn->id])
            ->assertSessionHasErrors('other_lang_id');

        // Same language on store
        asUser($this->superAdmin)
            ->post(route('news.store'), [...$storeData, 'other_lang_id' => $sameTenantLt->id])
            ->assertSessionHasErrors('other_lang_id');

        // Changing lang on an already-paired news article without touching other_lang_id
        $news = News::factory()->for($this->tenant)->create(['lang' => 'lt', 'permalink' => 'paired-lt-news']);
        $news->update(['other_lang_id' => $sameTenantEn->id]);
        $sameTenantEn->update(['other_lang_id' => $news->id]);

        $updateData = getControllerTestData('News')['valid'];
        $updateData['permalink'] = 'paired-lt-news';
        $updateData['lang'] = 'en';
        unset($updateData['other_lang_id']);

        asUser($this->superAdmin)
            ->patch(route('news.update', $news), $updateData)
            ->assertSessionHasErrors('lang');

        expect($news->fresh()->lang)->toBe('lt');
    });
});

describe('reserved system route slugs for page permalinks (R5-11)', function (): void {
    test('GenerateUniqueSlug suffixes reserved system slugs for pages but not for news', function (): void {
        expect(GenerateUniqueSlug::execute(Page::class, 'Kontaktai', $this->tenant->id))->toBe('kontaktai-2')
            ->and(GenerateUniqueSlug::execute(Page::class, 'Naujienos', $this->tenant->id))->toBe('naujienos-2')
            ->and(GenerateUniqueSlug::execute(Page::class, 'Ind komplektai', $this->tenant->id))->toBe('ind-komplektai-2')
            ->and(GenerateUniqueSlug::execute(Page::class, 'Studentų atstovai', $this->tenant->id))->toBe('studentu-atstovai')
            ->and(GenerateUniqueSlug::execute(Page::class, 'Login', $this->tenant->id))->toBe('login')
            ->and(GenerateUniqueSlug::execute(News::class, 'Kontaktai', $this->tenant->id))->toBe('kontaktai');
    });

    test('creating a page titled Kontaktai saves with a suffixed permalink', function (): void {
        $data = getControllerTestData('Page')['valid'];
        $data['title'] = 'Kontaktai';
        $data['tenant_id'] = $this->tenant->id;

        asUser($this->superAdmin)
            ->post(route('pages.store'), $data)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pages', [
            'title' => 'Kontaktai',
            'permalink' => 'kontaktai-2',
            'tenant_id' => $this->tenant->id,
        ]);
    });

    test('typing a reserved first segment after {lang} on page update returns a validation error', function (string $reservedSlug): void {
        $page = Page::factory()->for($this->tenant)->create(['permalink' => 'normalus-puslapis', 'lang' => 'lt', 'is_active' => true]);
        $data = getControllerTestData('Page')['valid'];
        $data['permalink'] = $reservedSlug;

        asUser($this->superAdmin)
            ->patch(route('pages.update', $page), $data)
            ->assertSessionHasErrors('permalink');

        expect($page->fresh()->permalink)->toBe('normalus-puslapis');
    })->with(['kontaktai', 'documents', 'paieska', 'admin', 'ind-komplektai', 'nariu-registracija', 'kontaktai/skyrius']);

    test('a page cannot take the address of an old PKP redirect', function (): void {
        $type = InstitutionType::query()->where('slug', 'pkp')->first() ?? InstitutionType::factory()->create(['slug' => 'pkp']);
        Institution::factory()->for($this->tenant)->create(['alias' => 'kendo-klubas'])->types()->attach($type);
        $page = Page::factory()->for($this->tenant)->create(['permalink' => 'normalus-puslapis', 'lang' => 'lt', 'is_active' => true]);

        asUser($this->superAdmin)
            ->patch(route('pages.update', $page), [...getControllerTestData('Page')['valid'], 'permalink' => 'kendo-klubas'])
            ->assertSessionHasErrors('permalink');

        expect(GenerateUniqueSlug::execute(Page::class, 'Kendo klubas', $this->tenant->id))->toBe('kendo-klubas-2');
    });

    test('non-clashing segments such as second-level or unprefixed routes remain allowed', function (string $allowedSlug): void {
        $page = Page::factory()->for($this->tenant)->create(['permalink' => 'pradinis-puslapis', 'lang' => 'lt', 'is_active' => true]);
        $data = getControllerTestData('Page')['valid'];
        $data['permalink'] = $allowedSlug;

        asUser($this->superAdmin)
            ->patch(route('pages.update', $page), $data)
            ->assertSessionHasNoErrors();

        expect($page->fresh()->permalink)->toBe($allowedSlug);
    })->with(['studentu-atstovai', 'login', 'auth', 'feedback', 'd']);

    test('an existing page already holding a reserved permalink can still be saved without renaming', function (): void {
        $existing = Page::factory()->for($this->tenant)->create([
            'title' => 'PKP',
            'permalink' => 'programos-klubai-projektai',
            'lang' => 'lt',
            'is_active' => true,
        ]);

        $data = getControllerTestData('Page')['valid'];
        $data['title'] = 'Atnaujintas PKP';
        $data['permalink'] = 'programos-klubai-projektai';

        asUser($this->superAdmin)
            ->patch(route('pages.update', $existing), $data)
            ->assertSessionHasNoErrors();

        expect($existing->fresh()->title)->toBe('Atnaujintas PKP')
            ->and($existing->fresh()->permalink)->toBe('programos-klubai-projektai');
    });
});
