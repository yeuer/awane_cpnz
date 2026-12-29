<?php
namespace Database\Seeders;

use App\Http\Requests\QuestionRequest;
use App\Models\{AppSetting,Category,ExamConfig,Question,Topic};
use App\Services\QuestionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB,Storage,Validator};
use RuntimeException;

/**
 * Editorial revision, not an extra bank added on top of the old one.
 * Only exact, active, untouched v1/v2 stock records may be modified or disabled.
 * No question row, answer, snapshot, favorite or user data is deleted.
 */
class QuestionBankQualitySeeder extends Seeder
{
    public const MARKER='seed_bank_quality_550_v3';
    public const REFERENCE='Latihan orisinal Awane; cakupan materi KepmenPANRB 674/2026 (bukan soal resmi BKN)';
    public const BLUEPRINT='SKD 2026 - Latihan Awane';

    private function imagePath(array $row,string $dir): ?string
    {
        if(empty($row['image'])) return null;
        if(!preg_match('~^figural/figural_\d{3}\.png$~D',$row['image'])) throw new RuntimeException('Nama aset figural tidak valid.');
        $bytes=file_get_contents(__DIR__.'/'.$dir.'/'.$row['image']);
        if($bytes===false || !str_starts_with($bytes,"\x89PNG\r\n\x1a\n"))throw new RuntimeException('Aset figural tidak valid.');
        $hash=hash('sha256',$bytes);
        return 'questions/'.($dir==='bank_2026'?'bank_2026':'bank_quality').'/'.$hash.'.png';
    }

    private function optionsMatch(Question $q,array $opts,string $key,?array $weights): bool
    {
        $actual=$q->options()->get();
        if($actual->count()!==5) return false;
        foreach($actual as $i=>$o){
            if($o->label!=='ABCDE'[$i] || $o->body!==$opts[$i] ||
                (bool)$o->is_correct!==($o->label===$key) || (int)$o->weight!==(int)($weights[$i]??0))return false;
        }
        return true;
    }

    private function exactLegacy(Question $q,array $row): bool
    {
        if(!$q->active || $q->trashed() || $q->reference!==self::REFERENCE || $q->blueprint!==self::BLUEPRINT
           || $q->body!==$row['body'] || $q->difficulty!==$row['difficulty'] || $q->explanation!==$row['explanation']
           || $q->image_path!==$this->imagePath($row,'bank_2026'))return false;
        $q->loadMissing('category','topic.parent');
        if($q->category->code!==$row['category'])return false;
        if(!empty($row['subtopic'])){
            if($q->topic->name!==$row['subtopic'] || $q->topic->parent?->name!==$row['topic'])return false;
        }elseif($q->topic->name!==$row['topic'] || $q->topic->parent_id!==null)return false;
        return $this->optionsMatch($q,$row['options'],$row['key'],$row['weights']??null);
    }

    private function refineSamples(): void
    {
        $samples=require __DIR__.'/sample_questions.php';
        $extras=file(__DIR__.'/bank_quality/sample_pendalaman.txt',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
        if(count($samples)!==30 || count($extras)!==30)throw new RuntimeException('Manifest pendalaman soal dasar tidak sesuai.');
        foreach($samples as $i=>$s){
            [$code,$topic,$body,$opts,$key,$exp,$difficulty]=$s;
            [$number,$detail]=explode('|',$extras[$i],2);
            if((int)$number!==$i+1)throw new RuntimeException('Urutan pendalaman soal dasar tidak sesuai.');
            $q=Question::with('category','topic')->where('body',$body)->where('reference','Latihan orisinal Awane (bukan soal resmi BKN)')->where('active',true)->first();
            if(!$q || $q->blueprint!=='Contoh 2026' || $q->explanation!==$exp || $q->difficulty!==$difficulty ||
               $q->image_path!==null || $q->category->code!==$code || $q->topic->name!==$topic ||
               !$this->optionsMatch($q,$opts,$key,$s[7]??null))continue;
            $q->update(['explanation'=>'Jawaban terbaik: '.$opts[strpos('ABCDE',$key)].".\n\n".$exp."\n\n".$detail]);
        }
    }

    public function run(): void
    {
        DB::transaction(function(){
            if(AppSetting::where('key',self::MARKER)->exists())return;
            $new=json_decode(file_get_contents(__DIR__.'/bank_quality/questions.json'),true,512,JSON_THROW_ON_ERROR);
            $legacy=json_decode(file_get_contents(__DIR__.'/bank_2026/questions.json'),true,512,JSON_THROW_ON_ERROR);
            if(count($new)!==520 || collect($new)->countBy('category')->sortKeys()->all()!==['TIU'=>165,'TKP'=>215,'TWK'=>140])throw new RuntimeException('Manifest bank kualitas tidak sesuai.');
            $old=collect($legacy)->keyBy('body');$desired=collect($new)->keyBy('body');
            if($desired->count()!==520)throw new RuntimeException('Bank kualitas berisi pertanyaan duplikat.');
            $categories=Category::whereIn('code',['TIU','TKP','TWK'])->get()->keyBy('code');
            $topics=[];$service=app(QuestionService::class);$inserted=0;$refined=0;$disabled=0;$preserved=0;
            $this->refineSamples();

            // Disable only old questions that have been superseded, after comparing the full original row.
            // An administrator's custom edits, prior archive/inactive status, and snapshots are left untouched.
            foreach($legacy as $row){
                if($desired->has($row['body']))continue;
                foreach(Question::where('body',$row['body'])->where('reference',self::REFERENCE)->where('active',true)->get() as $q){
                    if($this->exactLegacy($q,$row)){$q->update(['active'=>false]);$disabled++;}
                    else $preserved++;
                }
            }
            foreach($new as $i=>$row){
                if(QuestionBankBlueprint2026Seeder::obsoleteBankRow($row))continue;
                $q=Question::withTrashed()->where('body',$row['body'])->first();
                if($q && (!$old->has($row['body']) || !$this->exactLegacy($q,$old->get($row['body'])))){
                    // Respect any existing customized/imported/archived question with this stem.
                    $preserved++;continue;
                }
                $category=$categories->get($row['category'])??throw new RuntimeException('Kategori dasar belum tersedia.');
                $parentKey=$category->id.'|'.$row['topic'];
                $parent=$topics[$parentKey]??=Topic::firstOrCreate(['category_id'=>$category->id,'parent_id'=>null,'name'=>$row['topic']],['active'=>true]);
                $topic=$parent;
                if(!empty($row['subtopic'])){
                    $childKey=$parentKey.'|'.$row['subtopic'];
                    $topic=$topics[$childKey]??=Topic::firstOrCreate(['category_id'=>$category->id,'parent_id'=>$parent->id,'name'=>$row['subtopic']],['active'=>true]);
                }
                $d=['category_id'=>$category->id,'topic_id'=>$topic->id,'body'=>$row['body'],'options'=>array_combine(str_split('ABCDE'),$row['options']),
                    'correct'=>$row['key'],'explanation'=>$row['explanation'],'difficulty'=>$row['difficulty'],'reference'=>self::REFERENCE,'blueprint'=>self::BLUEPRINT,'active'=>true];
                if($row['category']==='TKP'){
                    $w=$row['weights'];$sorted=$w;sort($sorted);
                    if($sorted!==[1,2,3,4,5])throw new RuntimeException('Bobot TKP tidak valid pada baris '.($i+1));
                    $d['weights']=array_combine(str_split('ABCDE'),$w);
                }
                $validator=Validator::make($d,QuestionRequest::constraints());
                $validator->after(fn($v)=>QuestionRequest::extra($v,$d));
                if($validator->fails())throw new RuntimeException('Bank kualitas baris '.($i+1).': '.implode(' ',$validator->errors()->all()));
                $q? $refined++:$inserted++;
                $q=$service->save($d,$q);
                $path=$this->imagePath($row,'bank_quality');
                if($path){
                    $disk=Storage::disk('local');$bytes=file_get_contents(__DIR__.'/bank_quality/'.$row['image']);
                    if(!$disk->exists($path) && !$disk->put($path,$bytes))throw new RuntimeException('Tidak bisa menyimpan gambar soal.');
                }
                if($q->image_path!==$path)$q->forceFill(['image_path'=>$path])->save();
            }
            ExamConfig::firstOrCreate(['name'=>QuestionBank2026Seeder::FULL_PACKAGE],[
                'description'=>'Simulasi latihan orisinal — format 110 soal, 100 menit, ambang kebutuhan umum mengacu KepmenPANRB 674/2026. Bukan ujian resmi BKN; aturan dapat diubah admin.',
                'duration_minutes'=>100,'active'=>true,'rules'=>[
                    'TWK'=>['count'=>30,'correct'=>5,'wrong'=>0,'passing'=>65],
                    'TIU'=>['count'=>35,'correct'=>5,'wrong'=>0,'passing'=>80],
                    'TKP'=>['count'=>45,'max'=>5,'passing'=>166],
                ]
            ]);
            $oldNotes=['Paket dan passing grade awal adalah contoh latihan, bukan ketentuan resmi CPNS 2026.',
                'Paket mini memakai aturan contoh. Paket SKD 110 soal memakai format kebutuhan umum KepmenPANRB 674/2026. Bank soal adalah latihan orisinal Awane, bukan soal resmi BKN; aturan dapat disesuaikan admin.'];
            AppSetting::where('key','blueprint_note')->whereIn('value',$oldNotes)->update(['value'=>$oldNotes[1]]);
            AppSetting::create(['key'=>self::MARKER,'value'=>'1']);
            $this->command?->info("Bank kualitas: $inserted soal ditambahkan, $refined soal diperbarui, $disabled soal lama dinonaktifkan, $preserved soal kustom/status lama dipertahankan.");
        },3);
    }
}
