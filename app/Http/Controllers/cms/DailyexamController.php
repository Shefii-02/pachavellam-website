<?php

namespace App\Http\Controllers\cms;

use App\Models\DailyExam;
use App\Models\DailyExamattempt;
use App\Models\SampleLogin;
use App\Models\DailyExamdetails;
use App\Models\KpscSubject;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Support\Facades\Auth;
use App\Helper\Reply;
use App\Helper;
use Illuminate\Support\Str;

class DailyexamController extends Controller
{
    public function daily_exams()
    {
        if (!request()->filled('session') && !request()->boolean('legacy')) {
            return redirect(url('admin/exam/kpsc/series/daily'));   // seasons first
        }
        $exam_titles = DailyExam::where('section', 'Daily Exam')->groupBy('examtitle')->get('examtitle');
        // $exam_subjects = DailyExam::groupBy('subject')->get('subject');
        $exam_subjects = KpscSubject::where('status', 'show')->orderby('position')->get();


        return view('cms.daily-exam', compact('exam_titles', 'exam_subjects'));
    }

    public function daily_exams_store(Request $request)
    {
        $validated = $request->validate([
            'exam_date' => 'required',
            'subject' => 'required',
            'examtitle' => 'required',
            'exam_started' => 'required',
            'exam_ended' => 'required',
        ]);

        $new_one = DailyExam::where('exam_date', $request->exam_date)
            ->where('subject', $request->subject)
            ->where('examtitle', $request->examtitle)
            ->where('section', 'Daily Exam')
            ->first();

        if (!$new_one) {
            $new_one  = new DailyExam();
        }
        $new_one->section = "Daily Exam";
        $new_one->exam_date = date('Y-m-d', strtotime($request->exam_date));
        $new_one->started_at = date('Y-m-d H:i:s', strtotime($request->exam_started));
        $new_one->ended_at = date('Y-m-d H:i:s', strtotime($request->exam_ended));
        $new_one->cutoff_mark = $request->filled('cutoff_mark') ? (float) $request->cutoff_mark : null;
        if ($request->has('leaderboard_mode')) { foreach (\App\Support\LeaderboardChoice::columns($request->input('leaderboard_mode')) as $k => $v) { $new_one->$k = $v; } }
        $new_one->duration_min = $request->filled('duration_min') ? (int) $request->duration_min : null;
        $new_one->instruction_id = $request->filled('instruction_id') ? (int) $request->instruction_id : null;
        $new_one->subject = $request->subject;
        $new_one->examtitle = $request->examtitle;
        $new_one->series_season_id = $request->filled('series_season_id') ? (int) $request->series_season_id : null;
        $new_one->free_access = $request->boolean('free_access');
        if ($request->has('sort_no')) { $new_one->sort_no = $request->filled('sort_no') ? max(0, (int) $request->sort_no) : null; }
        $new_one->status = 0;

        try {
            $new_one->save();
            if ($request->has('question') && count($request->question) > 0) {

                $new_one = DailyExam::where('exam_date', $request->exam_date)
                    ->where('subject', $request->subject)
                    ->where('examtitle', $request->examtitle)
                    ->where('section', 'Daily Exam')
                    ->first();
                if (!$new_one) {
                    $new_one  = new DailyExam();
                }
                $new_one->section = "Daily Exam";
                $new_one->exam_date = date('Y-m-d', strtotime($request->exam_date));
                $new_one->started_at = date('Y-m-d H:i:s', strtotime($request->exam_started));
                $new_one->ended_at = date('Y-m-d H:i:s', strtotime($request->exam_ended));
                $new_one->cutoff_mark = $request->filled('cutoff_mark') ? (float) $request->cutoff_mark : null;
                if ($request->has('leaderboard_mode')) { foreach (\App\Support\LeaderboardChoice::columns($request->input('leaderboard_mode')) as $k => $v) { $new_one->$k = $v; } }
                $new_one->duration_min = $request->filled('duration_min') ? (int) $request->duration_min : null;
                $new_one->instruction_id = $request->filled('instruction_id') ? (int) $request->instruction_id : null;
                $new_one->subject = $request->subject;
                $new_one->examtitle = $request->examtitle;
        $new_one->series_season_id = $request->filled('series_season_id') ? (int) $request->series_season_id : null;
        $new_one->free_access = $request->boolean('free_access');
        if ($request->has('sort_no')) { $new_one->sort_no = $request->filled('sort_no') ? max(0, (int) $request->sort_no) : null; }

                try {
                    $new_one->save();

                    for ($i = 0; $i < count($request->question); $i++) {
                        $new_two = new DailyExamdetails();
                        $new_two->exam_id = $new_one->id;
                        $new_two->question = $request->question[$i];
                        $new_two->option_1 = $request->option1[$i];
                        $new_two->option_2 = $request->option2[$i];
                        $new_two->option_3 = $request->option3[$i];
                        $new_two->option_4 = $request->option4[$i];
                        $new_two->currect_ans = $request->answer[$i];
                        $new_two->save();
                    }

                    return redirect()->back()->with('message', 'Data added Successfully');
                } catch (Exception $e) {
                    dd($e);
                }
            } else {
                return redirect(kpsc_cms('daily-exam/edit/' . $new_one->id))
                    ->with('message', 'Successfully Created!');
            }
        } catch (Exception $e) {
            dd($e);
        }
    }
    public function daily_exams_show()
    {
        $date_list = DailyExam::where('section', 'Daily Exam')->select('exam_date')->groupBy('exam_date')->orderBy('exam_date', 'desc')->get();
        $exam_titles = DailyExam::where('section', 'Daily Exam')->groupBy('examtitle')->get('examtitle');
        // $exam_subjects = DailyExam::groupBy('subject')->get('subject');
        $exam_subjects = KpscSubject::where('status', 'show')->orderby('position')->get();
        $existingExams = DailyExam::where('section', 'Daily Exam')->orderBy('status', 'asc')->orderBy('created_at', 'desc')->take(25)->get();
        return view('cms.daily-exam-show', compact('date_list', 'exam_titles', 'exam_subjects', 'existingExams'));
    }


    public function exam_details_update(Request $request)
    {

        $exam_date    = $request->exam_date;
        $exam_started = $request->exam_started;
        $exam_ended   = $request->exam_ended;
        $examtitle    = $request->examtitle;
        $subject      = $request->subject;

        $new_one = DailyExam::where('id', $request->exam_id)->first() ?? abort(404);


        $new_one->section       = "Daily Exam";
        $new_one->exam_date     = date('Y-m-d', strtotime($exam_date));
        $new_one->started_at    = date('Y-m-d H:i:s', strtotime($request->exam_started));
        $new_one->ended_at      = date('Y-m-d H:i:s', strtotime($request->exam_ended));
        $new_one->cutoff_mark = $request->filled('cutoff_mark') ? (float) $request->cutoff_mark : null;
        if ($request->has('leaderboard_mode')) { foreach (\App\Support\LeaderboardChoice::columns($request->input('leaderboard_mode')) as $k => $v) { $new_one->$k = $v; } }
        $new_one->duration_min = $request->filled('duration_min') ? (int) $request->duration_min : null;
        $new_one->instruction_id = $request->filled('instruction_id') ? (int) $request->instruction_id : null;
        $new_one->subject       = $subject;
        $new_one->examtitle     = $examtitle;
        $new_one->explanation   = $request->explanation ?? null;

        try {
            $new_one->save();
        } catch (Exception $e) {
            dd($e);
        }

        return redirect()->back()->with('message', 'Data Updated Successfully');
    }


    public function daily_exams_date_based(Request $request)
    {

        $date_list  = DailyExam::where('section', 'Daily Exam')->where('exam_date', $request->date)->get() ?? abort(404);

        return view('cms.daily-exam-show-date_based', compact('date_list'));
    }

    public function daily_exams_edit($id)
    {
        $exam_subjects = KpscSubject::where('status', 'show')->orderby('position')->get();
        $exam_detail = DailyExam::where('id', $id)->first() ?? abort('404');
        return view('cms.daily-exam-edit', compact('exam_detail', 'exam_subjects'));
    }

    public function date_depend_subjects(Request $request)
    {
        $exam_subjects  = DailyExam::leftJoin('kpsc_subjects', 'kpsc_subjects.id', 'kpsc_daily_exams.subject')
            ->where('section', 'Daily Exam')
            ->where('exam_date', $request->date)
            ->select('kpsc_subjects.*')
            ->get();


        $listing = "";
        foreach ($exam_subjects as $list) {
            $listing .= '<option value="' . $list->id . '">' .
                $list->subject_title
                . '</option>';
        }

        return   $listing;
    }


    public function save_question($id, Request $request)
    {
        $validated = $request->validate([
            'question' => 'required',
            'option1' => 'required',
            'option2' => 'required',
            'option3' => 'required',
            'option4' => 'required',
            'answer' => 'required',
        ]);
        $new_two = new DailyExamdetails();
        $new_two->exam_id = $id;
        $new_two->question = $request->question ?? '';
        $new_two->option_1 = $request->option1 ?? '';
        $new_two->option_2 = $request->option2 ?? '';
        $new_two->option_3 = $request->option3 ?? '';
        $new_two->option_4 = $request->option4 ?? '';
        $new_two->currect_ans = $request->answer ?? '';
        $new_two->notes       = $request->explanation ?? '';

        $new_two->save();
        return redirect()->back()->with('message', 'Data Saved Successfully');
    }
    public function update_question($id, Request $request)
    {
        $validated = $request->validate([
            'question' => 'required',
            'option1' => 'required',
            'option2' => 'required',
            'option3' => 'required',
            'option4' => 'required',
            'answer' => 'required',
        ]);

        $new_two = DailyExamdetails::where('id', $id)->first() ?? abort(404);
        $new_two->question = $request->question;
        $new_two->option_1 = $request->option1;
        $new_two->option_2 = $request->option2;
        $new_two->option_3 = $request->option3;
        $new_two->option_4 = $request->option4;
        $new_two->currect_ans = $request->answer;
        $new_two->notes       = $request->explanation ?? '';
        $new_two->save();

        return redirect()->back()->with('message', 'Data Updated Successfully');
    }

    public function questionEdit(Request $request)
    {
        $exam_detail = DailyExamdetails::where('id', $request->id)->first() ?? abort(404);

        return view('cms.daily-edit-question', compact('exam_detail'))->render();
    }

    public function daily_exams_update($id, Request $request)
    {
        $new_two = DailyExam::where('id', $request->id)
            ->where('section', 'Daily Exam')
            ->first() ?? abort(404);

        $new_two->exam_date = date('Y-m-d', strtotime($request->exam_date));
        $new_two->started_at = date('Y-m-d H:i:s', strtotime($request->exam_started));
        $new_two->ended_at = date('Y-m-d H:i:s', strtotime($request->exam_ended));
        $new_two->cutoff_mark = $request->filled('cutoff_mark') ? (float) $request->cutoff_mark : null;
        if ($request->has('leaderboard_mode')) { foreach (\App\Support\LeaderboardChoice::columns($request->input('leaderboard_mode')) as $k => $v) { $new_two->$k = $v; } }
        $new_two->duration_min = $request->filled('duration_min') ? (int) $request->duration_min : null;
        $new_two->instruction_id = $request->filled('instruction_id') ? (int) $request->instruction_id : null;
        $new_two->subject = $request->subject;
        $new_two->examtitle = $request->examtitle;
        $new_two->series_season_id = $request->filled('series_season_id') ? (int) $request->series_season_id : null;
        $new_two->free_access = $request->boolean('free_access');
        if ($request->has('sort_no')) { $new_two->sort_no = $request->filled('sort_no') ? max(0, (int) $request->sort_no) : null; }
        $new_two->status    = $request->has('status') ? 1 : 0;
        $new_two->save();

        // back to where exams are managed: the exam's season, or the series page
        return redirect('admin/exam/kpsc/series/daily' . ($new_two->series_season_id ? '/seasons/' . $new_two->series_season_id : ''))->with('message', 'Data Updated Successfully');
    }


    public function questionDelete(Request $request)
    {
        $deleted = DailyExamdetails::where('id', $request->id)->delete();

        if (!$deleted) {
            return response()->json(['error' => 'Not found'], 404);
        }

        return response()->json(['success' => true]);
    }


    public function daily_exams_delete($id)
    {

        // already deleted (second click, reload): nothing to do, not an error
        DailyExamdetails::where('id', $id)->delete();

        return redirect()->back()->with('message', 'Data deleted Successfully');
    }

    public function daily_exams_delete_all($id)
    {
        DailyExam::where('id', $id)->update(['series_season_id' => null]);   // out of its season first (same as "take out of the season"), then gone for good
        DailyExamdetails::where('exam_id', $id)->delete();
        DailyExamattempt::where('exam_id', $id)->delete();
        DailyExam::where('id', $id)->delete();

        // DailyExam::leftJoin('kpsc_daily_exams_details', 'kpsc_daily_exams_details.exam_id', 'kpsc_daily_exams.id')->where('kpsc_daily_exams_details.exam_id', $id)->where('kpsc_daily_exams.id', $id)->delete();
        return redirect()->back()->with('message', 'Data deleted Successfully');
    }


    public function clear_leaderboard($id)
    {

        $date_based = DailyExamattempt::where('exam_id', $id)->delete();

        return redirect()->back()->with('message', 'Data deleted Successfully');
    }
}
