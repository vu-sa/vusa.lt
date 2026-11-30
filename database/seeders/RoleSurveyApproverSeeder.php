<?php

namespace Database\Seeders;

use App\Enums\ResponsibilityPurpose;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSurveyApproverSeeder extends Seeder
{
    public const string NAME = 'apklausu-tvirtinimas';

    public function run(): void
    {
        if (Role::forPurpose(ResponsibilityPurpose::SurveyApproval) !== null) {
            return;
        }

        Role::create([
            'name' => Role::generateName(self::NAME),
            'guard_name' => 'web',
            'title' => ['lt' => 'Apklausų tvirtinimas', 'en' => 'Survey approval'],
            'purpose' => ResponsibilityPurpose::SurveyApproval,
        ]);
    }
}
