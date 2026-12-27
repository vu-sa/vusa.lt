<?php

namespace App\Providers;

use App\Notifications\Channels\IdempotentDatabaseChannel;
use App\Notifications\ReservationStatusChangeBatch;
use App\Rules\ImagePixelLimit;
use App\Services\InstitutionRelationService;
use App\Services\InstitutionScopeResolver;
use App\Services\LiveRecordChanges;
use App\Services\MeetingAccessService;
use App\Services\ModelAuthorizer;
use App\Services\PermissionService;
use App\Services\ResponsibilityResolver;
use App\Services\SystemDutyTypes;
use App\Services\Typesense\MeetingSearchLock;
use App\Support\AuthorityCacheExpiry;
use App\Support\LocalizedRouteSlugs;
use App\Support\MorphMap;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Head\Enums\OgType;
use Laravel\Head\Enums\TwitterCard;
use Laravel\Head\Facades\Head;
use Laravel\Head\HeadBuilder;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    #[\Override]
    public function register()
    {
        // scoped, not singleton: the authorizer memoizes finished (user, permission)
        // resolutions for the duration of one request and must not carry them across
        // requests under Octane.
        $this->app->scoped(ModelAuthorizer::class, fn ($app) => new ModelAuthorizer);

        // Singleton so the institution-type scope map is built at most once per request.
        $this->app->singleton(InstitutionScopeResolver::class);
        $this->app->scoped(ResponsibilityResolver::class);
        $this->app->scoped(SystemDutyTypes::class);
        $this->app->scoped(MeetingAccessService::class);
        $this->app->scoped(AuthorityCacheExpiry::class);
        $this->app->scoped(MeetingSearchLock::class);
        $this->app->scoped(InstitutionRelationService::class);
        $this->app->scoped(ReservationStatusChangeBatch::class);
        $this->app->scoped(LiveRecordChanges::class);

        // Register our new permission service
        $this->app->scoped('permission.service', fn ($app) => new PermissionService($app->make(ModelAuthorizer::class)));

        // Retried queued notifications re-run every channel, including `database` if it
        // already committed — see App\Notifications\Channels\IdempotentDatabaseChannel.
        $this->app->bind(DatabaseChannel::class, IdempotentDatabaseChannel::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(125);

        Model::preventLazyLoading(! app()->isProduction());
        Model::handleLazyLoadingViolationUsing(static function (Model $model, string $relation): void {
            Log::warning('Lazy loading detected.', ['model' => $model::class, 'relation' => $relation]);
        });

        $this->configureRateLimiting();
        $this->configureImageResourceLimits();

        // Text people type must not become a link or an image in our mails.
        Markdown::withSecuredEncoding();

        $this->registerRouteMacros();

        // Load translations from split directories (shared, admin, public)
        // Laravel will merge these with the default translations
        $this->loadSplitTranslations();

        // Needed for json_content in Content model
        //
        // flushState() first: same leak class as ActivityLogServiceProvider::boot() —
        // TrimStrings::$skipCallbacks is a process-lifetime static array (vendor), and this
        // boot() re-runs on every application rebuild (every test). TrimStrings is in the
        // default `web` middleware group, so every stale closure accumulated here runs on every
        // subsequent request for the rest of the process. bootstrap/app.php never calls
        // $middleware->trimStrings(...), so nothing else depends on this being pre-populated.
        TrimStrings::flushState();
        TrimStrings::skipWhen(fn (Request $request) => $request->is('mano/*', 'api/v1/admin/content-editor/*'));

        Translatable::fallback(
            fallbackLocale: 'lt'
        );
        Translatable::locales(config('app.locales'));

        // Polymorphic columns store short aliases instead of class names — see App\Support\MorphMap.
        // requireMorphMap() stays off on purpose: a model only needs an alias once it is a
        // morph target, and enforcing it would turn every new model into a runtime exception.
        Relation::morphMap(MorphMap::MAP);

        // Localized URL segments ("/lt/dokumentai" vs "/en/documents") are route parameters
        // filled from URL defaults, so route() needs them wherever it runs — including
        // queued notifications, console commands and tests, which never pass through
        // SetLocale (that middleware refreshes them once the request's locale is known).
        URL::defaults(LocalizedRouteSlugs::defaults(app()->getLocale()));

        // Site-wide public head defaults. Page-specific values (title, description, canonical,
        // hreflang, etc.) are set at runtime in PublicController::applyPageHead().
        Head::defaults(fn (HeadBuilder $head) => $head
            ->description('VU SA - visuomeninė, ne pelno siekianti, nepolitinė, ekspertinė švietimo organizacija, atstovaujanti studentų interesams Vilniaus universitete bei už jo ribų')
            ->og(siteName: 'VU SA', type: OgType::Website)
            ->ogImage(config('app.url').'/images/photos/vusa.jpg')
            ->twitter(card: TwitterCard::SummaryWithLargeImage)
            ->meta('author', 'VU SA')
            ->robots('max-snippet:-1,max-image-preview:large,max-video-preview:-1')
            ->link('sitemap', '/sitemap.xml', ['type' => 'application/xml'])
            ->preconnect('https://embed.tawk.to', crossorigin: 'anonymous'));
    }

    /**
     * Configure the rate limiters for the application.
     */
    /**
     * `Route::softDeletes('news', NewsController::class)` registers the trash actions that
     * `useCollectionRecordActions` calls, binding trashed models so they do not 404.
     */
    private function registerRouteMacros(): void
    {
        Route::macro('softDeletes', function (string $name, string $controller, ?string $parameter = null): void {
            $parameter ??= Str::singular($name);

            Route::patch("{$name}/{{$parameter}}/restore", [$controller, 'restore'])
                ->name("{$name}.restore")
                ->withTrashed();
            Route::delete("{$name}/{{$parameter}}/force-delete", [$controller, 'forceDelete'])
                ->name("{$name}.forceDelete")
                ->withTrashed();
        });
    }

    private function configureImageResourceLimits(): void
    {
        if (! extension_loaded('imagick')) {
            return;
        }

        \Imagick::setResourceLimit(\Imagick::RESOURCETYPE_MEMORY, 256 * 1024 ** 2);
        \Imagick::setResourceLimit(\Imagick::RESOURCETYPE_MAP, 1024 ** 3);
        \Imagick::setResourceLimit(\Imagick::RESOURCETYPE_DISK, 2 * 1024 ** 3);
        \Imagick::setResourceLimit(\Imagick::RESOURCETYPE_AREA, ImagePixelLimit::MAX_PIXELS);
    }

    private function configureRateLimiting(): void
    {
        // `throttle:api` runs before the session starts, so it never sees a user: anonymous, per IP.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Mano VU SA's API applies this after `auth`, so bursty dashboards are capped per person, not per shared IP.
        RateLimiter::for('admin', fn (Request $request) => Limit::perMinute(300)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('seasonTree', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('seasonTreeInteractive', fn (Request $request) => Limit::perMinute(90)->by($request->user()?->id ?: $request->ip()));

        // The file manager fires one thumbnail request per visible image, so its routes
        // exclude throttle:api and carry this cap instead (see routes/api.php).
        RateLimiter::for('fileManager', fn (Request $request) => $request->user()
            ? Limit::perMinute(1000)->by($request->user()->id)
            : Limit::perMinute(60)->by($request->ip()));

        // A CMS page can hold dozens of images; only a cache miss costs real work.
        RateLimiter::for('images', fn (Request $request) => Limit::perMinute(600)->by($request->ip()));

        RateLimiter::for('feedback', fn (Request $request) => [
            Limit::perMinute(5)->by('minute|'.$request->ip()),
            Limit::perHour(30)->by('hour|'.$request->ip()),
        ]);
        RateLimiter::for('microsoftCallback', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        RateLimiter::for('publicRegistrations', fn (Request $request) => $request->isAttemptingPrecognition()
            ? Limit::perMinute(60)->by('validation|'.$request->ip())
            : [
                Limit::perMinute(10)->by('submission-minute|'.$request->ip()),
                Limit::perHour(200)->by('submission-hour|'.$request->ip()),
            ]);
    }

    /**
     * Load translations from the split directory structure.
     *
     * Translations are organized in:
     * - lang/shared/{locale}/ - Shared between admin and public
     * - lang/admin/{locale}/ - Admin-only translations
     * - lang/public/{locale}/ - Public-only translations
     *
     * All are loaded for Laravel backend (which needs all translations).
     * The Vite plugin handles splitting for frontend bundles.
     */
    private function loadSplitTranslations(): void
    {
        $langPath = lang_path();
        $directories = ['shared', 'admin', 'public'];

        // Get the file loader from the translator
        $loader = $this->app['translation.loader'];

        foreach ($directories as $dir) {
            $path = $langPath.'/'.$dir;

            if (is_dir($path)) {
                // Add this path as an additional translation path
                // The loader will look here for translations
                $loader->addPath($path);
            }
        }
    }
}
