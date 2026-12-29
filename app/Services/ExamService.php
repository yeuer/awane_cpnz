<?php
namespace App\Services;
use App\Models\{User,Question,ExamConfig,ExamAttempt,ExamQuestion,QuestionFavorite,LearningProgress};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class ExamService {
    public const CODES=['TWK','TIU','TKP'];
    public static function exampleRules(int $count=5): array {
        return ['TWK'=>['count'=>$count,'correct'=>5,'wrong'=>0,'passing'=>$count*3],
                'TIU'=>['count'=>$count,'correct'=>5,'wrong'=>0,'passing'=>$count*3],
                'TKP'=>['count'=>$count,'max'=>5,'passing'=>$count*3]];
    }
    private function available() {
        return Question::query()->where('active',true)->whereHas('category',fn($q)=>$q->where('active',true))
            ->whereHas('topic',fn($q)=>$q->where('active',true)->where(fn($p)=>$p->whereNull('parent_id')->orWhereHas('parent',fn($r)=>$r->where('active',true))))->with(['category','topic','options']);
    }
    private function validQuestion(Question $q): bool {
        return $q->options->count()===5 && $q->options->pluck('label')->all()===['A','B','C','D','E'] && $q->options->where('is_correct',true)->count()===1
            && ($q->category->code!=='TKP'||($q->options->max('weight')>0 && $q->options->where('weight',$q->options->max('weight'))->count()===1 && $q->options->firstWhere('is_correct',true)->weight===$q->options->max('weight')));
    }
    public function startCat(User $user,ExamConfig $config): ExamAttempt {
        return DB::transaction(function()use($user,$config){
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $config=ExamConfig::whereKey($config->id)->where('active',true)->firstOrFail();
            if($existing=$this->running($user,'cat'))return $existing;
            if($this->running($user,'practice'))throw ValidationException::withMessages(['paket'=>'Selesaikan latihan yang berlangsung sebelum memulai CAT.']);
            $questions=collect();
            foreach(self::CODES as $code){
                $need=(int)$config->rules[$code]['count'];
                $items=$this->available()->whereHas('category',fn($q)=>$q->where('code',$code))->inRandomOrder()->limit($need)->get()->filter(fn($q)=>$this->validQuestion($q));
                if($items->count()!==$need)throw ValidationException::withMessages(['paket'=>"Soal aktif $code tidak mencukupi untuk paket ini (perlu $need)."]);
                $questions=$questions->concat($items);
            }
            return $this->create($user,'cat','exam',$config->name,$config->rules,$questions,$config->duration_minutes,$config);
        },3);
    }
    public function startPractice(User $user,array $filters): ExamAttempt {
        return DB::transaction(function()use($user,$filters){
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if($this->running($user,'cat'))throw ValidationException::withMessages(['count'=>'Selesaikan CAT yang berlangsung sebelum memulai latihan.']);
            if($existing=$this->running($user,'practice'))return $existing;
            $q=$this->available();
            if(!empty($filters['category_id']))$q->where('category_id',$filters['category_id']);
            if(!empty($filters['topic_id']))$q->where(fn($x)=>$x->where('topic_id',$filters['topic_id'])->orWhereHas('topic',fn($p)=>$p->where('parent_id',$filters['topic_id'])));
            if(!empty($filters['difficulty']))$q->where('difficulty',$filters['difficulty']);
            if(($filters['source']??'all')==='favorites')$q->whereIn('id',QuestionFavorite::where('user_id',$user->id)->select('question_id'));
            if(($filters['source']??'all')==='wrong')$q->whereIn('id',LearningProgress::where('user_id',$user->id)->where('wrong','>',0)->select('question_id'));
            $items=$q->inRandomOrder()->limit($filters['count'])->get()->filter(fn($q)=>$this->validQuestion($q));
            if($items->count()!== (int)$filters['count'])throw ValidationException::withMessages(['count'=>'Soal sesuai filter tidak mencukupi. Kurangi jumlah atau ubah filter.']);
            $attempt=$this->create($user,'practice',$filters['mode'],'Latihan soal',self::exampleRules(),$items,null,null);
            $attempt->practice()->create(['filters'=>$filters]);
            return $attempt;
        },3);
    }
    private function running(User $user,string $kind): ?ExamAttempt {
        $a=ExamAttempt::where('user_id',$user->id)->where('kind',$kind)->where('status','running')->lockForUpdate()->first();
        if($a && $this->expired($a)){$this->finalize($a);return null;}
        return $a;
    }
    private function create(User $user,string $kind,string $mode,string $title,array $rules,$questions,?int $minutes,?ExamConfig $config): ExamAttempt {
        $now=now();
        $a=ExamAttempt::create(['user_id'=>$user->id,'exam_config_id'=>$config?->id,'kind'=>$kind,'mode'=>$mode,'title'=>$title,'rules'=>$rules,'started_at'=>$now,'expires_at'=>$minutes?$now->copy()->addMinutes($minutes):null,'status'=>'running']);
        // Snapshot once, insert in small batches instead of one query per question.
        $rows=[];
        foreach($questions->values() as $i=>$q){
            [$options,$explanation]=$this->snapshotOptions($q);
            $rows[]=['exam_attempt_id'=>$a->id,'question_id'=>$q->id,'position'=>$i+1,'snapshot'=>json_encode([
                'body'=>$q->body,'image_path'=>$q->image_path,'category'=>$q->category->code,'topic'=>$q->topic->name,'topic_id'=>$q->topic_id,'explanation'=>$explanation,'reference'=>$q->reference,
                'options'=>$options
            ],JSON_THROW_ON_ERROR),'created_at'=>$now,'updated_at'=>$now];
        }
        foreach(array_chunk($rows,50) as $chunk)DB::table('exam_questions')->insert($chunk);
        Activity::log('Ujian dimulai',['attempt_id'=>$a->id],$user->id);
        return $a;
    }
    /** Randomize whole option records, not just their display labels. Store once in snapshot. */
    public function snapshotOptions(Question $q): array {
        $options=$q->options->map(fn($o)=>['label'=>$o->label,'body'=>$o->body,'correct'=>$o->is_correct,'weight'=>$o->weight])->all();
        // Imported/custom options may explicitly refer to their original letter positions.
        // Retain order for those exceptional questions so that their meaning stays intact.
        $orderDependent='/\b(?:opsi|pilihan|jawaban)\s+[A-E]\b|\b(?:[A-E]\s+(?:dan|atau)\s+[A-E])\s+(?:benar|salah)\b|\b(?:semua jawaban|semua pilihan|jawaban di atas)\b/iu';
        if(preg_match($orderDependent,$q->body)||collect($options)->contains(fn($o)=>preg_match($orderDependent,$o['body'])))return [$options,$q->explanation];
        shuffle($options);
        $map=[];
        foreach($options as $i=>&$option){
            $old=$option['label'];$option['label']='ABCDE'[$i];$map[$old]=$option['label'];
        }
        unset($option);
        // Legacy/custom explanation can name the correct original letter.
        // Replace explicit option references in a single pass (no cascading replacements).
        $explanation=preg_replace_callback('/(\b(?:opsi|pilihan|jawaban)(?:\s+yang\s+benar)?\s*[:=]?\s+)([A-E])\b/iu',
            fn($m)=>$m[1].($map[strtoupper($m[2])]??$m[2]),$q->explanation);
        return [$options,$explanation??$q->explanation];
    }
    public function expired(ExamAttempt $a): bool {return $a->expires_at!==null && now()->greaterThanOrEqualTo($a->expires_at);}
    public function sync(ExamAttempt $a): ExamAttempt {
        if($a->status!=='running'||!$this->expired($a))return $a;
        return DB::transaction(function()use($a){$a=ExamAttempt::whereKey($a->id)->lockForUpdate()->firstOrFail();if($a->status==='running'&&$this->expired($a))$this->finalize($a);return $a;},3);
    }
    public function answer(ExamAttempt $attempt,int $qid,?string $selected,bool $doubtful): array {
        return DB::transaction(function()use($attempt,$qid,$selected,$doubtful){
            $a=ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if($a->status==='running' && $this->expired($a))$this->finalize($a);
            if($a->status!=='running')return ['finished'=>true];
            $q=$a->questions()->whereKey($qid)->firstOrFail();
            $previous=$q->answer()->first();
            if($a->mode==='learn' && $previous?->selected && $selected!==$previous->selected)throw ValidationException::withMessages(['selected'=>'Jawaban mode belajar sudah dikunci.']);
            $q->answer()->updateOrCreate([],['selected'=>$selected,'doubtful'=>$doubtful,'answered_at'=>$selected?now():null]);
            $out=['finished'=>false,'selected'=>$selected,'doubtful'=>$doubtful];
            if($a->mode==='learn'&&$selected)$out['feedback']=$this->feedback($q,$selected,$a->rules);
            return $out;
        },3);
    }
    /** Batch autosave; the attempt lock serializes writes and server-side expiry/finalization. */
    public function answerBatch(ExamAttempt $attempt,array $answers): array {
        return DB::transaction(function()use($attempt,$answers){
            $a=ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if($a->status==='running' && $this->expired($a))$this->finalize($a);
            if($a->status!=='running')return $this->statusPayload($a);
            return ['finished'=>false,'remaining'=>$this->remaining($a),'answers'=>$this->applyAnswers($a,$answers,true)];
        },3);
    }
    private function remaining(ExamAttempt $a): ?int {
        return $a->expires_at?max(0,$a->expires_at->timestamp-now()->timestamp):null;
    }
    public function statusPayload(ExamAttempt $a): array {
        $out=['finished'=>$a->status==='finished','remaining'=>$this->remaining($a)];
        // A lost response may have committed. Return the final authoritative states
        // (not keys, explanations or scores) so the browser can reconcile its queue.
        if($out['finished']){
            $out['answers']=$a->questions()->select('id','exam_attempt_id')->with('answer')->get()
                ->map(fn($q)=>['question_id'=>$q->id,'selected'=>$q->answer?->selected,'doubtful'=>(bool)($q->answer?->doubtful??false)])->values()->all();
        }
        return $out;
    }
    private function applyAnswers(ExamAttempt $a,array $answers,bool $compare): array {
        if(!$answers)return [];
        $questions=$a->questions()->whereIn('id',array_column($answers,'question_id'))->with('answer')->get()->keyBy('id');
        abort_unless($questions->count()===count($answers),404);
        $rows=[];$results=[];$now=now();
        foreach($answers as $item){
            $q=$questions->get($item['question_id']);
            $old=$q->answer?->selected;
            $oldDoubt=(bool)($q->answer?->doubtful??false);
            $selected=$item['selected']??null;$doubtful=(bool)$item['doubtful'];
            // A delayed retry may arrive after a newer write. Compare its confirmed
            // base state; if stale, return the actual state for safe reconciliation.
            $conflict=$compare && ($old!==($item['expected_selected']??null)||$oldDoubt!==(bool)($item['expected_doubtful']??false));
            $locked=$a->mode==='learn' && $old!==null && $selected!==$old;
            if($locked || ($conflict && ($old!==$selected || $oldDoubt!==$doubtful))){
                $selected=$old;$doubtful=$oldDoubt;
            }elseif($old!==$selected || $oldDoubt!==$doubtful){
                $rows[]=['exam_question_id'=>$q->id,'selected'=>$selected,'doubtful'=>$doubtful,
                    'answered_at'=>$selected?($old===$selected?($q->answer?->answered_at??$now):$now):null,
                    'created_at'=>$now,'updated_at'=>$now];
            }
            $out=['question_id'=>$q->id,'selected'=>$selected,'doubtful'=>$doubtful,'locked'=>$locked];
            if($a->mode==='learn' && $selected)$out['feedback']=$this->feedback($q,$selected,$a->rules);
            $results[]=$out;
        }
        foreach(array_chunk($rows,100) as $chunk)DB::table('exam_answers')->upsert($chunk,['exam_question_id'],['selected','doubtful','answered_at','updated_at']);
        return $results;
    }
    public function finish(ExamAttempt $attempt,array $answers=[]): ExamAttempt {
        return DB::transaction(function()use($attempt,$answers){
            $a=ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if($a->status==='running'){
                // Finish explicitly confirms the displayed pending answers. Commit
                // them and calculate the result in one transaction, before expiry.
                if(!$this->expired($a))$this->applyAnswers($a,$answers,false);
                $this->finalize($a);
            }
            return $a;
        },3);
    }
    public function feedback(ExamQuestion $q,?string $selected,array $rules): array {
        $s=$q->snapshot;$code=$s['category'];$rule=$rules[$code];
        $best=collect($s['options'])->firstWhere('correct',true);
        $option=collect($s['options'])->firstWhere('label',$selected);
        $correct=$option!==null && $option['correct'];
        $max=$code==='TKP'?(int)$rule['max']:(int)$rule['correct'];
        $score=$option===null?0:($code==='TKP'?(int)round($option['weight']/max(1,collect($s['options'])->max('weight'))*$max):($correct?$max:(int)$rule['wrong']));
        return ['correct'=>$correct,'key'=>$best['label'],'explanation'=>$s['explanation'],'score'=>$score,'max'=>$max,'option_scores'=>collect($s['options'])->mapWithKeys(fn($o)=>[$o['label']=>$code==='TKP'?(int)round($o['weight']/max(1,collect($s['options'])->max('weight'))*$max):($o['correct']?$max:(int)$rule['wrong'])])->all()];
    }
    private function finalize(ExamAttempt $a): void {
        $scores=array_fill_keys(self::CODES,0);$maxes=$scores;$counts=$scores;$correct=0;$wrong=0;$blank=0;
        $progress=[];$correctIds=[];$wrongIds=[];$now=now();
        foreach($a->questions()->with('answer')->get() as $q){
            $selected=$q->answer?->selected;$f=$this->feedback($q,$selected,$a->rules);$code=$q->snapshot['category'];
            $scores[$code]+=$f['score'];$maxes[$code]+=$f['max'];$counts[$code]++;
            if(!$selected){$blank++;continue;}
            $f['correct']?$correct++:$wrong++;
            $progress[]=['user_id'=>$a->user_id,'question_id'=>$q->question_id,'answered'=>0,'correct'=>0,'wrong'=>0,'last_wrong'=>false,'created_at'=>$now,'updated_at'=>$now];
            if($f['correct'])$correctIds[]=$q->question_id;else $wrongIds[]=$q->question_id;
        }
        // Bulk initialize and atomically increment, preserving previous attempt history.
        usort($progress,fn($x,$y)=>$x['question_id']<=>$y['question_id']);
        foreach(array_chunk($progress,100) as $chunk)DB::table('learning_progress')->insertOrIgnore($chunk);
        foreach([[$correctIds,true],[$wrongIds,false]] as [$ids,$isCorrect]){
            sort($ids);
            foreach(array_chunk($ids,100) as $chunk)DB::table('learning_progress')->where('user_id',$a->user_id)->whereIn('question_id',$chunk)->update([
                'answered'=>DB::raw('answered+1'),'correct'=>DB::raw('correct+'.($isCorrect?1:0)),'wrong'=>DB::raw('wrong+'.($isCorrect?0:1)),'last_wrong'=>!$isCorrect,'updated_at'=>$now
            ]);
        }
        $end=$a->expires_at && now()->greaterThan($a->expires_at)?$a->expires_at:now();
        $passing=$a->kind==='cat';foreach(self::CODES as $code)if($scores[$code]<(int)$a->rules[$code]['passing'])$passing=false;
        $a->update(['status'=>'finished','finished_at'=>$end,'score_total'=>array_sum($scores),'score_percentage'=>round(100*array_sum($scores)/max(1,array_sum($maxes)),1),'passed'=>$a->kind==='cat'?$passing:null,'result'=>['scores'=>$scores,'maxes'=>$maxes,'counts'=>$counts,'total'=>array_sum($scores),'max'=>array_sum($maxes),'correct'=>$correct,'wrong'=>$wrong,'blank'=>$blank,'percentage'=>round(100*array_sum($scores)/max(1,array_sum($maxes)),1),'duration_seconds'=>max(0,(int)$a->started_at->diffInSeconds($end)),'passed'=>$a->kind==='cat'?$passing:null]]);
        Activity::log('Ujian selesai',['attempt_id'=>$a->id,'score'=>$a->result['total']],$a->user_id);
    }
}
