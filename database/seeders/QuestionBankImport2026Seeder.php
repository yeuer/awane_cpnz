<?php
namespace Database\Seeders;

use App\Http\Requests\QuestionRequest;
use App\Models\{AppSetting,Category,Topic,Question,ExamConfig};
use App\Services\{ExamService,QuestionService};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB,Storage,Validator};
use RuntimeException;

class QuestionBankImport2026Seeder extends Seeder
{
    public const MARKER='seed_bank_import_2026_v8';
    public const FULL_PACKAGE='Simulasi SKD 2026 — Kebutuhan Umum (110 Soal)';
    public const BLUEPRINT='SKD 2026 - Bank Kurasi Awane v8';
    public const COUNTS=['TIU'=>401,'TKP'=>742,'TWK'=>711];

    public function run(): void
    {
        DB::transaction(function(){
            if(AppSetting::where('key',self::MARKER)->exists())return;
            $path=__DIR__.'/bank_import_2026/';
            $rows=json_decode(file_get_contents($path.'questions.json'),true,512,JSON_THROW_ON_ERROR);
            if(collect($rows)->countBy('category')->sortKeys()->all()!==self::COUNTS
                ||count(array_unique(array_column($rows,'body')))!==count($rows)){
                throw new RuntimeException('Manifest bank soal baru tidak valid.');
            }
            $taxonomy=[
                'TWK'=>['Nasionalisme'=>[],'Integritas'=>[],'Bela negara'=>[],'Empat konsensus kebangsaan'=>[],'Bahasa Indonesia'=>[]],
                'TIU'=>['Verbal'=>['Silogisme','Penalaran induktif','Analitis'],'Numerik'=>['Berhitung','Deret angka','Perbandingan kuantitatif','Soal cerita'],'Figural'=>['Serial','Analogi','Penalaran matriks']],
                'TKP'=>['Pelayanan publik'=>[],'Jejaring kerja'=>[],'Sosial budaya'=>[],'Adaptasi teknologi informasi dan komunikasi'=>[],'Profesionalisme'=>[],'Anti radikalisme'=>[]],
            ];
            $categories=[];$topics=[];
            // Soft delete all existing exercises, including custom/imported exercises.
            // Preserve FK targets, old snapshots, image paths, accounts and results.
            $archived=Question::query()->update(['active'=>false,'deleted_at'=>now()]);
            Topic::query()->update(['active'=>false]);
            foreach(['TWK'=>'Tes Wawasan Kebangsaan','TIU'=>'Tes Intelegensia Umum','TKP'=>'Tes Karakteristik Pribadi'] as $code=>$name){
                $cat=$categories[$code]=Category::firstOrCreate(['code'=>$code],['name'=>$name,'active'=>true]);
                $cat->update(['active'=>true]);
                foreach($taxonomy[$code] as $name=>$children){
                    $parent=Topic::firstOrCreate(['category_id'=>$cat->id,'parent_id'=>null,'name'=>$name],['active'=>true]);
                    $parent->update(['active'=>true]);
                    $topics[$code][$name]['']=$parent;
                    foreach($children as $child){
                        $topic=Topic::firstOrCreate(['category_id'=>$cat->id,'parent_id'=>$parent->id,'name'=>$child],['active'=>true]);
                        $topic->update(['active'=>true]);$topics[$code][$name][$child]=$topic;
                    }
                }
            }
            $service=app(QuestionService::class);
            foreach($rows as $i=>$row){
                $c=$row['category'];$t=$row['topic'];$sub=$row['subtopic']??'';
                if(!isset($taxonomy[$c][$t])||($c==='TIU'&&!in_array($sub,$taxonomy[$c][$t],true))||($c!=='TIU'&&$sub!==''))throw new RuntimeException('Topik tidak resmi pada baris '.($i+1));
                $topic=$topics[$c][$t][$sub]??throw new RuntimeException('Topik tidak tersedia.');
                $d=['category_id'=>$categories[$c]->id,'topic_id'=>$topic->id,'body'=>$row['body'],'options'=>array_combine(str_split('ABCDE'),$row['options']),'correct'=>$row['key'],'explanation'=>$row['explanation'],'difficulty'=>$row['difficulty'],'reference'=>$row['reference'],'blueprint'=>self::BLUEPRINT,'active'=>true];
                if($c==='TKP'){
                    $w=$row['weights'];$check=$w;sort($check);
                    if($check!==[1,2,3,4,5])throw new RuntimeException('Bobot TKP tidak valid pada baris '.($i+1));
                    $d['weights']=array_combine(str_split('ABCDE'),$w);
                }
                $v=Validator::make($d,QuestionRequest::constraints());$v->after(fn($v)=>QuestionRequest::extra($v,$d));
                if($v->fails())throw new RuntimeException('Baris '.($i+1).': '.implode(' ',$v->errors()->all()));
                $q=$service->save($d);
                if(!empty($row['image'])){
                    if(!preg_match('~^figural/(penalaran_matriks|serial|analogi)_\d{2}\.png$~D',$row['image']))throw new RuntimeException('Nama aset figural tidak valid.');
                    $bytes=file_get_contents($path.$row['image']);
                    if($bytes===false||!str_starts_with($bytes,"\x89PNG\r\n\x1a\n"))throw new RuntimeException('Gambar figural tidak valid.');
                    $target='questions/bank_import_2026/'.hash('sha256',$bytes).'.png';
                    $disk=Storage::disk('local');
                    if(!$disk->exists($target)&&!$disk->put($target,$bytes))throw new RuntimeException('Gagal menyimpan gambar.');
                    $q->forceFill(['image_path'=>$target])->save();
                }
            }
            ExamConfig::firstOrCreate(['name'=>'Simulasi Mini — Contoh 2026'],['description'=>'Paket pengenalan 15 soal. Ambang batas hanya contoh latihan.','duration_minutes'=>20,'rules'=>ExamService::exampleRules(5),'active'=>true]);
            ExamConfig::firstOrCreate(['name'=>self::FULL_PACKAGE],[
                'description'=>'Simulasi latihan – 110 soal, 100 menit. Mengacu KepmenPANRB 674/2026, bukan soal resmi BKN.',
                'duration_minutes'=>100,'active'=>true,'rules'=>[
                    'TWK'=>['count'=>30,'correct'=>5,'wrong'=>0,'passing'=>65],
                    'TIU'=>['count'=>35,'correct'=>5,'wrong'=>0,'passing'=>80],
                    'TKP'=>['count'=>45,'max'=>5,'passing'=>166],
                ]
            ]);
            AppSetting::firstOrCreate(['key'=>'announcement'],['value'=>'']);
            AppSetting::updateOrCreate(['key'=>'blueprint_note'],['value'=>'Bank soal latihan kurasi lampiran dan tambahan Awane, mengacu KepmenPANRB 674/2026. Bukan soal resmi atau bocoran BKN. Bobot TKP mengikuti sumber latihan. Opsi diacak pada sesi baru; urutan sesi lama tetap.']);
            AppSetting::create(['key'=>self::MARKER,'value'=>'1']);
            $this->command?->info("Bank baru: ".count($rows)." soal; $archived soal lama diarsipkan dari bank aktif. Riwayat tidak dihapus.");
        },3);
    }
}
