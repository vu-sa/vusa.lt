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
        $this->call(DeleteAndSeedPermissions::class);
        $this->call(RoleStudentRepresentativeSeeder::class);
        $this->call(RoleStudentRepresentativeCoordinatorSeeder::class);
        $this->call(RoleCommunicationCoordinatorSeeder::class);
        $this->call(RoleGlobalCommunicationCoordinatorSeeder::class);
        $this->call(RoleCentralStudentRepresentativeCoordinatorSeeder::class);
        $this->call(RoleResourceManagerSeeder::class);
        $this->call(RoleReservationHandlerSeeder::class);
        $this->call(RoleSurveyApproverSeeder::class);
        $this->call(RoleCentralResourceManagerSeeder::class);
        $this->call(RolePageEditorSeeder::class);
        $this->call(RoleProblemEditorSeeder::class);
        $this->call(RoleDocumentManagerSeeder::class);
    }
}
