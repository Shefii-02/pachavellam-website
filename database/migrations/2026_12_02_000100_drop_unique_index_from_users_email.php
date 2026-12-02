<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $emailUniqueIndex = collect(Schema::getIndexes('users'))
            ->first(fn ($index) => ($index['unique'] ?? false) && ($index['columns'] ?? []) === ['email']);

        if ($emailUniqueIndex) {
            Schema::table('users', fn (Blueprint $table) => $table->dropUnique($emailUniqueIndex['name']));
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $hasEmailUniqueIndex = collect(Schema::getIndexes('users'))
            ->contains(fn ($index) => ($index['unique'] ?? false) && ($index['columns'] ?? []) === ['email']);

        if ($hasEmailUniqueIndex) {
            return;
        }

        $hasDuplicateEmails = DB::table('users')
            ->select('email')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateEmails) {
            throw new RuntimeException('Cannot restore the unique users.email index while duplicate email values exist.');
        }

        Schema::table('users', fn (Blueprint $table) => $table->unique('email'));
    }
};
