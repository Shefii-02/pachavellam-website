<?php

namespace App\Http\Controllers\cms;

use App\Http\Controllers\Controller;
use App\Models\DailyExam;
use App\Models\DailyExamdetails;
use App\Models\QuestionBookmark;
use App\Services\McqExam;
use Illuminate\Http\Request;

/** Saved (bookmarked) MCQ questions: toggle from the player / solutions, and the list in My account. */
class McqBookmarkController extends Controller
{
    public function toggle(Request $request, $id)
    {
        $exam = DailyExam::where('section', '<>', 'Model Exam')->findOrFail($id);
        $d = $request->validate(['question_id' => 'required|integer']);
        $q = DailyExamdetails::where('exam_id', $exam->id)->findOrFail($d['question_id']);
        $mine = fn () => QuestionBookmark::where('user_id', auth()->id())->where('question_id', $q->id);
        if ($mine()->exists()) {
            $mine()->delete();
            $saved = false;
        } else {
            try {
                QuestionBookmark::create(['user_id' => auth()->id(), 'exam_id' => $exam->id, 'question_id' => $q->id]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                // the same tap arrived twice at once (double tap, retry): the question is already saved, which is what was asked
            }
            $saved = true;
        }

        return response()->json(['saved' => $saved, 'count' => self::countFor(auth()->id())]);
    }

    /** How many questions a student has saved, from every kind of exam. */
    public static function countFor(int $userId): int
    {
        return QuestionBookmark::where('user_id', $userId)->count()
            + (\Illuminate\Support\Facades\Schema::hasTable('test_question_bookmarks') ? \App\Models\TestQuestionBookmark::where('user_id', $userId)->count() : 0);
    }

    /** The saved questions of a student, newest first, grouped by exam: [count, groups]. */
    public static function groupsFor(int $userId): array
    {
        $mcq = app(McqExam::class);
        $marks = QuestionBookmark::where('user_id', $userId)->orderByDesc('id')->get();
        $qs = DailyExamdetails::whereIn('id', $marks->pluck('question_id'))->get()->keyBy('id');
        $exams = DailyExam::whereIn('id', $marks->pluck('exam_id')->unique())->get()->keyBy('id');
        $groups = [];   // one group per day the questions were saved, newest day first
        foreach ($marks as $m) {
            $q = $qs->get($m->question_id);
            $e = $exams->get($m->exam_id);
            if (!$q || !$e) {
                continue;
            }
            $day = ($m->created_at ?? now())->format('Y-m-d');
            $groups[$day]['date'] = $day;
            $groups[$day]['label'] = ($m->created_at ?? now())->format('d M Y');
            $groups[$day]['items'][] = ['id' => $q->id, 'exam_id' => $e->id, 'exam' => $e->examtitle ?: ($e->exam_title ?: 'Exam'), 'q' => McqExam::html($q->question), 'o' => $mcq->options($q), 'correct' => $mcq->correctIndex($q), 'notes' => McqExam::html($q->notes)];
        }

        // questions saved from builder (OMR) exams
        $tests = \Illuminate\Support\Facades\Schema::hasTable('test_question_bookmarks') ? \App\Models\TestQuestionBookmark::where('user_id', $userId)->orderByDesc('id')->get() : collect();
        if ($tests->isNotEmpty()) {
            $lq = \App\Models\LibraryQuestion::with('texts')->whereIn('id', $tests->pluck('question_id'))->get()->keyBy('id');
            $ce = \App\Models\CourseExam::whereIn('id', $tests->pluck('course_exam_id')->unique())->get()->keyBy('id');
            $html = fn ($q, $s) => $q->is_rich ? \App\Support\SafeHtml::clean((string) $s) : nl2br(e(trim((string) $s)));
            foreach ($tests as $m) {
                $q = $lq->get($m->question_id);
                $e = $ce->get($m->course_exam_id);
                $t = $q?->texts->firstWhere('lang', 'ml') ?? $q?->texts->first();
                if (!$q || !$e || !$t) {
                    continue;
                }
                $opts = [];
                for ($k = 1; $k <= \App\Models\LibraryQuestion::MAX_OPTIONS; $k++) {
                    if (trim(strip_tags((string) $t->{'option_' . $k})) !== '') {
                        $opts[$k] = $html($q, $t->{'option_' . $k});
                    }
                }
                $day = ($m->created_at ?? now())->format('Y-m-d');
                $groups[$day]['date'] = $day;
                $groups[$day]['label'] = ($m->created_at ?? now())->format('d M Y');
                $groups[$day]['items'][] = ['id' => $q->id, 'kind' => 'test', 'exam_id' => $e->id, 'exam' => $e->title ?: 'Exam', 'q' => $html($q, $t->question), 'o' => $opts, 'correct' => $q->correctList()[0] ?? 0, 'notes' => $html($q, $t->explanation)];
            }
            krsort($groups);
        }

        return [$marks->count() + $tests->count(), array_values($groups)];
    }

    /** My account > Saved questions: the same list on its own page. */
    public function index()
    {
        [$count, $groups] = self::groupsFor(auth()->id());

        return view('kpsc.mcq.bookmarks', ['title' => 'Saved questions', 'groups' => $groups, 'count' => $count]);
    }
}
