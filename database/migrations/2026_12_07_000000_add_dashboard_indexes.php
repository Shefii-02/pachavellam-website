<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Indexes for the admin dashboard queries that could not use the existing ones. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('request_logs', function (Blueprint $t) {
            $t->index(['status', 'id'], 'request_logs_status_id_index');           // recent 5xx errors
            $t->index(['created_at', 'is_api', 'user_id'], 'request_logs_dash_index'); // today's distinct users
        });

        Schema::table('users', function (Blueprint $t) {
            $t->index('type', 'users_type_index');
        });
    }

    public function down(): void
    {
        Schema::table('request_logs', function (Blueprint $t) {
            $t->dropIndex('request_logs_status_id_index');
            $t->dropIndex('request_logs_dash_index');
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex('users_type_index');
        });
    }
};
