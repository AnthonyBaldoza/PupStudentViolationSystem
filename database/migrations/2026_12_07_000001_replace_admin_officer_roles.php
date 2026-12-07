<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Roles change from admin/officer to council/instructor.
 * Every existing admin AND officer becomes Student Council (no account is lost).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');

        DB::table('users')->whereIn('role', ['admin', 'officer'])->update(['role' => 'council']);

        DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'council'");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('council', 'instructor'))");
    }

    /** Not lossless: the old admin/officer split cannot be recovered, so everyone goes back to officer. */
    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');

        DB::table('users')->whereIn('role', ['council', 'instructor'])->update(['role' => 'officer']);

        DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'officer'");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'officer'))");
    }
};