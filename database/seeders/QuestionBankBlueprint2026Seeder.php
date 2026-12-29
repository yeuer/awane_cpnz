<?php
namespace Database\Seeders;

use App\Http\Requests\QuestionRequest;
use App\Models\{AppSetting,Category,Question,Topic};
use App\Services\QuestionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB,Validator};
use RuntimeException;

/** Revision to the active bank per KepmenPANRB 674/2026, Appendix I F. */
class QuestionBankBlueprint2026Seeder extends Seeder
{
    public const MARKER='seed_bank_blueprint_2026_v4';

    public static function obsoleteBankRow(array $row): bool
    {
        return $row['category']==='TIU' && self::obsoleteTopic($row['subtopic'] ?? $row['topic'],isset($row['subtopic']) && $row['subtopic']!=='' ? $row['topic'] : null);
    }
    public static function obsoleteSample(array $row): bool
    {
        return $row[0]==='TIU' && in_array($row[2],[
            'ARSIP : DOKUMEN = PERPUSTAKAAN : ...',
            'Lawan makna kata “implisit” adalah ...',
        ],true);
    }
    private static function obsoleteTopic(string $name,?string $parent): bool
    {
        $name=mb_strtolower(trim($name)); $parent=mb_strtolower(trim($parent??''));
        if(in_array($name,['analogi kata','analogi verbal','hubungan kata','sinonim','antonim','lawan kata','padanan kata','kosakata','ketidaksamaan gambar','gambar berbeda','ketidaksamaan figural'],true))return true;
        return (in_array($parent,['verbal','kemampuan verbal'],true) && $name==='analogi')
            || (in_array($parent,['figural','kemampuan figural'],true) && $name==='ketidaksamaan');
    }

    private function topic(Category $category,string $name,?string $subtopic=null): Topic
    {
        $root=Topic::firstOrCreate(['category_id'=>$category->id,'parent_id'=>null,'name'=>$name],['active'=>true]);
        return $subtopic ? Topic::firstOrCreate(['category_id'=>$category->id,'parent_id'=>$root->id,'name'=>$subtopic],['active'=>true]) : $root;
    }

    public function run(): void
    {
        DB::transaction(function(){
            if(AppSetting::where('key',self::MARKER)->exists())return;
            $cats=Category::whereIn('code',['TWK','TIU','TKP'])->get()->keyBy('code');
            $tiu=$cats->get('TIU')??throw new RuntimeException('Kategori TIU tidak tersedia.');
            $samples=require __DIR__.'/sample_questions.php';
            $obsolete=[];
            foreach(['bank_quality','bank_2026'] as $dir){
                $rows=json_decode(file_get_contents(__DIR__.'/'.$dir.'/questions.json'),true,512,JSON_THROW_ON_ERROR);
                foreach($rows as $row)if(self::obsoleteBankRow($row))$obsolete[]=$row['body'];
            }
            foreach($samples as $row)if(self::obsoleteSample($row))$obsolete[]=$row[2];
            // Preserve records and snapshots; do not make them selectable in a new exam.
            $disabled=Question::where('category_id',$tiu->id)->where('active',true)->whereIn('body',array_unique($obsolete))->update(['active'=>false]);
            $topics=Topic::with('parent')->where('category_id',$tiu->id)->get();
            $badIds=$topics->filter(fn($t)=>self::obsoleteTopic($t->name,$t->parent?->name))->pluck('id')->all();
            do{
                $children=$topics->filter(fn($t)=>in_array($t->parent_id,$badIds,true) && !in_array($t->id,$badIds,true))->pluck('id')->all();
                $badIds=array_merge($badIds,$children);
            }while($children);
            if($badIds){
                $disabled+=Question::where('category_id',$tiu->id)->where('active',true)->whereIn('topic_id',$badIds)->update(['active'=>false]);
                Topic::whereIn('id',$badIds)->where('active',true)->update(['active'=>false]);
            }

            // Align the small original sample bank to the official topic names.
            $numeric=[10=>['Numerik','Soal cerita'],11=>['Numerik','Deret angka'],12=>['Numerik','Soal cerita'],13=>['Numerik','Berhitung'],15=>['Verbal','Silogisme'],16=>['Numerik','Berhitung'],17=>['Verbal','Analitis'],18=>['Numerik','Soal cerita']];
            $moved=0;
            foreach($samples as $i=>$row){
                if(self::obsoleteSample($row))continue;
                [$code,$oldTopic,$body]=$row;
                $target=$numeric[$i]??($code==='TWK' && in_array($oldTopic,['Pancasila','Konstitusi','Bhinneka Tunggal Ika'],true)?['Empat konsensus kebangsaan',null]:($code==='TKP' && $oldTopic==='Integritas'?['Profesionalisme',null]:null));
                if(!$target)continue;
                $cat=$cats->get($code)??throw new RuntimeException('Kategori dasar tidak tersedia.');
                $q=Question::with('topic')->where('category_id',$cat->id)->where('body',$body)->where('reference','Latihan orisinal Awane (bukan soal resmi BKN)')->where('blueprint','Contoh 2026')->first();
                if(!$q || $q->topic->name!==$oldTopic || $q->topic->parent_id!==null)continue;
                $next=$this->topic($cat,$target[0],$target[1]);
                $q->update(['topic_id'=>$next->id]);$moved++;
            }
            // Empty original legacy topics no longer clutter participant filters.
            // A topic with active custom questions (or active children with questions) is preserved.
            foreach(['TWK'=>['Pancasila','Konstitusi','Bhinneka Tunggal Ika'],'TIU'=>['Logika','Aritmetika'],'TKP'=>['Integritas']] as $code=>$names){
                $cat=$cats->get($code);
                foreach(Topic::where('category_id',$cat->id)->whereIn('name',$names)->get() as $t){
                    $ids=[$t->id,...$t->children()->pluck('id')->all()];
                    if(!Question::where('category_id',$cat->id)->whereIn('topic_id',$ids)->where('active',true)->exists())Topic::whereIn('id',$ids)->update(['active'=>false]);
                }
            }

            $rows=json_decode(file_get_contents(__DIR__.'/bank_blueprint_2026/replacements.json'),true,512,JSON_THROW_ON_ERROR);
            if(count($rows)!==14 || count(array_unique(array_column($rows,'body')))!==14)throw new RuntimeException('Manifest pengganti TIU tidak sesuai.');
            $root=$this->topic($tiu,'Verbal');
            $topic=$this->topic($tiu,'Verbal','Penalaran induktif');
            $added=0;
            foreach($rows as $i=>$row){
                if($row['category']!=='TIU' || $row['topic']!=='Verbal' || $row['subtopic']!=='Penalaran induktif')throw new RuntimeException('Topik pengganti salah.');
                if(Question::withTrashed()->where('body',$row['body'])->exists())continue;
                $d=['category_id'=>$tiu->id,'topic_id'=>$topic->id,'body'=>$row['body'],'options'=>array_combine(str_split('ABCDE'),$row['options']),'correct'=>$row['key'],'explanation'=>$row['explanation'],'difficulty'=>$row['difficulty'],'reference'=>QuestionBankQualitySeeder::REFERENCE,'blueprint'=>QuestionBankQualitySeeder::BLUEPRINT,'active'=>$tiu->active && $root->active && $topic->active];
                $v=Validator::make($d,QuestionRequest::constraints());
                $v->after(fn($v)=>QuestionRequest::extra($v,$d));
                if($v->fails())throw new RuntimeException('Pengganti TIU baris '.($i+1).': '.implode(' ',$v->errors()->all()));
                app(QuestionService::class)->save($d);$added++;
            }
            AppSetting::where('key','blueprint_note')->where('value','Paket mini memakai aturan contoh. Paket SKD 110 soal memakai format kebutuhan umum KepmenPANRB 674/2026. Bank soal adalah latihan orisinal Awane, bukan soal resmi BKN; aturan dapat disesuaikan admin.')->update(['value'=>'Paket mini memakai aturan contoh. Paket SKD 110 soal mengacu KepmenPANRB 674/2026, termasuk silogisme, penalaran induktif/analitis dan figural serial, analogi gambar, matriks. Latihan orisinal Awane, bukan soal resmi BKN; aturan dapat disesuaikan admin.']);
            AppSetting::create(['key'=>self::MARKER,'value'=>'1']);
            $this->command?->info("Kisi-kisi SKD 2026: $disabled soal usang dinonaktifkan; $added pengganti ditambahkan; $moved soal dasar diklasifikasikan ulang. Riwayat dan snapshot tidak dihapus.");
        },3);
    }
}
