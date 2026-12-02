<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Who an exam's leaderboard ranks: 'window' (only students who attended between the exam's start and end, as before) or 'all' (every first attempt, whatever the time). */
return new class extends Migration {
    public function up()
    {
        foreach (['kpsc_daily_exams', 'course_exams'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('leaderboard_scope', 8)->default('window');
            });
        }
    }

    public function down()
    {
        foreach (['kpsc_daily_exams', 'course_exams'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropColumn('leaderboard_scope');
            });
        }
    }
};
