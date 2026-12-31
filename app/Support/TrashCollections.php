<?php

namespace App\Support;

use App\Models\Banner;
use App\Models\Calendar;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\EventType;
use App\Models\Form;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Navigation;
use App\Models\News;
use App\Models\Page;
use App\Models\Problem;
use App\Models\QuickLink;
use App\Models\Resource;
use App\Models\StudyProgram;
use App\Models\StudySet;
use App\Models\Survey;
use App\Models\SurveyTemplate;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Collections whose trash supports bulk actions, keyed by the name given to `Route::softDeletes()`.
 */
class TrashCollections
{
    /** @var array<string, class-string<Model>> */
    public const array MODELS = [
        'banners' => Banner::class,
        'calendar' => Calendar::class,
        'duties' => Duty::class,
        'dutyTypes' => DutyType::class,
        'eventTypes' => EventType::class,
        'forms' => Form::class,
        'institutions' => Institution::class,
        'institutionTypes' => InstitutionType::class,
        'meetings' => Meeting::class,
        'navigation' => Navigation::class,
        'news' => News::class,
        'pages' => Page::class,
        'problems' => Problem::class,
        'quickLinks' => QuickLink::class,
        'resources' => Resource::class,
        'studyPrograms' => StudyProgram::class,
        'studySets' => StudySet::class,
        'surveys' => Survey::class,
        'surveyTemplates' => SurveyTemplate::class,
        'tags' => Tag::class,
        'users' => User::class,
    ];

    /** @return list<string> the collections whose models implement the contract */
    public static function implementing(string $contract): array
    {
        return array_keys(array_filter(self::MODELS, fn (string $model): bool => is_subclass_of($model, $contract)));
    }
}
