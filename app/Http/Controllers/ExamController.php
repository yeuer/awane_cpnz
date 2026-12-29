<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Gate,Storage};
use App\Models\{Category,Topic,ExamConfig,ExamAttempt,ExamQuestion,QuestionFavorite,Question};
use App\Services\ExamService;
class ExamController {
    public function __construct(private ExamService $service){}
    public function practice(Request $r){return view('exam.practice',['categories'=>Category::where('active',true)->get(),'topics'=>Topic::where('active',true)->with('category','parent')->get(),'running'=>$r->user()->attempts()->where('kind','practice')->where('status','running')->first(),'source'=>in_array($r->query('source'),['favorites','wrong'])?$r->query('source'):'all']);}
    public function cat(Request $r){$running=$r->user()->attempts()->where('kind','cat')->where('status','running')->first();if($running)$running=$this->service->sync($running);return view('exam.cat',['configs'=>ExamConfig::where('active',true)->get(),'running'=>$running?->status==='running'?$running:null]);}
    public function startCat(Request $r,ExamConfig $config){abort_unless($config->active,404);$a=$this->service->startCat($r->user(),$config);return redirect()->route('exam.show',$a);}
    public function startPractice(Request $r){
        $d=$r->validate(['category_id'=>'nullable|exists:categories,id','topic_id'=>'nullable|exists:topics,id','difficulty'=>'nullable|in:mudah,sedang,sulit','count'=>'required|integer|min:1|max:100','mode'=>'required|in:learn,exam','source'=>'required|in:all,favorites,wrong']);
        return redirect()->route('exam.show',$this->service->startPractice($r->user(),$d));
    }
    public function show(ExamAttempt $attempt){
        Gate::authorize('view',$attempt);$attempt=$this->service->sync($attempt);
        if($attempt->status==='finished')return redirect()->route('exam.result',$attempt);
        $questions=$attempt->questions()->with('answer')->get()->map(function($q)use($attempt){
            $s=$q->snapshot;$selected=$q->answer?->selected;
            // Strict allowlist: no correct, weight, explanation, or rules during CAT or practice exam.
            return ['id'=>$q->id,'position'=>$q->position,'category'=>$s['category'],'body'=>$s['body'],'image'=>$s['image_path']?route('exam.image',[$attempt,$q],false):null,'options'=>array_map(fn($o)=>['label'=>$o['label'],'body'=>$o['body']],$s['options']),'selected'=>$selected,'doubtful'=>$q->answer?->doubtful??false,'feedback'=>$attempt->mode==='learn'&&$selected?$this->service->feedback($q,$selected,$attempt->rules):null];
        });
        return response()->view('exam.show',compact('attempt','questions'))->header('Cache-Control','no-store');
    }
    private function batchInput(Request $r,bool $compare): array {
        $rules=['answers'=>'present|array|max:600','answers.*.question_id'=>'required|integer|min:1|distinct',
            'answers.*.selected'=>'present|nullable|in:A,B,C,D,E','answers.*.doubtful'=>'required|boolean'];
        if($compare){
            $rules['answers.*.expected_selected']='present|nullable|in:A,B,C,D,E';
            $rules['answers.*.expected_doubtful']='required|boolean';
        }
        return $r->validate($rules)['answers'];
    }
    public function answer(Request $r,ExamAttempt $attempt){
        Gate::authorize('update',$attempt);
        if($r->has('answers'))return response()->json($this->service->answerBatch($attempt,$this->batchInput($r,true)))->header('Cache-Control','no-store');
        // Retain the existing single-answer API for older cached clients.
        $d=$r->validate(['question_id'=>'required|integer','selected'=>'nullable|in:A,B,C,D,E','doubtful'=>'required|boolean']);
        return response()->json($this->service->answer($attempt,$d['question_id'],$d['selected']??null,(bool)$d['doubtful']));
    }
    public function status(ExamAttempt $attempt){Gate::authorize('view',$attempt);$a=$this->service->sync($attempt);return response()->json($this->service->statusPayload($a))->header('Cache-Control','no-store');}
    public function finish(Request $r,ExamAttempt $attempt){
        Gate::authorize('update',$attempt);
        $a=$this->service->finish($attempt,$r->has('answers')?$this->batchInput($r,false):[]);
        return $r->expectsJson()?response()->json($this->service->statusPayload($a))->header('Cache-Control','no-store'):redirect()->route('exam.result',$attempt);
    }
    public function result(ExamAttempt $attempt){Gate::authorize('view',$attempt);return $this->renderResult($attempt);}
    public function audit(ExamAttempt $attempt){Gate::authorize('audit',$attempt);return $this->renderResult($attempt,true);}
    private function renderResult(ExamAttempt $attempt,bool $audit=false){
        $attempt=$this->service->sync($attempt);if($attempt->status!=='finished')return redirect()->route('exam.show',$attempt);
        $questions=$attempt->questions()->with('answer')->get();$feedback=$questions->mapWithKeys(fn($q)=>[$q->id=>$this->service->feedback($q,$q->answer?->selected,$attempt->rules)]);
        $favorites=QuestionFavorite::where('user_id',auth()->id())->whereIn('question_id',$questions->pluck('question_id'))->pluck('question_id')->all();
        return response()->view('exam.result',compact('attempt','questions','feedback','favorites','audit'))->header('Cache-Control','no-store');
    }
    public function favorite(Request $r,ExamAttempt $attempt,ExamQuestion $question){Gate::authorize('view',$attempt);abort_unless($question->exam_attempt_id===$attempt->id,404);abort_unless($attempt->status==='finished'||$attempt->mode==='learn',403);
        if($r->boolean('remove'))QuestionFavorite::where('user_id',$r->user()->id)->where('question_id',$question->question_id)->delete();
        else QuestionFavorite::firstOrCreate(['user_id'=>$r->user()->id,'question_id'=>$question->question_id]);
        if($r->expectsJson())return response()->json(['ok'=>true]);return back()->with('status','Favorit diperbarui.');
    }
    public function image(ExamAttempt $attempt,ExamQuestion $question){abort_unless(Gate::allows('view',$attempt)||Gate::allows('audit',$attempt),403);abort_unless($question->exam_attempt_id===$attempt->id,404);$path=$question->snapshot['image_path'];abort_unless($path&&Storage::disk('local')->exists($path),404);return Storage::disk('local')->response($path);}
    public function history(Request $r){return view('exam.history',['attempts'=>$r->user()->attempts()->latest()->paginate(20)]);}
    public function collection(Request $r,string $source){abort_unless(in_array($source,['favorites','wrong']),404);
        $q=Question::with('category','topic')->whereIn('id',$source==='favorites'?QuestionFavorite::where('user_id',$r->user()->id)->select('question_id'):\App\Models\LearningProgress::where('user_id',$r->user()->id)->where('wrong','>',0)->select('question_id'));
        return view('exam.collection',['source'=>$source,'questions'=>$q->paginate(20)]);
    }
}
