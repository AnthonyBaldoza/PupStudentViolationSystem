<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('violation_categories', function (Blueprint $table) {
            // A category with this flag asks the reporter to type what the violation was.
            $table->boolean('is_other')->default(false);
        });

        Schema::table('violation_reports', function (Blueprint $table) {
            $table->string('other_details', 150)->nullable();
        });

        // Make sure an "Others" category exists (an existing one with that name is reused).
        $exists = DB::table('violation_categories')->where('name', 'Others')->exists();

        if ($exists) {
            DB::table('violation_categories')->where('name', 'Others')->update(['is_other' => true]);
        } else {
            DB::table('violation_categories')->insert([
                'name' => 'Others',
                'description' => 'A violation that is not in the list. The reporter writes what it was.',
                'is_active' => true,
                'is_other' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('violation_reports', function (Blueprint $table) {
            $table->dropColumn('other_details');
        });

        Schema::table('violation_categories', function (Blueprint $table) {
            $table->dropColumn('is_other');
        });
    }
};