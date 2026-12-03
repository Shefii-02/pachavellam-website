<?php

namespace App\Http\Controllers\cms;

use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Banner;
use App\Models\Notification;
use App\Models\WhatsNew;
use App\Models\SpecialTab;
use App\Models\Ourvideos;
use App\Models\CategoryPaid;
use App\Models\CategoryFree;
use App\Models\SpecialVideo;
use App\Models\Bulletin;
use App\Models\SubcategoryFree;
use App\Models\ClassFree;
use App\Models\ClassPaid;
use App\Models\SubcategoryPaid;
use App\Models\NewmodalQa;
use App\Models\Syllabus;
use App\Models\Material;
use App\Models\PrevQuestion;
use App\Models\Pscresults;
use App\Models\CurrentAffairs;
use App\Models\Pscnews;
use App\Models\Capsule;
use App\Models\CapsuleComment;
use App\Models\CapsuleLike;
use App\Models\Timetable;
use App\Models\DailyBucket;
use App\Models\DailyExam;
use App\Models\DailyExamdetails;
use App\Models\User;
use App\Models\ExamDiscussion;
use App\Models\KpscSubject;
use Storage;
use Hash;
use Illuminate\Support\Str;
use App\Models\DailyExamattempt;
use Validator;
use App\Models\KpscSubjectActivities;
use App\Models\KpscActivities;
use App\Models\ModelExamAttempt;
use Carbon\Carbon;


class HomeController extends Controller
{
   
    /** The exam series cards the staff ticked in admin/home-exams (shared by the web home page and the app API). */
    public function homeSeriesCards(): array
    {
        // exam series the staff ticked in admin/home-exams: one card each (active season + its newest exams)
        $homeSeries = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('home_exam_series')) {
            $ticked = \Illuminate\Support\Facades\DB::table('home_exam_series')->where('show_home', true)->orderBy('position')->orderBy('id')->get();
            if ($ticked->count()) {
                $pc = app(\App\Http\Controllers\PublicCatalogController::class);
                $features = \App\Models\ExamFeature::where('status', 1)->orderBy('position')->get();
                $exams = \App\Models\CompetitiveExam::where('status', 1)->whereIn('id', $ticked->pluck('exam_id'))->get()->keyBy('id');
                $cards = [];
                $featureOf = ['daily-exams' => 'daily-exams', 'omr-exams' => 'omr-exams', 'gk-exams' => 'gk-exams', 'ca-exams' => 'premium-daily-ca', 'special-exams' => 'special-exams'];
                foreach ($ticked as $t) {
                    $ex = $exams[$t->exam_id] ?? null;
                    if (!$ex || !isset($featureOf[$t->series])) {
                        continue;
                    }
                    $cards[$ex->id] = $cards[$ex->id] ?? collect($pc->provide($ex, $features))->keyBy('slug');
                    $card = $cards[$ex->id][$featureOf[$t->series]] ?? null;
                    if ($card && (count($card->seasons) || count($card->items))) {   // empty series are skipped
                        $card->badge = $ex->short_name ?: $ex->name;
                        $card->all = url($ex->slug . '/' . $t->series);
                        $card->accent = $ex->color ?: '#0a8f5b';
                        $card->examSlug = $ex->slug;
                        $homeSeries[] = $card;
                    }
                }
            }
        }

        return $homeSeries;
    }

    public function homepage(){
    
        $banner         = Banner::where('status',1)->orderby('position')->get();
        // banners, what's new, announcements, articles, notifications: the shared content (shown for every exam type on the home page)
        $live = fn ($kind) => \App\Models\ContentItem::ofKind($kind)->live()
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', today()))->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', today()));
        $noftify        = $live('notification')->orderByDesc('published_at')->orderByDesc('id')->limit(10)->get();
        $announcements  = $live('announcement')->with('exams:id,short_name,name,color')->orderByDesc('is_pinned')->orderByDesc('published_at')->orderByDesc('id')->limit(8)->get();
        $whatsnew       = $live('whats_new')->orderBy('position')->get();
        $specialtab     = $live('banner')->orderBy('position')->get();
        $ourvideos      = Ourvideos::where('status',1)->orderby('position')->get();
        $category_paid  = CategoryPaid::where('status',1)->orderby('position')->get();
        // $category_free  = CategoryFree::where('status',1)->orderby('position')->get();
        $category_free  = KpscSubject::where('status','show')->where('type','parent')->orderby('position')->get();
        $specialvideos  = \App\Models\ContentItem::homeVideos();
        $psc_news       = \App\Models\ContentItem::ofKind('article')->live()->with('exams:id,short_name,name,color')->orderByDesc('published_at')->orderByDesc('id')->limit(8)->get();
        
        date_default_timezone_set('Asia/Kolkata');
        
        $next_exam = DailyExam::where('section','Daily Exam')->where('ended_at','>',date('Y-m-d H:i:s'))->where('status',1)->orderby('started_at')->first();
        
        // stories (picture strip), exam types and the newest published courses
        // exam types are the tabs of "What are you preparing for?", their top categories (with sub category names) the cards
        $examTypes = \App\Models\CompetitiveExam::where('status', 1)->orderBy('position')
            ->with(['categories' => fn ($q) => $q->whereNull('parent_id')->where('status', 1)->orderBy('position')->orderBy('id')->with(['children' => fn ($c) => $c->where('status', 1)])])->get();
        // upcoming live classes first (soonest first), then the latest recorded ones
        $classQ = fn () => \App\Models\ContentItem::ofKind('promo_class')->live()->with('exams:id,short_name,name,color');
        $upcoming = $classQ()->where('mode', 'live')->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->limit(12)->get();
        $freeClasses = $upcoming->concat($classQ()->whereNotIn('id', $upcoming->pluck('id'))->orderByDesc('scheduled_at')->orderByDesc('id')->limit(12 - $upcoming->count())->get())->values();
        $newCourses = \App\Models\ExamCourse::with('exam:id,short_name,name,color')->where('status', 'published')->where('slug', 'not like', 'series-%')->orderByDesc('id')->limit(8)->get();

        // website numbers, founder note, team and FAQs (managed under Website content), and live counters
        $site = fn ($kind) => \App\Models\ContentItem::ofKind($kind)->live()->orderBy('position')->orderBy('id');
        $stats = $site('stat')->get();
        $founder = $site('founder')->first();
        $team = $site('team_member')->get();
        $faqs = $site('faq')->get();
        $liveTests = \App\Models\CourseExam::where('status', 'published')->where('start_at', '>=', now())->count()
            + (\Illuminate\Support\Facades\Schema::hasTable('kpsc_daily_exams') ? DB::table('kpsc_daily_exams')->where('status', 1)->where('ended_at', '>', now())->count() : 0);
        $mockTests = \App\Models\CourseExam::where('status', 'published')->count()
            + (\Illuminate\Support\Facades\Schema::hasTable('kpsc_daily_exams') ? DB::table('kpsc_daily_exams')->where('status', 1)->count() : 0);
        $pyqCount = \Illuminate\Support\Facades\Schema::hasTable('prev_questionpaper') ? DB::table('prev_questionpaper')->count() : 0;
        $liveClassCount = $upcoming->count();

        // "Try out our live experience": upcoming (or live now) free classes and free tests with a countdown;
        // when nothing is scheduled the latest recorded classes / open tests are shown as "available now"
        $liveSoon = $classQ()->where('mode', 'live')->where('scheduled_at', '>=', now()->subHours(2))->orderBy('scheduled_at')->limit(12)->get();
        $liveClasses = ($liveSoon->count() ? $liveSoon : $classQ()->orderByDesc('scheduled_at')->orderByDesc('id')->limit(8)->get())
            ->map(fn ($c) => (object) [
                'title' => $c->title, 'by' => $c->exams->pluck('short_name')->filter()->implode(', '), 'url' => $c->publicUrl(),
                'thumb' => $c->image ? Storage::url('files/' . $c->image) : (($v = \App\Services\ClassSource::youtubeId((string) $c->link_url)) ? 'https://img.youtube.com/vi/' . $v . '/hqdefault.jpg' : null),
                'starts' => $c->mode === 'live' ? $c->scheduled_at : null, 'ends' => $c->mode === 'live' && $c->scheduled_at ? $c->scheduled_at->copy()->addHours(2) : null,
                'exams' => $c->exams->pluck('id')->all(), 'tag' => $c->mode === 'live' ? 'Live class' : 'Recorded class',
            ]);
        $freeTests = \App\Models\CourseExam::with('course:id,slug,title')->where('status', 'published')->where('is_paid', false)
            ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', now()))->whereNotNull('start_at')->where('start_at', '<=', now()->addDays(15))
            ->orderBy('start_at')->limit(12)->get()
            ->map(fn ($t) => (object) ['id' => $t->id, 'title' => $t->title, 'by' => $t->course->title ?? '', 'url' => url('tests/' . $t->id), 'thumb' => null,
                'starts' => $t->start_at, 'ends' => $t->end_at, 'exams' => [$t->exam_id], 'tag' => ($t->duration_minutes ? $t->duration_minutes . ' min · ' : '') . 'Free test']);
        // tests of free seasons (a season is free when it has no price); the season name is shown on the card
        if (\Illuminate\Support\Facades\Schema::hasTable('exam_seasons')) {
            $access = app(\App\Services\SeasonAccess::class);
            $freeSeasons = \App\Models\ExamSeason::where('status', 'published')->get()->reject(fn ($se) => $access->isPaid($se))->keyBy('id');
            if ($freeSeasons->count()) {
                $seasonal = \App\Models\CourseExam::with('course:id,slug,title')->where('status', 'published')->whereIn('season_id', $freeSeasons->keys())
                    ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', now()))->whereNotNull('start_at')->where('start_at', '<=', now()->addDays(15))
                    ->whereNotIn('id', $freeTests->pluck('id'))->orderBy('start_at')->limit(12)->get()
                    ->map(fn ($t) => (object) ['id' => $t->id, 'title' => $t->title, 'by' => $freeSeasons[$t->season_id]->title, 'url' => url('tests/' . $t->id), 'thumb' => null,
                        'starts' => $t->start_at, 'ends' => $t->end_at, 'exams' => [$t->exam_id], 'tag' => 'Season · Free test']);
                $freeTests = $freeTests->concat($seasonal);
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('kpsc_daily_exams')) {
            $kpscId = $examTypes->firstWhere('slug', 'kpsc')?->id;
            $freeTests = $freeTests->concat(DailyExam::where('section', 'Daily Exam')->where('status', 1)->where('ended_at', '>', now())->orderBy('started_at')->limit(8)->get()
                ->map(fn ($d) => (object) ['title' => $d->examtitle ?: 'Daily exam', 'by' => 'Kerala PSC daily exam', 'url' => url('kpsc/daily-exam/' . $d->exam_date . '/' . $d->id), 'thumb' => null,
                    'starts' => $d->started_at ? \Illuminate\Support\Carbon::parse($d->started_at) : null, 'ends' => $d->ended_at ? \Illuminate\Support\Carbon::parse($d->ended_at) : null, 'exams' => array_filter([$kpscId]), 'tag' => 'Daily exam']));
        }
        $freeTests = $freeTests->sortBy(fn ($t) => $t->starts ? $t->starts->timestamp : 0)->values();

        // capsules (image or short note cards, managed under Home page content > Capsule), newest first
        $capsules = Capsule::with('exams:id')->where('status', 1)->orderByDesc('position')->orderByDesc('id')->limit(16)->get();

        // associate partners, our key points, FAQs by group
        $partners = $site('partner')->get();
        $keyPoints = $site('key_point')->get();
        $faqGroups = $faqs->groupBy(fn ($f) => isset(\App\Models\ContentItem::FAQ_GROUPS[$f->type]) ? $f->type : 'general');
        $primeFeatures = \App\Http\Controllers\PrimeController::FEATURES;

        $rankRows = app(\App\Services\StudentProgress::class)->publicBoard(null, 20);

        $homeSeries = $this->homeSeriesCards();

        return view('kpsc.index',compact('homeSeries', 'rankRows', 'banner', 'noftify', 'whatsnew', 'specialtab', 'ourvideos', 'category_free', 'category_paid','specialvideos','psc_news','next_exam','examTypes','newCourses','announcements','freeClasses','stats','founder','team','faqs','liveTests','mockTests','pyqCount','liveClassCount',
            'liveClasses', 'freeTests', 'partners', 'keyPoints', 'faqGroups', 'primeFeatures', 'capsules'));
    }
    
    public function homepage_new(){
        $banner         = Banner::where('status',1)->orderby('position')->get();
        $noftify        = Notification::orderby('created_at','desc')->get();
        $whatsnew       = WhatsNew::where('status',1)->orderby('position')->get();
        $specialtab     = SpecialTab::where('status',1)->orderby('position')->get();
        $ourvideos      = Ourvideos::where('status',1)->orderby('position')->get();
        $category_paid  = CategoryPaid::where('status',1)->orderby('position')->get();
        $category_free  = KpscSubject::where('status','show')->orderby('position')->get();
        $specialvideos  = \App\Models\ContentItem::homeVideos();
        $psc_news       = Pscnews::where('status',1)->orderby('id','desc')->limit(10)->get();
        
        date_default_timezone_set('Asia/Kolkata');
        
        $next_exam = DailyExam::where('section','Daily Exam')->where('ended_at','>',date('Y-m-d H:i:s'))->orderby('started_at')->where('status',1)->first();
        
        return view('kpsc.new-index',compact('banner', 'noftify', 'whatsnew', 'specialtab', 'ourvideos', 'category_free', 'category_paid','specialvideos','psc_news','next_exam'));
    }
    public function subject_category_related($category_name){
     
        $title = "Kerala PSC ".$category_name ;
        $redirection = url('kpsc');
        
        $subject_dtls      = KpscSubject::where('slug_name',$category_name)->firstOrFail();
        $subcategory_check  = KpscSubject::where('parent_id',$subject_dtls->id)->orderby('position')->get();
        // $category_name      = $subject_dtls->category_name;
        if(count($subcategory_check)>0){
            return view('kpsc.sub-subject',compact('subcategory_check','category_name','title','redirection'));
        }
        else{
            // $free_classlist = ClassFree::where('category_id',$subject_dtls->id)->orderby('position')->get();
// free_classlist
            $kpsc_subject_activity = KpscSubjectActivities::leftJoin('kpsc_activities','kpsc_activities.id','kpsc_subject_activities.activity_id')
                                ->where('kpsc_subject_activities.subject_id',$subject_dtls->id)
                                ->where('kpsc_activities.status','show')
                                ->select('kpsc_activities.*')->get();
                             
            $kpsc_activity = KpscActivities::where('kpsc_activities.status','show')->get();
            
                                
            return view('kpsc.subject',compact('category_name','title','redirection','kpsc_subject_activity','kpsc_activity'));
           
        }

    }
    public function sub_subject_category_related($category_name,$sub_category){
   
        $title = "Kerala PSC ".$sub_category ;
        $redirection = url('kpsc/subject/'.$category_name);
        $kpsc_activity = KpscActivities::where('kpsc_activities.status','show')->get();
        
        $subject_dtls      = KpscSubject::where('slug_name',$category_name)->where('type','parent')->firstOrFail();
     
        $sub_subject_dtls    = KpscSubject::where('parent_id',$subject_dtls->id)->where('slug_name',$sub_category)->orderby('position')->firstOrFail();
           
        $kpsc_subject_activity = KpscSubjectActivities::leftJoin('kpsc_activities','kpsc_activities.id','kpsc_subject_activities.activity_id')
                                ->where('kpsc_subject_activities.subject_id',$sub_subject_dtls->id)
                                ->where('kpsc_activities.status','show')
                                ->select('kpsc_activities.*')
                                ->where('kpsc_activities.status','show')->get();

                                
        return view('kpsc.subject',compact('title','redirection','sub_category','category_name','kpsc_subject_activity','kpsc_activity')); 
    }
    
 
 
 
    

    public function explore(){
        $title = "Explore Subjects";
        $redirection = url('kpsc');
        $category_paid  = CategoryPaid::where('status',1)->orderby('position')->get();
        $category_free  = CategoryFree::where('status',1)->orderby('position')->get();
        return view('kpsc.explore',compact('category_free', 'category_paid','title','redirection'));
    }

    public function bulletin(Request $request){
         $title = "Psc Bulletin";
        $redirection = url('kpsc');
        $pscbulletin  = Bulletin::where('status',1)
                                ->orderby('month_year','desc')
                                ->orderBy('issue', 'desc')
                                ->paginate(8);
                                
        if ($request->ajax()) {
           
            return view('kpsc.psc-bulletin-load-more',compact('pscbulletin'));
        }
        
        return view('kpsc.psc-bulletin',compact('pscbulletin','title','redirection')); 


    }

    /** One bulletin, read in the page (PDF viewer, as the OMR exam shows its question paper) with a download button. */
    /** Any PDF kept in our public storage, shown in the inline viewer (Open and Download are in its bar). */
    public function pdfViewer(Request $request){
        $path = (string) $request->query('f');
        if (strpos($path, '/storage/') !== 0 || strpos($path, '..') !== false || !preg_match('/\.pdf$/i', $path)) {
            abort(404);
        }
        $title = trim(strip_tags((string) $request->query('t'))) ?: 'PDF';
        $fileUrl = url($path);

        return view('kpsc.pdf-view', compact('title','fileUrl'));
    }

    public function bulletinShow($id){
        $bulletin = Bulletin::where('status',1)->findOrFail($id);
        $title = 'PSC Bulletin ' . date('F Y', strtotime($bulletin->month_year));
        $fileUrl = url(Storage::url('bullet-in/'.$bulletin->file_name));
        $others = Bulletin::where('status',1)->where('id','!=',$bulletin->id)->orderby('month_year','desc')->orderBy('issue','desc')->limit(6)->get();

        return view('kpsc.psc-bulletin-show',compact('bulletin','title','fileUrl','others'));
    }

    public function notify(){
        $title = "Notification";
        $redirection = url('kpsc');
        $noftify    = Notification::orderby('created_at','desc')->get();
        return view('kpsc.notify',compact('noftify','title','redirection')); 
    }

    public function freecategory_related($category_name){

        $title = ucfirst($category_name);
        $redirection = url('kpsc/explore');
        $category_free      = CategoryFree::where('name_slug',$category_name)->first();
        $subcategory_check  = SubcategoryFree::where('category_id',$category_free->id)->orderby('position')->get();
        $category_name      = $category_free->category_name;
        if(count($subcategory_check)>0){
            return view('kpsc.free_subcategory',compact('subcategory_check','category_name','title','redirection'));
        }
        else{
            $free_classlist = ClassFree::where('category_id',$category_free->id)->orderby('position')->get();

             return view('kpsc.class-list',compact('free_classlist','category_name','title','redirection'));
           
        }

    }

    public function freesubcategory_related($subcategory_name){
        $title = ucfirst($subcategory_name);
        $redirection = url('kpsc/explore');
        $subcategory_check  = SubcategoryFree::where('name_slug',$subcategory_name)->first();
        $category_free      = CategoryPaid::where('id',$subcategory_check->id)->first();
        $category_name      = $category_free->category_name;
        $free_classlist = ClassFree::where('category_id',$subcategory_check->category_id)
                                    ->where('subcategory_id',$subcategory_check->id)
                                    ->orderby('position')
                                    ->get();
        
        return view('kpsc.class-list',compact('free_classlist','category_name','title','redirection'));

    }

    public function paidcategory_related($category_name){
        $title = ucfirst($category_name);
        $redirection = url('kpsc/explore');
        $category_free      = CategoryPaid::where('name_slug',$category_name)->first();
        $subcategory_check  = SubcategoryPaid::where('category_id',$category_free->id)->orderby('position')->get();
        $category_name      = $category_free->category_name;
        if(count($subcategory_check)>0){
            return view('kpsc.paid_subcategory',compact('subcategory_check','category_name','title','redirection'));
        }
        else{
            $free_classlist = ClassPaid::where('category_id',$category_free->id)->orderby('position')->get();

             return view('kpsc.class-list',compact('free_classlist','category_name','title','redirection'));
           
        }
    }
    public function paidsubcategory_related($subcategory_name){
        $title = ucfirst($subcategory_name);
        $redirection = url('kpsc/explore');
        $subcategory_check  = SubcategoryPaid::where('name_slug',$subcategory_name)->first();
        $category_free      = CategoryPaid::where('id',$subcategory_check->id)->first();
        $category_name      = $category_free->category_name;
        $free_classlist = ClassPaid::where('category_id',$subcategory_check->category_id)
                                    ->where('subcategory_id',$subcategory_check->id)
                                    ->orderby('position')
                                    ->get();
        
        return view('kpsc.class-list',compact('free_classlist','category_name','title','redirection'));
    }

    public function question_answer(){
        $title = 'Psc New Pattern';
        $redirection = url('kpsc');
        $first  = NewmodalQa::orderby('created_at','asc')->first();
        $first = $first->id;
        $latest_date = NewmodalQa::orderby('created_at','desc')->first();
        $latest = NewmodalQa::where('created_at',$latest_date->created_at)->orderby('created_at','asc')->first();
         $latest = $latest->id;
        return view('kpsc.psc-pattern',compact('first','latest','title','redirection'));
    }

    public function question_answer_id($id){
         $title = 'Psc New Pattern';
         
        $redirection = url('kpsc/psc-new-pattern');
        
        if($id == 'all'){
            $question_list  = NewmodalQa::orderby('created_at','asc')->get();
            return view('kpsc.new-modal-qa-all',compact('title','redirection','question_list'));
        }
        else{
            $list_details  = NewmodalQa::where('id',$id)->first();
            return view('kpsc.new-modal-qa-single',compact('title','redirection','list_details','id'));
        }
        
        
        
    }
    
    public function new_modal_qa_check_answer(Request $request){
    
        $answer = $request->click_ans;
        $qstn = $request->question_no;
        
        $check = NewmodalQa::where('id',$qstn)->where('currect_ans',$answer)->first();
        
        if($check){
            return 1;
        }
        else{
            return 0;
        }
    }

    public function daily_ca(){
        $title = 'Daily Current Affairs';
        $redirection = url('kpsc');
        $daily_ca_year = CurrentAffairs::groupBy('year')->orderBy('year','desc')->get('year');
        return view('kpsc.psc-daily-ca',compact('daily_ca_year','title','redirection'));
    }

    public function daily_ca_sub($year){
        $title = 'Daily Current Affairs-'.$year;
        $redirection = url('kpsc/psc-daily-current-affairs');
        $daily_ca_month = CurrentAffairs::where('year',$year)->groupBy('month')->get('month');
        $daily_ca_month = $daily_ca_month->map(function ($item) {
            $monthNumber = date('m', strtotime($item['month']));
            $item['month_number'] = $monthNumber;
            return $item;
        });


        return view('kpsc.psc-daily-ca-month',compact('daily_ca_month','year','title','redirection'));
    }

    public function daily_ca_day($year,$month){
        $month = remove_slug($month);
        $title = 'Daily Current Affairs-'.$year.'-'.$month;
        $redirection = url('kpsc/psc-daily-current-affairs/'.$year);
        // ->groupBy('day')
        $daily_ca_day = CurrentAffairs::where('year',$year)->where('month',$month)->orderBy('created_at')->select('day','type','title','file_name')->get();
    
        $daily_ca_day = $daily_ca_day->unique(function ($item) { return $item['day'] . $item['type'] . $item['title'] . $item['file_name'];});
        
        if($daily_ca_day->where('day','<>',null)->count()==0){
            $daily_ca_day = CurrentAffairs::where('year',$year)->where('month',$month)->orderBy('created_at')->get();
        }  
        
        return view('kpsc.psc-daily-ca-day',compact('daily_ca_day','year','month','title','redirection'));
    }
    
    public function daily_ca_single_day($year,$month,$day){
        $title = 'Daily Current Affairs-'.$year.'-'.$month;
        if($month == 'march'){
            
        }
        else
        {
        $day = remove_slug($day);
        }
        $redirection = url('kpsc/psc-daily-current-affairs/'.$year.'/'.$month);
        $daily_ca_day_single = CurrentAffairs::where('year',$year)->where('month',$month)->where('day',$day)->get();
        
        return view('kpsc.psc-daily-ca-day-single',compact('daily_ca_day_single','year','month','day','title','redirection'));
    }
    
    public function psc_material(){
        $title = 'Study Material';
        $redirection = url('kpsc');
        $material_type = Material::groupBy('type')->get('type');
        return view('kpsc.psc-material',compact('material_type','title','redirection'));
    }

    public function psc_material_sub_category($sub){
        $title = 'Study Material';
        $redirection = url('kpsc/psc-material');
        $sub_category = str_replace('-',' ',$sub);
        $material_list = Material::where('type',$sub_category)->get(); 
        return view('kpsc.psc-sub-material',compact('material_list','title','redirection'));
    }

    public function psc_syllabus(){
        $title = 'Psc Syllabus';
        $redirection = url('kpsc');
        $syllabus_type = Syllabus::groupBy('type')->get('type'); 
        return view('kpsc.psc-syllabus',compact('syllabus_type','title','redirection'));
    }

    public function psc_syllabus_sub_category($sub){
         $title = 'Psc Syllabus';
        $redirection = url('kpsc/psc-syllabus');
        $sub_category = str_replace('-',' ',$sub);
        $syllabus_list = Syllabus::where('type',$sub_category)->orderBy('date','desc')->get(); 
        return view('kpsc.psc-sub-syllabus',compact('syllabus_list','title','redirection'));
    }

    public function prev_qstn_ans(){
         $title = 'Psc PYQ Paper & Ans Key';
        $redirection = url('kpsc');
        $prev_type = PrevQuestion::groupBy('category')->get('category'); 
        return view('kpsc.psc-question-answer',compact('prev_type','title','redirection'));
    }

    public function prev_qstn_ans_sub_category($sub){
         $title = 'Psc PYQ Paper & Ans Key';
        $redirection = url('kpsc');
        $category = str_replace('-',' ',$sub);
        $prev_type = PrevQuestion::where('category',$category)->groupBy('subcategory')->get('subcategory'); 
        return view('kpsc.psc-question-answer-sub_category',compact('prev_type','category','title','redirection'));
    }

    public function prev_qstn_ans_list($category,$sub_category){
       
         $title = 'Psc PYQ Paper & Ans Key';
        $redirection = url('kpsc');
         $category = remove_slug($category);
        $sub_category = remove_slug($sub_category);
        $qstn_answer_key = PrevQuestion::where('category',$category)->where('subcategory',$sub_category)->orderBy('id','desc')->get(); 
       
        return view('kpsc.psc-prev-qstn-anskey',compact('qstn_answer_key','category','sub_category','title','redirection'));
        
    }

    public function psc_results(){
         $title = 'Psc Results';
        $redirection = url('kpsc');
        $results_type = Pscresults::groupBy('type')->get('type'); 
        
        
        
        return view('kpsc.psc-results',compact('results_type','title','redirection'));
        
        
    }

    public function  psc_results_sub_category($sub){
        $title = 'Psc Results';
        $redirection = url('kpsc');
        $sub_category = str_replace('-',' ',$sub);
        $results_list = Pscresults::where('type',$sub_category)->get(); 
        
        
        
        return view('kpsc.psc-results-list',compact('results_list','title','redirection'));
    }

    public function psc_special_videos(){
         $title = 'Special Videos';
        $redirection = url('kpsc');
        $spcl_video = \App\Models\ContentItem::homeVideos();
        return view('kpsc.psc-special-video-list',compact('spcl_video','title','redirection'));
    }

    public function psc_our_videos(){
        $title = 'Our Videos';
        $redirection = url('kpsc');
        $our_video = Ourvideos::get();
        return view('kpsc.psc-our-video-list',compact('our_video','title','redirection'));
    }
    
    public function  news_all(){
        $title = 'All News';
        $redirection = url('kpsc');
        
        $psc_news       = Pscnews::where('status',1)->orderby('id','desc')->get();
        
        return view('kpsc.news-all',compact('psc_news','title','redirection'));
    }
    
    public function  news_view($id){
     
        $psc_news       = Pscnews::where('id',$id)->first();
        abort_if(!$psc_news, 404);
        $title = 'Latest News';
        $redirection = url('kpsc/news-all');
        
        return view('kpsc.news-single',compact('psc_news','title','redirection'));
    }
    
    public function feed_show(){
        $title = 'Pachavellam Feed';
        $redirection = url('kpsc');
  
   $noftify        = Notification::orderby('created_at','desc')->get();

        $capsule_list = Capsule::orderby('created_at','desc')->get();
        return view('kpsc.feed-show',compact('title','redirection','capsule_list','noftify'));
    }
    
    public function feed_comments_show(Request $request){
        $comments = CapsuleComment::where('cap_id',$request->id)->orderby('created_at','desc')->get();
        
        $data = "";
                    // <!--<img src="https://i.imgur.com/yTFUilP.jpg" alt="" class="rounded-circle" width="40" height="40">-->
                    // <!--<h4 class="text-light">Jhon Doe</h4>-->
                    
        foreach($comments as $list){
            $data  .=    '<div class="comment col-12 mt-1 text-justify bg-dark float-left">
                            <span  class="text-light  float-right">- '.date('d-M, Y',strtotime($list->created_at)).'</span>
                            <br>
                            <p class="text-light">'.e($list->comment).'</p>
                          </div>';
        }

        return $data;
    }
    
    public function feed_like(Request $request){
        $request->validate(['id' => 'required|integer|exists:capsule,id']);

        $check_liked_or_not = CapsuleLike::where('cap_id',$request->id)->where('ip_adress',$request->ip())->first();
        if(!$check_liked_or_not){
            $feed_like = new CapsuleLike;
            $feed_like->cap_id = $request->id;
            $feed_like->ip_adress = $request->ip();
            $feed_like->save();
        }
        
        return count(CapsuleLike::where('cap_id',$request->id)->get());
    }
    public function feed_comments_store(Request $request){
        $request->validate(['post_id' => 'required|integer|exists:capsule,id', 'comments' => 'required|string|max:255']);
        $comments_store = new CapsuleComment;
        $comments_store->comment  =  $request->comments;
        $comments_store->cap_id = $request->post_id;
        $comments_store->ip_adress = $request->ip();
        $comments_store->save();
        
        $comments = CapsuleComment::where('cap_id',$request->post_id)->orderby('created_at','desc')->get();
       
         $data = array();
        $data[0] = "";
        
        foreach($comments as $list){
            $data[0]  .=    '<div class="col-12 comment mt-1 text-justify bg-dark float-left">
                            <span  class="text-light float-right">- '.date('d-M, Y',strtotime($list->created_at)).'</span>
                            <br>
                            <p class="text-light">'.e($list->comment).'</p>
                        </div>';
        }
        $data[1] = "";
        $data[1] = count(CapsuleComment::where('cap_id',$request->post_id)->get());
        
        return $data;
        
    }
    
    public function time_tables(){
        $title = 'Pachavellam Education :: Time Table';
        $redirection = url('kpsc');
        $time_table = Timetable::orderby('position')->where('status',1)->get();
        return view('kpsc.time_table',compact('title','redirection','time_table'));
    }
    
    
    public function live_class(){
        return view('kpsc.live-class');
    }

    
    
    public function daily_bucket(){
        $title = 'Daily Fact Bucket :: Roaring 40`s';
        $redirection = url('kpsc');
        $today = date('Y-m-d');
        $dailyBucket_list = DailyBucket::orderby('class_date','desc')->orderby('created_at','desc')->get();
        
        return view('kpsc.daily_bucket',compact('title','redirection','dailyBucket_list'));
        
    }
    
        
    public function daily_bucket_single($id){
        
        $title = 'Daily Fact Bucket :: Roaring 40`s';
        $redirection = url('kpsc');
        $dailyBucket = DailyBucket::where('id',$id)->first();
       
        $dailyBucket_list = DailyBucket::where('day_title',$dailyBucket->day_title)->orderBy('id','desc')->get(); 
      
        return view('kpsc.daily_bucket_show',compact('title','redirection','dailyBucket_list'));
    }
    
        
    public function daily_bucket_show_pdf($date,$pdf_name){
        $title       = 'Daily Fact Bucket :: Roaring 40`s';
        $redirection = url('kpsc/daily-bucket');
        $url         = $pdf_name;
        
         $dailyBucket_list = DailyBucket::where('class_date',$date)->get();
         
        return view('kpsc.daily_bucket_show_pdf',compact('title','redirection','url','dailyBucket_list'));
        
    }
    
    
    
    public function psc_download_count(Request $request){
        Bulletin::where('id',$request->dwn_id)->increment('download', 1);
        
    }
    
    public function get_model_exam_dates(){
        $date_list = DailyExam::leftJoin('kpsc_subjects','kpsc_subjects.id','kpsc_daily_exams.subject')
                                ->select('kpsc_daily_exams.*','kpsc_subjects.subject_title')
                                ->where('section','Model Exam')
                                ->orderby('exam_date')->get();
         
         return view('kpsc.model-exam',compact('date_list'));
    }
    
    
    /** An exam of a season has a readable address (season slug + exam title slug): the old date / id address sends the browser there (temporary redirect, the query such as ?start=1 is kept). */
    private function toSlugAddress($id)
    {
        $request = request();
        if (!$request->isMethod('GET') || $request->attributes->get('slug_address')) {
            return null;
        }
        $exam = DailyExam::find($id);
        if (!$exam || !$exam->series_season_id || $exam->publicUrl() === $exam->legacyUrl()) {
            return null;
        }

        return redirect($exam->publicUrl() . ($request->getQueryString() ? '?' . $request->getQueryString() : ''));
    }

    public function get_model_date_based_questions($date,$id){
        if ($to = $this->toSlugAddress($id)) {
            return $to;
        }
        $examdetails = DailyExam::leftJoin('kpsc_model_exams_details','kpsc_model_exams_details.exam_id','kpsc_daily_exams.id')
                                ->where('kpsc_daily_exams.id',$id)
                                ->select('kpsc_daily_exams.*','kpsc_model_exams_details.qp_file','kpsc_model_exams_details.answer_file')
                                ->first();
        
        abort_if(!$examdetails, 404);
        $instruction = \App\Models\ExamInstruction::forExam($examdetails, 'omr');
        if (!$examdetails->hasStarted()) {   // before the start time only the instructions and the countdown: no paper, key or marks
            return view("kpsc.model-exam-single", ['examdetails' => $examdetails, 'instruction' => $instruction, 'notStarted' => true, 'startsAt' => $examdetails->startIso(),
                'uploaded' => false, 'timing' => ['avg' => null, 'count' => 0], 'myMark' => null, 'myTime' => null]);
        }
        $myMark = ModelExamAttempt::where('exam_id',$id)->where('user_id',auth()->id())->first();
        $uploaded = (bool) $myMark;
        $myTime = \Illuminate\Support\Facades\DB::table('omr_exam_times')->where('exam_id',$id)->where('user_id',auth()->id())->value('seconds');

        $timing = \App\Http\Controllers\cms\ExamTimeController::stats($id);

        return view("kpsc.model-exam-single",compact('examdetails','instruction','uploaded','timing','myMark','myTime'));

    }
     
   
    
    public function model_exam_answerkey($date,$id,Request $request){
        
        $examdetails = DailyExam::leftJoin('kpsc_model_exams_details','kpsc_model_exams_details.exam_id','kpsc_daily_exams.id')
                                ->where('kpsc_daily_exams.id',$id)
                                ->select('kpsc_daily_exams.*','kpsc_model_exams_details.qp_file','kpsc_model_exams_details.answer_file')
                                ->first();
        
        abort_if(!$examdetails, 404);
        if (!$examdetails->hasStarted()) {
            return redirect(url('kpsc/model-exam/' . $date . '/' . $id));   // the answer key opens with the exam
        }

        return view("kpsc.model-exam-answerkey",compact('examdetails'));
    }
    
    public function store_model_exam_results($id,Request $request){
        date_default_timezone_set('Asia/Kolkata');
        $user = auth()->user();
        if (!DailyExam::findOrFail($id)->hasStarted()) {
            return redirect()->back()->with('success', 'Marks can be uploaded after the exam starts.');
        }
        $request->validate(['correct_answer' => 'required|integer|min:0', 'wrong_answer' => 'required|integer|min:0']);
        $new_one = ModelExamAttempt::where('exam_id',$id)->where('user_id',$user->id)->first();
        if(!$new_one){
            $new_one = new ModelExamAttempt();
            $new_one->exam_id      = $id;
             
            $new_one->user_id       = $user->id;
            $new_one->full_name     = $user->name;
            $new_one->mobile_no     = $user->mobile;
            $new_one->ip_address    = $request->ip();
            $new_one->right_answer  = $request->correct_answer ?? 0;
            $new_one->wrong_answer  = $request->wrong_answer ?? 0;
            $new_one->total_mark    = $new_one->right_answer - ($new_one->wrong_answer / 3);
            $new_one->answer_uploaded = Carbon::now()->format('Y-m-d H:i:s');
            $new_one->save();
               return redirect()->back()->with(['success' => 'Mark uploaded successfully!', 'season_ok' => 'Mark uploaded successfully!']);
        }
        
      return redirect()->back()->with(['success' => 'Your Mark already uploaded!', 'season_ok' => 'Your Mark already uploaded!']);
         
    }
     
    public function model_exam_leaderboard($date,$id,Request $request){
             
        date_default_timezone_set('Asia/Kolkata');
        $examlist = DailyExam::where('exam_date',$date)
                                ->where ('id',$id)
                                ->where(fn ($w) => $w->where('ended_at', '<', Carbon::now()->format('Y-m-d H:i:s'))->orWhere('leaderboard_mode', 'always'))   // "always show" opens it before the exam ends
                                ->first() ?? abort(404);
         
        $list_attempt = ModelExamAttempt::where('exam_id',$examlist->id)
                        ->leftJoin('kpsc_daily_exams','kpsc_daily_exams.id','kpsc_model_exam_attempt.exam_id')
                        ->when($examlist->leaderboardWindowOnly(), fn ($q) => $q->where('kpsc_model_exam_attempt.answer_uploaded','<=',$examlist->ended_at))
                        ->select('kpsc_model_exam_attempt.*')
                        ->orderBy('kpsc_model_exam_attempt.total_mark','DESC')
                        ->orderBy('kpsc_model_exam_attempt.created_at','ASC')
                        ->limit(100)->get();
                        
          if (Auth::check() && (auth()->user()->id == 1)){
              
                   $list_attempt = ModelExamAttempt::where('exam_id',$examlist->id)
                        ->leftJoin('kpsc_daily_exams','kpsc_daily_exams.id','kpsc_model_exam_attempt.exam_id')
                        ->where('kpsc_model_exam_attempt.answer_uploaded','<=',$examlist->ended_at)
                        ->select('kpsc_model_exam_attempt.*')
                        ->orderBy('kpsc_model_exam_attempt.total_mark','DESC')
                        ->orderBy('kpsc_model_exam_attempt.created_at','ASC')
                        ->get();         
               
          }
            
                return view('kpsc.model-exam-leaderboard',compact('list_attempt'));    
    }
    
    public function get_daily_exam_dates(){
         $date_list = DailyExam::leftJoin('kpsc_subjects','kpsc_subjects.id','kpsc_daily_exams.subject')
                                ->select('kpsc_daily_exams.*','kpsc_subjects.subject_title')
                                ->where('section','Daily Exam')
                                ->orderby('exam_date')->get();
         
         return view('kpsc.daily-exam',compact('date_list'));
    } 
    
           
    public function daily_exam_user_login(Request $request){
  
           $request->validate(['email'	=> 'bail|required|email', 'password' => 'bail|required']);
		
            $credentials = [
                'email' => $request['email'],
                'password' => $request['password'],
            ];
        
            $remember_me = $request->has('remember_me') ? true : false; 
 
        
            if (Auth::attempt($credentials,$remember_me)) {
                if ($request->session()->has('device_limit_ticket')) {
                    return redirect('devices/limit');   // over the device limit: choose a device to sign out
                }
              
            //   $val = redirect()->intended()->getTargetUrl();
            //   if($val == "https://www.pachavellam.com"){
                  return redirect()->intended(); 
            //   }
            //   else{
            //     return redirect()->intended();
            //   }
            }
            else{
                return redirect('sign-in')->with('message', 'Wrong password or this account not approved yet.');


            }
    }
    
    public function daily_exam_user_register(Request $request){


        $validator = Validator::make($request->all(), 
                        [   'name' => 'required|max:255',
                            'email' => 'required|email|max:255|unique:users', 
                            'password' => 'required|min:6',  
                            'mobile_no' => 'required|min:10',
                        ]);

        if ($validator->fails()) {  return redirect()->intended('/kpsc/daily-exam/login')->withErrors($validator); }
        
        if($request->has('image') && $request->image != ''){
            $image = file_get_contents($request->image);
            $name = Str::random(40).'.png';
            Storage::put("/public/users/".$name, $image);
        }
        else
        {
          $name = NULL;  
        }

        $newUser = new User;
        $newUser->email = $request->email;
        $newUser->name = $request->name;
        $newUser->mobile = $request->mobile_no;
        $newUser->type = "Student";
        $newUser->password = Hash::make($request->password);
        $newUser->image = $name;
        $newUser->save();

        Auth::login($newUser);
        
        return redirect()->back(); 
    }
    
    
    public function get_date_based_questions($date,$id){
           
        date_default_timezone_set('Asia/Kolkata');
        
        if (Auth::check()){
            
            $user_val =  User::where('id',auth()->user()->id)->where('mobile',NULL)->first();
            
            if($user_val){
                return redirect()->intended('/kpsc/daily-exam/register');
            }
            
        }
            
        $date_list = DailyExam::where('exam_date',$date)
                            ->where('id',$id);
        if (Auth::check()){
               if(auth()->user()->id == 1){
                    $date_list = $date_list->where ('started_at','<=',date('Y-m-d H:i:s'));   
               }
        }
        
        $date_list = $date_list->first() ?? abort(404);
        $date_based = DailyExamdetails::where('exam_id',$date_list->id)->get() ?? abort(404);
        
 
        
        // a finished attempt is kept; opening the exam again starts the next attempt (the leaderboard ranks attempt 1 only)
        $new_one = DailyExamattempt::where('user_id',auth()->user()->id)
                    ->where('exam_id',$date_list->id)
                    ->where('status','<>',2)
                    ->first();

        if(!$new_one){
            $new_one = new DailyExamattempt();
            $new_one->user_id = auth()->user()->id;
            $new_one->exam_id = $date_list->id;
            $new_one->attempt_no = DailyExamattempt::where('user_id',auth()->user()->id)->where('exam_id',$date_list->id)->count() + 1;
            $new_one->attend_started_at = date('Y-m-d H:i:s');
            $new_one->save();
        }
       
      
        
        $ab = array();
        $jo = 1;
        
        foreach($date_based as $list){
            $ab[] = ['id' => $jo,
                    'question' => $list->question,
                    'options' => array(array('a'=>$list->option_1,'b'=>$list->option_2,'c'=>$list->option_3,'d'=>$list->option_4)),
                    'answer' => $list->currect_ans,
                    'score' => 0,
                    'status' => ""];
            $jo = $jo +1;
        }
        
        $date_based = array('JS'=>$ab);
   
        $attempt_id = $new_one->id;
        $exam_date = $date_list->exam_date;
        $exam_id = $id;
        
        return view("kpsc.daily-exam-single",compact('date_based','exam_date','attempt_id','exam_id'));
        
    }
    
    public function store_exam_results($date,$id,Request $request){
            
            // 
        date_default_timezone_set('Asia/Kolkata');
        $update_one = DailyExamattempt::where('user_id',auth()->user()->id)
                                        ->where('exam_id',$id)
                                        ->where('status','<>',2)
                                        ->first();
                
        if($update_one){
            $update_one->right           = $request->right;
            $update_one->wrong           = $request->wrong;
            $update_one->skipped         = $request->skipped;
            $update_one->attend_ended_at = date('Y-m-d H:i:s');
            $update_one->attempt_time    =	strtotime($update_one->attend_ended_at)-strtotime($update_one->attend_started_at);
            $update_one->total_mark	     = ($request->right - ($request->wrong * 0.333));
            $update_one->summary         = $request->summary;
            $update_one->status          = "2";
            $update_one->save();
            
            return 1;
        }
        else{
             return 0;
        }
        
    }
    
    
    public function exam_discussion($date,$id,Request $request){
        $title = 'Exam Discussion :: '.$date;
        $redirection = url('kpsc/daily-exam');
        
        $date_list = DailyExam::where('exam_date',$date)
        ->where('id',$id)
        ->first() ?? abort(404);
        
        $list = ExamDiscussion::leftjoin('users as sender','sender.id','daily_exam_discussion.sender_id')
                                ->leftjoin('users as reply','reply.id','daily_exam_discussion.reply_id')
                                ->where('exam_id',$date_list->id)
                                ->orderBy('daily_exam_discussion.created_at','desc')
                                ->select('daily_exam_discussion.*','sender.image as sender_img','reply.image as reply_img','sender.name as sender_name','reply.name as reply_name')
                                ->get();
   
        
        return view('kpsc.daily-exam-discussion',compact('title','redirection','list'));
    }
    public function exam_discussion_store($date,$id,Request $request){
        
        $date_list = DailyExam::where('exam_date',$date)
        ->where ('id',$id)
        ->first() ?? abort(404);
        
        $add_one = new ExamDiscussion();
        $add_one->exam_id =   $date_list->id;
        $add_one->sender_id  = auth()->user()->id;
        $add_one->comment = $request->comment;
        $add_one->sender_ip = $request->ip();
        $add_one->save();
        return redirect()->back();
        
    }
    public function exam_leaderboard($date,$id,Request $request){
        
        $examlist = DailyExam::where('exam_date',$date)
                                ->where ('id',$id)
                                ->first() ?? abort(404);
        $list_attempt = DailyExamattempt::leftJoin('users','users.id','kpsc_daily_exams_attempt.user_id')
                        ->where('exam_id',$examlist->id)
                        ->when($examlist->leaderboardWindowOnly(), fn ($q) => $q->where('kpsc_daily_exams_attempt.attend_ended_at','<=',$examlist->ended_at))
                        ->where('kpsc_daily_exams_attempt.status','2')
                        ->where('kpsc_daily_exams_attempt.attempt_no',1)
                        ->select('kpsc_daily_exams_attempt.user_id','kpsc_daily_exams_attempt.exam_id','kpsc_daily_exams_attempt.attempt_time','kpsc_daily_exams_attempt.total_mark','kpsc_daily_exams_attempt.updated_at','users.name','users.image')
                        ->orderBy('kpsc_daily_exams_attempt.total_mark','DESC')
                        ->orderBy('kpsc_daily_exams_attempt.attempt_time','ASC')
                        ->orderBy('kpsc_daily_exams_attempt.updated_at','ASC')
                        ->limit(100)->get();
                        
          if (Auth::check() && (auth()->user()->id == 1)){
              
                    $list_attempt = DailyExamattempt::leftJoin('users','users.id','kpsc_daily_exams_attempt.user_id')
                                                    ->where('exam_id',$examlist->id)
                                                    ->where('kpsc_daily_exams_attempt.attempt_no',1)
                                                    ->select('kpsc_daily_exams_attempt.user_id','kpsc_daily_exams_attempt.exam_id','kpsc_daily_exams_attempt.attempt_time','kpsc_daily_exams_attempt.total_mark','kpsc_daily_exams_attempt.updated_at','users.name','users.image')
                                                    ->orderBy('kpsc_daily_exams_attempt.total_mark','DESC')
                                                    ->orderBy('kpsc_daily_exams_attempt.attempt_time','ASC')
                                                    ->orderBy('kpsc_daily_exams_attempt.updated_at','ASC')
                                                    ->get();                
               
          }
            
                return view('kpsc.daily-exam-leaderboard',compact('list_attempt'));              
 
    }

    public function daily_exam_forget_password(Request $request){
        
        $user_check = User::where('email',$request->email_id)->where('mobile',$request->mobile)->first();
        if($user_check){
           $user_check->password =  Hash::make($request->password);
           $user_check->save();
            return 1;
        }
        else{
            
            return 0;
        }
        
    }
    
    
    
    public function get_date_based_questions_new($date,$id){
        if ($to = $this->toSlugAddress($id)) {
            return $to;
        }

        date_default_timezone_set('Asia/Kolkata');
            
        // an exam that has not started is not hidden: hasStarted() below shows its instructions with a countdown
        $date_list = DailyExam::where('exam_date',$date)
                            ->where('id',$id)
                            ->first() ?? abort(404);
        $date_based = DailyExamdetails::where('exam_id',$date_list->id)->get() ?? abort(404);



        // the instructions come first (once per attempt: an unfinished attempt goes straight back into the exam)
        if (!$date_list->hasStarted()) {   // not open yet: the instructions and a countdown, no questions and no attempt row
            return view('kpsc.exam-instructions', [
                'exam' => $date_list, 'instruction' => \App\Models\ExamInstruction::forExam($date_list, 'mcq'),
                'meta' => array_filter(['Total questions' => $date_based->count(), 'Duration' => $date_list->duration_min ? $date_list->duration_min . ' min' : null]),
                'closeUrl' => url('kpsc/daily-exams'), 'startUrl' => null, 'startsAt' => $date_list->startIso(), 'lastResult' => null,
            ]);
        }
        if (!request()->boolean('start') && !DailyExamattempt::where('user_id',auth()->user()->id)->where('exam_id',$date_list->id)->where('status','<>',2)->exists()) {
            return view('kpsc.exam-instructions', [
                'exam' => $date_list, 'instruction' => \App\Models\ExamInstruction::forExam($date_list, 'mcq'),
                'meta' => array_filter(['Total questions' => $date_based->count(), 'Duration' => $date_list->duration_min ? $date_list->duration_min . ' min' : null, 'Marking' => '+1 correct, -1/3 wrong']),
                'lastResult' => DailyExamattempt::where('user_id',auth()->user()->id)->where('exam_id',$date_list->id)->where('status','2')->exists() ? url('kpsc/mcq/' . $date_list->id . '/result') : null,
                'summary' => app(\App\Services\McqExam::class)->summary($date_list, auth()->user()),   // my attempts, marks and the question summary
                'startUrl' => url()->current() . '?start=1', 'closeUrl' => url('kpsc/daily-exams'),
            ]);
        }

        // a finished attempt is kept; opening the exam again starts the next attempt (the leaderboard ranks attempt 1 only)
        $new_one = DailyExamattempt::where('user_id',auth()->user()->id)
                    ->where('exam_id',$date_list->id)
                    ->where('status','<>',2)
                    ->first();

        if(!$new_one){
            $new_one = new DailyExamattempt();
            $new_one->user_id = auth()->user()->id;
            $new_one->exam_id = $date_list->id;
            $new_one->attempt_no = DailyExamattempt::where('user_id',auth()->user()->id)->where('exam_id',$date_list->id)->count() + 1;
            $new_one->attend_started_at = date('Y-m-d H:i:s');
            $new_one->save();
        }
       
      
        
      
        return view('kpsc.mcq.app', ['mode' => 'play', 'exam' => $date_list, 'total' => $date_based->count(), 'attempt' => $new_one,
            'back' => url('kpsc/daily-exams'), 'urls' => ['questions' => url('kpsc/mcq/' . $date_list->id . '/questions'), 'progress' => url('kpsc/mcq/' . $date_list->id . '/progress'), 'submit' => url('kpsc/mcq/' . $date_list->id . '/submit')]]);
        
    }

    
    ////////////////////////////******************************************/////////////////////////////////
    public function subject_related_free_class($category_name){
            
        $title = "Kerala PSC ".$category_name ;
        $redirection = url('kpsc');
        $subject_dtls      = KpscSubject::where('slug_name',$category_name)->first();
        $free_classlist = ClassFree::where('category_id',$subject_dtls->id)->orderby('position')->get();
        return view('kpsc.class-list',compact('title','redirection','free_classlist')); 

    }

    public function sub_subject_related_free_class($category_name,$sub_category){

        $title = "Kerala PSC ".$sub_category ;
        $redirection = url('kpsc/subject/'.$category_name.'/'.$sub_category);
        
        $subject_dtls      = KpscSubject::where('slug_name',$category_name)->first();
        $sub_subject_dtls      = KpscSubject::where('slug_name',$sub_category)->where('parent_id',$subject_dtls->id)->first();
        
        
        $free_classlist = ClassFree::where('category_id',$sub_subject_dtls->id)->orderby('position')->get();


        return view('kpsc.class-list',compact('title','redirection','free_classlist')); 
    }
    
    public function subject_related_premium_class($category_name){
        $title          = "Kerala PSC ".$category_name ;
        $redirection    = url('kpsc');
        $subject_dtls   = KpscSubject::where('slug_name',$category_name)->first();
        $free_classlist = ClassPaid::where('category_id',$subject_dtls->id)->orderby('position')->get();
        return view('kpsc.class-list',compact('title','redirection','free_classlist')); 

    }
    public function sub_subject_related_premium_class($category_name,$sub_category){
        $title              = "Kerala PSC ".$sub_category ;
        $redirection        = url('kpsc/subject/'.$category_name.'/'.$sub_category);
        
        $subject_dtls       = KpscSubject::where('slug_name',$category_name)->first();
        $sub_subject_dtls   = KpscSubject::where('slug_name',$sub_category)->where('parent_id',$subject_dtls->id)->first();
        
        
        $free_classlist     = ClassPaid::where('category_id',$sub_subject_dtls->id)->orderby('position')->get();


        return view('kpsc.class-list',compact('title','redirection','free_classlist')); 
    }
    
    
    public function  subject_related_youtube_class($category_name){
         $title          = "Kerala PSC ".$category_name ;
        $redirection    = url('kpsc');
        $subject_dtls   = KpscSubject::where('slug_name',$category_name)->first();
       
        $spcl_video = \App\Models\ContentItem::homeVideos((int) $subject_dtls->id); 
        return view('kpsc.psc-special-video-list',compact('spcl_video','title','redirection'));
        
    }
    public function  sub_subject_related_youtube_class($category_name,$sub_category){
           $title          = "Kerala PSC ".$category_name ;
        $redirection    = url('kpsc');
        
        $subject_dtls       = KpscSubject::where('slug_name',$category_name)->first();
        $sub_subject_dtls   = KpscSubject::where('slug_name',$sub_category)->where('parent_id',$subject_dtls->id)->first();
        
        $spcl_video = \App\Models\ContentItem::homeVideos((int) $sub_subject_dtls->id); 
        return view('kpsc.psc-special-video-list',compact('spcl_video','title','redirection'));
    }
    public function  subject_related_study_notes($category_name){
        $title          = "Kerala PSC ".$category_name ;
        $redirection    = url('kpsc');
        $subject_dtls   = KpscSubject::where('slug_name',$category_name)->first();
       
        $material_list = Material::where('type',$subject_dtls->id)->get(); 
        return view('kpsc.psc-sub-material',compact('material_list','title','redirection'));
        
    }
    public function  sub_subject_related_study_notes($category_name,$sub_category){
        $title              = "Kerala PSC ".$sub_category ;
        $redirection        = url('kpsc/subject/'.$category_name.'/'.$sub_category);
        
        $subject_dtls       = KpscSubject::where('slug_name',$category_name)->first();
        $sub_subject_dtls   = KpscSubject::where('slug_name',$sub_category)->where('parent_id',$subject_dtls->id)->first();
        
        $material_list = Material::where('type',$sub_subject_dtls->id)->get(); 
        return view('kpsc.psc-sub-material',compact('material_list','title','redirection'));
    }
    public function  subject_related_mock_test($category_name){
         $title          = "Kerala PSC ".$category_name ;
        $redirection    = url('kpsc');
        $subject_dtls   = KpscSubject::where('slug_name',$category_name)->first();
       
        $date_list = DailyExam::leftJoin('kpsc_subjects','kpsc_subjects.id','kpsc_daily_exams.subject')
                                ->select('kpsc_daily_exams.*','kpsc_subjects.subject_title')
                                ->where('section','Daily Exam')
                                ->where('subject',$subject_dtls->id)
                                ->orderby('exam_date')->get();
         
         return view('kpsc.daily-exam',compact('date_list'));
    }
    public function  sub_subject_related_mock_test($category_name,$sub_category){
        $title              = "Kerala PSC ".$sub_category ;
        $redirection        = url('kpsc/subject/'.$category_name.'/'.$sub_category);
        
        $subject_dtls       = KpscSubject::where('slug_name',$category_name)->first();
        $sub_subject_dtls   = KpscSubject::where('slug_name',$sub_category)->where('parent_id',$subject_dtls->id)->first();
        
        $date_list = DailyExam::leftJoin('kpsc_subjects','kpsc_subjects.id','kpsc_daily_exams.subject')
                                ->select('kpsc_daily_exams.*','kpsc_subjects.subject_title')
                                 ->where('subject',$sub_subject_dtls->id)
                                 ->where('section','Daily Exam')
                                ->orderby('exam_date')->get();
         
         return view('kpsc.daily-exam',compact('date_list'));
    }
    public function  subject_related_text_books($category_name){
        
    }
    public function  sub_subject_related_text_books($category_name,$sub_category){
        
    }
    
    
    
}
