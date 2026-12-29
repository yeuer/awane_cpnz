<?php
namespace App\Http\Controllers;
use App\Models\{Category,Topic,Question,ExamConfig,ExamAttempt,User,ActivityLog,AppSetting};
use App\Http\Requests\QuestionRequest;
use App\Services\{QuestionService,ExcelImport,Activity,ExamService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\Rule;
class AdminController {
    public function dashboard(){
        $cat=Category::withCount(['questions'=>fn($q)=>$q->where('active',true)])->get();$participants=User::where('role','participant')->count();$active=User::where('role','participant')->where('active',true)->where('last_seen_at','>=',now()->subDays(30))->count();
        $a=ExamAttempt::where('kind','cat')->where('status','finished')->whereHas('user',fn($q)=>$q->where('role','participant'));$stats=['count'=>(clone $a)->count(),'avg'=>(clone $a)->avg('score_percentage'),'pass'=>(clone $a)->where('passed',true)->count(),'fail'=>(clone $a)->where('passed',false)->count()];$activities=ActivityLog::with('user')->latest()->limit(12)->get();
        return view('admin.dashboard',compact('cat','participants','active','stats','activities'));
    }
    public function questions(Request $r){
        $q=Question::with('category','topic')->latest();
        $status=$r->query('status','active');if($status==='active')$q->where('active',true);elseif($status==='inactive')$q->where('active',false);
        if($r->filled('q'))$q->where('body','like','%'.$r->string('q').'%');
        if($r->filled('category_id'))$q->where('category_id',$r->input('category_id'));
        if($r->filled('topic_id'))$q->where('topic_id',$r->input('topic_id'));
        return view('admin.questions',['questions'=>$q->paginate(20)->withQueryString(),'categories'=>Category::all(),'topics'=>Topic::with('category')->get()]);
    }
    public function questionForm(?Question $question=null){if($question)$question->load('options');return view('admin.question-form',['question'=>$question,'categories'=>Category::all(),'topics'=>Topic::with('category','parent')->get()]);}
    public function saveQuestion(QuestionRequest $r,QuestionService $s,?Question $question=null){$q=$s->save($r->validated(),$question);Activity::log('Bank soal disimpan',['question_id'=>$q->id]);return redirect()->route('admin.questions')->with('status','Soal disimpan.');}
    public function deleteQuestion(Question $question){$question->delete();Activity::log('Soal diarsipkan',['question_id'=>$question->id]);return back()->with('status','Soal diarsipkan tanpa menghapus riwayat.');}
    public function questionImage(Question $question){abort_unless($question->image_path&&Storage::disk('local')->exists($question->image_path),404);return Storage::disk('local')->response($question->image_path);}
    public function template(){return response()->download(resource_path('templates/template_import_soal.xlsx'));}
    public function importForm(){return view('admin.import');}
    public function import(Request $r,ExcelImport $import){
        $r->validate(['file'=>'required|file|max:5120|extensions:xlsx,csv']);$file=$r->file('file');
        try{$result=$import->import($file->getRealPath(),strtolower($file->getClientOriginalExtension()));}catch(\RuntimeException $e){return back()->withErrors(['file'=>$e->getMessage()]);}
        Activity::log('Impor soal',['created'=>$result['created'],'errors'=>count($result['errors'])]);return view('admin.import',['result'=>$result]);
    }
    public function taxonomy(){return view('admin.taxonomy',['categories'=>Category::all(),'topics'=>Topic::with('category','parent')->orderBy('category_id')->orderBy('parent_id')->get()]);}
    public function saveCategory(Request $r,?Category $category=null){
        $d=$r->validate(['code'=>'required|in:TWK,TIU,TKP','name'=>'required|string|max:255','active'=>'required|boolean']);
        if($category){abort_unless($category->code===$d['code'],422);$category->update($d);}else{Category::firstOrCreate(['code'=>$d['code']],$d);}
        return back()->with('status','Kategori disimpan.');
    }
    public function saveTopic(Request $r,?Topic $topic=null){
        $d=$r->validate(['name'=>'required|string|max:255','category_id'=>'required|exists:categories,id','parent_id'=>'nullable|exists:topics,id','active'=>'required|boolean']);
        if($topic&&$topic->category_id!=(int)$d['category_id'])return back()->withErrors(['category_id'=>'Kategori topik yang sudah ada tidak dapat dipindah.']);
        if(!empty($d['parent_id'])){
            $p=Topic::findOrFail($d['parent_id']);if($p->parent_id||$p->category_id!=(int)$d['category_id']||$p->id===$topic?->id||$topic?->children()->exists())return back()->withErrors(['parent_id'=>'Subtopik hanya boleh memiliki satu tingkat dan satu kategori.']);
        }
        if($topic)$topic->update($d);else Topic::create($d);return back()->with('status','Topik disimpan.');
    }
    public function configs(){return view('admin.configs',['configs'=>ExamConfig::latest()->get(),'defaults'=>ExamService::exampleRules()]);}
    public function saveConfig(Request $r,?ExamConfig $config=null){
        $rules=['name'=>'required|string|max:255','description'=>'nullable|string|max:2000','duration_minutes'=>'required|integer|min:1|max:360','active'=>'required|boolean'];
        foreach(ExamService::CODES as $code){
            $rules["rules.$code.count"]='required|integer|min:1|max:200';$rules["rules.$code.passing"]='required|integer|min:0|max:20000';
            if($code==='TKP')$rules["rules.$code.max"]='required|integer|min:1|max:100';else{$rules["rules.$code.correct"]='required|integer|min:1|max:100';$rules["rules.$code.wrong"]='required|integer|min:0|max:100';}
        }
        $d=$r->validate($rules);
        foreach(ExamService::CODES as $code){$x=$d['rules'][$code];$max=$x['max']??$x['correct'];if($x['passing']>$x['count']*$max||($code!=='TKP'&&$x['wrong']>=$max))return back()->withErrors(['rules'=>"Aturan nilai $code tidak valid."]); }
        if($config)$config->update($d);else ExamConfig::create($d);Activity::log('Paket ujian disimpan');return back()->with('status','Paket disimpan.');
    }
    public function users(Request $r){
        $q=User::query()->latest();if($r->filled('q'))$q->where(fn($x)=>$x->where('email','like','%'.$r->input('q').'%')->orWhere('name','like','%'.$r->input('q').'%'));
        return view('admin.users',['users'=>$q->paginate(25)->withQueryString()]);
    }
    public function saveUser(Request $r,User $user){
        $d=$r->validate(['name'=>'required|string|max:120','active'=>'required|boolean','role'=>'required|in:participant,admin']);
        if($user->id===$r->user()->id)return back()->withErrors(['user'=>'Anda tidak dapat mengubah role atau status akun sendiri.']);
        if($d['role']==='admin'&&!$user->password)return back()->withErrors(['user'=>'Akun Google tanpa password tidak dapat menjadi admin.']);
        $user->forceFill($d)->save();Activity::log('Pengguna diperbarui',['user_id'=>$user->id]);return back()->with('status','Pengguna diperbarui.');
    }
    public function attempts(Request $r){
        $q=ExamAttempt::with('user')->latest();if($r->filled('user'))$q->whereHas('user',fn($x)=>$x->where('email','like','%'.$r->input('user').'%')->orWhere('name','like','%'.$r->input('user').'%'));
        return view('admin.attempts',['attempts'=>$q->paginate(25)->withQueryString()]);
    }
    public function settings(){return view('admin.settings',['settings'=>AppSetting::pluck('value','key')]);}
    public function saveSettings(Request $r){$d=$r->validate(['announcement'=>'nullable|string|max:2000','blueprint_note'=>'required|string|max:500']);foreach($d as $key=>$value)AppSetting::updateOrCreate(['key'=>$key],['value'=>$value??'']);return back()->with('status','Pengaturan disimpan.');}
}
