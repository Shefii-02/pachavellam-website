<?php

namespace App\Support;

/** The pages / features where an ad can be placed (checkboxes in admin/ads). The same keys are used by the website and the apps. */
class AdPages
{
    public const ALL = [
        'home' => 'Home',
        'exam' => 'Exam type page',
        'courses' => 'Course list',
        'course_detail' => 'Course details',
        'classes' => 'Free classes list',
        'class_player' => 'Free class player',
        'articles' => 'Free articles list',
        'article_detail' => 'Article / announcement page',
        'category' => 'Category page',
        'series' => 'Exam series list (daily / OMR / GK / CA / special)',
        'bulletin' => 'PSC Bulletin list',
        'exam_intro' => 'Exam instructions page (small ad, never while answering)',
        'exam_attend' => 'Daily exam attend page (one small ad below the Next button; leave off to keep it ad free while answering)',
        'exam_result' => 'Test result page (small ad, after the test)',
        'my_courses' => 'My courses (bought)',
        'html_page' => 'Uploaded HTML pages (/p/...)',
    ];

    /** Pages that are long paged lists (in-list ads and "every N items" make sense there). */
    public const LISTS = ['courses', 'classes', 'articles', 'category', 'series', 'bulletin'];
}
