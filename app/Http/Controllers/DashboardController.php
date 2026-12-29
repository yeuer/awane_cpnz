<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\{ExamAttempt,LearningProgress,Question,Category,Topic,User,ActivityLog,AppSetting};
use Illuminate\Support\Facades\DB;
class DashboardController {
    public function index(Request $r){
        if($r->user()->role==='admin')return redirect()->route('admin.dashboard');
        $base=$r->user()->attempts()->where('status','finished');$practice=(clone $base)->where('kind','practice')->count();$catBase=(clone $base)->where('kind','cat');
        $cats=(clone $catBase)->latest('finished_at')->limit(12)->get()->reverse()->values();
        $catCount=(clone $catBase)->count();$high=(clone $catBase)->max('score_total');$avg=(clone $catBase)->avg('score_total');
        $progress=LearningProgress::where('user_id',$r->user()->id)->join('questions','questions.id','=','learning_progress.question_id')->join('categories','categories.id','=','questions.category_id')->join('topics','topics.id','=','questions.topic_id');
        $analysis=(clone $progress)->select('categories.code',DB::raw('SUM(learning_progress.answered) as answered'),DB::raw('SUM(learning_progress.correct) as correct'))->groupBy('categories.code')->get()->keyBy('code');
        $weak=(clone $progress)->select('topics.id','topics.name','categories.code',DB::raw('SUM(learning_progress.wrong) as wrong'),DB::raw('SUM(learning_progress.answered) as answered'))->groupBy('topics.id','topics.name','categories.code')->havingRaw('SUM(learning_progress.wrong)>0')->orderByDesc('wrong')->limit(5)->get();
        $running=$r->user()->attempts()->where('status','running')->latest()->get();
        return view('dashboard',compact('practice','cats','catCount','high','avg','analysis','weak','running'));
    }
}
