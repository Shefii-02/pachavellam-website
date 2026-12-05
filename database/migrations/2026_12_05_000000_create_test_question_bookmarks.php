<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('test_question_bookmarks')) {
            return;
        }
        Schema::create('test_question_bookmarks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('course_exam_id');
            $table->unsignedBigInteger('question_id');   // library question
            $table->timestamps();
            $table->unique(['user_id', 'question_id']);
            $table->index(['user_id', 'course_exam_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('test_question_bookmarks');
    }
};
