<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When an exam's leaderboard opens: 'after_end' (once the exam has ended, as before) or 'always' (anyone can view it, even before attending). */
return new class extends Migration {
    public function up()
    {
        foreach (['kpsc_daily_exams', 'course_exams'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('leaderboard_mode', 12)->default('after_end');
            });
        }
    }

    public function down()
    {
        foreach (['kpsc_daily_exams', 'course_exams'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropColumn('leaderboard_mode');
            });
        }
    }
};
