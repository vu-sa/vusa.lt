<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class TestSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminSeeder::class);
        $this->call(TenantSeeder::class);
        $this->call(TypeSeeder::class);
        $this->call(EventTypeSeeder::class);
        $this->call(SupportRequestSeeder::class);
        $this->call(EmblemSeeder::class);
        $this->call(LearningStepSeeder::class);
        $this->call(DeleteAndSeedPermissions::class);
        $this->call(ResponsibilitySeeder::class);
    }
}
