<?php

namespace App\Http\Controllers;

use App\Actions\GenerateInstitutionAlias;
use App\Enums\SystemDutyType;
use App\Http\Middleware\SetLocale;
use App\Services\PublicUrlService;
use App\Support\CanonicalRedirect;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
Route::feeds();

Route::get('sw.js', ServiceWorkerController::class)->name('serviceWorker');

Route::get('/auth/redirect', function () {
    // Store popup flag in session for callback handling, validating as boolean
    if (request()->has('popup') && request()->boolean('popup')) {
        session(['oauth_popup' => true]);
    }

    /** @phpstan-ignore-next-line */
    return Socialite::driver('microsoft')->stateless()->with(['prompt' => 'select_account'])->redirect();
})->name('microsoft.redirect');

Route::get('/auth/microsoft/callback', [Admin\AuthController::class, 'storeFromMicrosoft'])
    ->middleware('throttle:microsoftCallback')
    ->name('microsoft.callback');

Route::inertia('login', 'Admin/LoginForm')->middleware('guest')->name('login');
Route::post('login', [Admin\AuthController::class, 'authenticate'])->middleware('guest');

Route::post('feedback', [Public\MainController::class, 'sendFeedback'])
    ->middleware('throttle:feedback')
    ->name('feedback.send');

Route::post('registration/{form}', [RegistrationController::class, 'store'])
    ->middleware([HandlePrecognitiveRequests::class, 'throttle:publicRegistrations'])
    ->name('registrations.store');

// Short URL redirects for documents
Route::get('/d/{code}', [Public\DocumentRedirectController::class, 'redirect'])
    ->where('code', '[0-9A-Za-z]+')
    ->name('document.short');

// "Ar vyko posėdis?" answers from email, without signing in: the signed link is the authorization.
Route::get('/atsakymas/{activityRequest}', [InstitutionActivityAnswerController::class, 'show'])
    ->middleware('signed')
    ->name('activityAnswers.show');
Route::post('/atsakymas/{activityRequest}', [InstitutionActivityAnswerController::class, 'store'])
    ->middleware(['signed', 'throttle:20,1'])
    ->name('activityAnswers.store');

// Sitemap routes (outside language group)
Route::domain('{subdomain}.'.explode('.', config('app.url'), 2)[1])->group(function (): void {
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
    Route::get('/sitemap-pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
    Route::get('/sitemap-news.xml', [SitemapController::class, 'news'])->name('sitemap.news');
    Route::get('/sitemap-news-google.xml', [SitemapController::class, 'googleNews'])->name('sitemap.news.google');
});

Route::group(['prefix' => '{lang?}', 'where' => ['lang' => 'lt|en'], 'middleware' => ['main']], function (): void {
    Route::domain('www.'.explode('.', config('app.url'), 2)[1])->group(function (): void {

        Route::get('{registrationString}/{registrationForm}', [Public\PublicRegistrationController::class, 'show'])->name('registrationPage')
            ->whereIn('registrationString', LocalizedRouteSlugs::accepted('registrationString'));

        Route::get('{calendarString}', [Public\PublicPageController::class, 'calendarEventList'])->name('calendar.list')
            ->whereIn('calendarString', LocalizedRouteSlugs::accepted('calendarString'));
        Route::get('kalendorius/renginiu-sarasas', [Public\PublicPageController::class, 'calendarListLegacy'])->name('calendar.list.legacy');
        Route::get('kalendorius/ics', [Public\MainController::class, 'publicAllEventCalendar'])->name('calendar.ics');
        Route::get('{calendarString}/{year}/{permalink}', [Public\PublicPageController::class, 'calendarCanonical'])->name('calendar.show')
            ->whereIn('calendarString', LocalizedRouteSlugs::accepted('calendarString'))
            ->whereNumber('year');

        Route::get('kalendorius/renginys/{calendar}', [Public\PublicPageController::class, 'calendarEventRedirect'])->name('calendar.event');
        Route::get('kalendorius/{year}/{month}/{day}/{slug}', [Public\PublicPageController::class, 'calendarLegacy'])->name('calendar.event.legacy')->whereNumber('year')->whereNumber('month')->whereNumber('day');

        Route::get('{pkpString}', [Public\PublicPageController::class, 'pkp'])->name('pkp')
            ->whereIn('pkpString', LocalizedRouteSlugs::accepted('pkpString'));

        Route::get('{categoryString}/{alias}', [Public\PublicPageController::class, 'categoryRedirect'])->name('category')
            ->whereIn('categoryString', LocalizedRouteSlugs::accepted('categoryString'));

        Route::get('{topicString}/{tag:alias}', [Public\TopicController::class, 'show'])->name('topic')
            ->whereIn('topicString', LocalizedRouteSlugs::accepted('topicString'));

        Route::permanentRedirect('nariu-registracija', config('app.url').'/registracija/nariu-registracija')->name('member-registration');
        Route::permanentRedirect('member-registration', config('app.url').'/registration/member-registration')->name('member-registration.en');

        // Note: API routes should be defined in api.php, not here

        Route::get('{documentsString}', [Public\DocumentController::class, 'index'])->name('documents')
            ->whereIn('documentsString', LocalizedRouteSlugs::accepted('documentsString'));

        Route::get('{searchString}', [Public\SearchController::class, 'index'])->name('search')
            ->whereIn('searchString', LocalizedRouteSlugs::accepted('searchString'));

        Route::get('ind-komplektai', [Public\StudySetController::class, 'index'])->name('studySets');

        // Redirect reports to external subdomains
        Route::permanentRedirect('ataskaita-2022', 'https://ataskaita2022.vusa.lt');
        Route::permanentRedirect('ataskaita-2023', 'https://ataskaita2023.vusa.lt');
    });

    Route::domain('{subdomain}.'.explode('.', config('app.url'), 2)[1])->group(function (): void {
        Route::get('/', [Public\PublicPageController::class, 'home'])->name('home');
        Route::get('{documentsString}', [Public\DocumentController::class, 'index'])->name('tenant.documents')
            ->whereIn('documentsString', LocalizedRouteSlugs::accepted('documentsString'));
        Route::get('{calendarString}', [Public\PublicPageController::class, 'calendarEventList'])->name('tenant.calendar.list')
            ->whereIn('calendarString', LocalizedRouteSlugs::accepted('calendarString'));
        Route::get('{searchString}', [Public\SearchController::class, 'index'])->name('tenant.search')
            ->whereIn('searchString', LocalizedRouteSlugs::accepted('searchString'));
        Route::get('ind-komplektai', [Public\StudySetController::class, 'index'])->name('tenant.studySets');
        Route::get('{newsArchiveString}', [Public\NewsController::class, 'newsArchive'])->name('newsArchive')
            ->whereIn('newsArchiveString', LocalizedRouteSlugs::accepted('newsArchiveString'));
        Route::get('{categoryString}/{alias}', [Public\PublicPageController::class, 'categoryRedirect'])->name('tenant.category')
            ->whereIn('categoryString', LocalizedRouteSlugs::accepted('categoryString'));
        Route::permanentRedirect('/admin', '/mano');

        Route::get('{contactsString}/id/{institution}', [Public\ContactController::class, 'institutionContacts'])->name('contacts.institution')
            ->whereIn('contactsString', LocalizedRouteSlugs::accepted('contactsString'));

        Route::get('{meetingsString}', [Public\MeetingController::class, 'index'])->name('publicMeetings.index')
            ->whereIn('meetingsString', LocalizedRouteSlugs::accepted('meetingsString'));
        Route::get('{meetingsString}/{meeting}', [Public\ContactController::class, 'showMeeting'])->name('publicMeetings.show')
            ->whereIn('meetingsString', LocalizedRouteSlugs::accepted('meetingsString'));

        Route::get('{contactsString}/{studentRepsString}', [Public\ContactController::class, 'studentRepresentatives'])->name('contacts.studentRepresentatives')
            ->whereIn('contactsString', LocalizedRouteSlugs::accepted('contactsString'))
            ->whereIn('studentRepsString', LocalizedRouteSlugs::accepted('studentRepsString'));
        Route::get('{contactsString}/'.GenerateInstitutionAlias::BOARD_SEGMENT, [Public\ContactController::class, 'boardContacts'])->name('contacts.board')
            ->whereIn('contactsString', LocalizedRouteSlugs::accepted('contactsString'));
        Route::get('{contactsString}/mentors', function (Request $request) {
            $url = LocalizedRouteSlugs::route('contacts.dutyType', [
                'subdomain' => $request->route('subdomain'),
                'type' => SystemDutyType::Curator->publicSegment(),
            ], $request->route('lang') ?? config('app.locale'));

            $query = (string) $request->server('QUERY_STRING');

            return CanonicalRedirect::respond($request, $query === '' ? $url : $url.'?'.$query);
        })->whereIn('contactsString', LocalizedRouteSlugs::accepted('contactsString'))
            ->withoutMiddleware(SetLocale::class);

        Route::get('{contactsString}/{type}', [Public\ContactController::class, 'institutionDutyTypeContacts'])
            ->whereIn('contactsString', LocalizedRouteSlugs::accepted('contactsString'))
            ->whereIn('type', SystemDutyType::publicSegments())->name('contacts.dutyType');

        Route::get('{contactsString}/{institution:alias}', [Public\ContactController::class, 'institutionContacts'])->name('contacts.alias')
            ->whereIn('contactsString', LocalizedRouteSlugs::accepted('contactsString'))
            ->missing(function (Request $request) {
                if (Str::isUlid((string) $request->institution)) {
                    return Redirect::route('contacts.institution', [
                        'institution' => $request->institution,
                        'lang' => $request->lang,
                        'subdomain' => $request->subdomain,
                    ]);
                }

                $destination = app(PublicUrlService::class)->institutionAliasDestination((string) $request->institution, (string) $request->lang);

                abort_if($destination === null, 404);

                return CanonicalRedirect::respond($request, $destination);
            });

        Route::get('{contactsString}', [Public\ContactController::class, 'contacts'])->name('contacts')
            ->whereIn('contactsString', LocalizedRouteSlugs::accepted('contactsString'));
        Route::get('{contactsString}/{contactCategoryString}/{type:slug}', [Public\ContactController::class, 'institutionCategory'])
            ->whereIn('contactsString', LocalizedRouteSlugs::accepted('contactsString'))
            ->whereIn('contactCategoryString', LocalizedRouteSlugs::accepted('contactCategoryString'))
            ->name('contacts.category');

        // Goals pilot — App\Support\Experiments\GoalsExperiment; the controller 404s outside the pilot.
        Route::get('{goalsString}', [Public\GoalController::class, 'index'])->name('publicGoals.index')
            ->whereIn('goalsString', LocalizedRouteSlugs::accepted('goalsString'));
        Route::get('{goalsString}/{goal}', [Public\GoalController::class, 'show'])->name('publicGoals.show')
            ->whereIn('goalsString', LocalizedRouteSlugs::accepted('goalsString'));

        Route::get('{newsString}/{news}', [Public\NewsController::class, 'news'])
            ->whereIn('newsString', ['naujiena', 'news'])
            ->name('news');

        Route::get('mainNews', [Public\MainController::class, 'getMainNews']);
        Route::get('{permalink}', [Public\PublicPageController::class, 'page'])
            ->where('permalink', '.*')
            ->fallback()
            ->name('page');
    });
});

Route::get('{permalink}', [Public\PublicPageController::class, 'page'])
    ->where('permalink', '.*')
    ->fallback();
