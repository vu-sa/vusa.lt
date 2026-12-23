<?php

use App\Models\MailingListExclusion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mailing_list_exclusions', function (Blueprint $table): void {
            $table->foreignUlid('user_id')->nullable()->after('mailing_list_id')->constrained('users')->nullOnDelete();
        });

        foreach (DB::table('mailing_list_exclusions')->get(['id', 'email']) as $exclusion) {
            DB::table('mailing_list_exclusions')->where('id', $exclusion->id)
                ->update(['user_id' => MailingListExclusion::ownerOf($exclusion->email)]);
        }
    }

    public function down(): void
    {
        Schema::table('mailing_list_exclusions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
