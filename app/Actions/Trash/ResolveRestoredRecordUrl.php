<?php

namespace App\Actions\Trash;

use App\Models\Navigation;
use App\Models\SupportRequest;
use App\Models\Tag;
use App\Models\User;
use App\Services\NavigationPresenter;
use App\Support\TrashCollections;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

final class ResolveRestoredRecordUrl
{
    /** Pages that open with another ability than `view` for a record page and `update` for a form. */
    private const array PAGE_ABILITIES = ['institutions.show' => 'viewSummary', 'meetings.show' => 'viewSummary', 'calendar.edit' => 'view'];

    public static function execute(Model $record, User $actor): ?string
    {
        if ($record instanceof Tag || ($record instanceof Navigation && $record->parent_id === 0
            && NavigationPresenter::location($record->extra_attributes['location'] ?? null) === 'header')) {
            return null;
        }

        $collection = $record instanceof SupportRequest ? 'supportRequests' : array_search($record::class, TrashCollections::MODELS, true);
        if ($collection === false) {
            return null;
        }

        $routes = Route::getRoutes();
        $show = $collection !== 'calendar' && $routes->getByName($collection.'.show') !== null;
        $name = $collection.($show ? '.show' : '.edit');
        $page = $routes->getByName($name);
        $parameters = $page?->parameterNames() ?? [];

        $ability = self::PAGE_ABILITIES[$name] ?? ($show ? 'view' : 'update');

        if ($page === null || count($parameters) !== 1 || ! $actor->can($ability, $record)) {
            return null;
        }

        return route($name, [$parameters[0] => $record], absolute: false);
    }
}
