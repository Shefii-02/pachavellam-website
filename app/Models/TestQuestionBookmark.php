<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A question a student saved from a builder exam (OMR / test player); shown in My account > Saved questions. */
class TestQuestionBookmark extends Model
{
    protected $table = 'test_question_bookmarks';
    protected $guarded = [];
}
