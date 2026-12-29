<?php
namespace Database\Seeders;

use App\Http\Requests\QuestionRequest;
use App\Models\{AppSetting,Category,ExamConfig,Question,Topic};
use App\Services\QuestionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB,Storage,Validator};
use RuntimeException;

/**
 * Additive revision: 520 original practice questions. Never overwrite a question
 * that the administrator has edited, archived, or added.
 */
class QuestionBank2026Seeder extends Seeder
{
    public const MARKER='seed_bank_2026_550_v2';
    public const FULL_PACKAGE='Simulasi SKD 2026 — Kebutuhan Umum (110 Soal)';
    public const SOURCE='KepmenPANRB Nomor 674 Tahun 2026, Bagian F dan Lampiran II';

    public function run(): void
    {
        DB::transaction(function(){
            if(AppSetting::where('key',self::MARKER)->exists()) return;
            $file=__DIR__.'/bank_2026/questions.json';
            $rows=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
            if(count($rows)!==520 || collect($rows)->countBy('category')->sortKeys()->all()!==['TIU'=>165,'TKP'=>215,'TWK'=>140]){
                throw new RuntimeException('Jumlah bank soal tambahan tidak sesuai manifest.');
            }
            $categories=Category::whereIn('code',['TWK','TIU','TKP'])->get()->keyBy('code');
            $topics=[];$service=app(QuestionService::class);
            $reference='Latihan orisinal Awane; cakupan materi KepmenPANRB 674/2026 (bukan soal resmi BKN)';
            $questionBodies=[];
            foreach($rows as $i=>$s){
                $body=$s['body'];
                if(isset($questionBodies[$body])) throw new RuntimeException("Duplikat pertanyaan pada baris ".($i+1));
                $questionBodies[$body]=true;
                // withTrashed also protects questions that have already been archived.
                if(Question::withTrashed()->where('body',$body)->exists()) continue;
                $category=$categories->get($s['category'])??throw new RuntimeException('Kategori dasar belum tersedia.');
                $parentKey=$category->id.'|'.$s['topic'];
                $parent=$topics[$parentKey]??=Topic::firstOrCreate(['category_id'=>$category->id,'parent_id'=>null,'name'=>$s['topic']],['active'=>true]);
                $topic=$parent;
                if(!empty($s['subtopic'])){
                    $childKey=$parentKey.'|'.$s['subtopic'];
                    $topic=$topics[$childKey]??=Topic::firstOrCreate(['category_id'=>$category->id,'parent_id'=>$parent->id,'name'=>$s['subtopic']],['active'=>true]);
                }
                $d=['category_id'=>$category->id,'topic_id'=>$topic->id,'body'=>$body,
                    'options'=>array_combine(['A','B','C','D','E'],$s['options']),
                    'correct'=>$s['key'],'explanation'=>$s['explanation'],'difficulty'=>$s['difficulty'],
                    'reference'=>$reference,'blueprint'=>'SKD 2026 - Latihan Awane','active'=>true];
                if($s['category']==='TKP'){
                    $weights=$s['weights'];
                    $check=$weights;sort($check);
                    if($check!==[1,2,3,4,5])throw new RuntimeException("Bobot TKP tidak valid pada baris ".($i+1));
                    $d['weights']=array_combine(['A','B','C','D','E'],$weights);
                }
                // Content also passes the same server-side form validation as manually created questions.
                $validator=Validator::make($d,QuestionRequest::constraints());
                $validator->after(fn($v)=>QuestionRequest::extra($v,$d));
                if($validator->fails()) throw new RuntimeException("Bank soal baris ".($i+1).": ".implode(' ', $validator->errors()->all()));
                $q=$service->save($d);
                if(!empty($s['image'])){
                    if(!preg_match('~^figural/figural_\d{3}\.png$~D',$s['image'])) throw new RuntimeException('Nama aset figural tidak valid.');
                    $bytes=file_get_contents(__DIR__.'/bank_2026/'.$s['image']);
                    if($bytes===false || !str_starts_with($bytes,"\x89PNG\r\n\x1a\n")) throw new RuntimeException('Aset figural tidak valid.');
                    // Content-addressed path; existing images referenced by snapshots are never overwritten.
                    $path='questions/bank_2026/'.hash('sha256',$bytes).'.png';
                    $disk=Storage::disk('local');
                    if(!$disk->exists($path) && !$disk->put($path,$bytes))throw new RuntimeException('Tidak dapat menyalin aset figural ke penyimpanan privat.');
                    $q->forceFill(['image_path'=>$path])->save();
                }
            }
            ExamConfig::firstOrCreate(['name'=>self::FULL_PACKAGE],[
                'description'=>'Simulasi latihan orisinal — format 110 soal, 100 menit, ambang kebutuhan umum mengacu KepmenPANRB 674/2026. Bukan ujian resmi BKN; aturan dapat diubah admin.',
                'duration_minutes'=>100,'active'=>true,'rules'=>[
                    'TWK'=>['count'=>30,'correct'=>5,'wrong'=>0,'passing'=>65],
                    'TIU'=>['count'=>35,'correct'=>5,'wrong'=>0,'passing'=>80],
                    'TKP'=>['count'=>45,'max'=>5,'passing'=>166],
                ],
            ]);
            // Do not override a customized announcement or blueprint note.
            $old='Paket dan passing grade awal adalah contoh latihan, bukan ketentuan resmi CPNS 2026.';
            $new='Paket mini memakai aturan contoh. Paket SKD 110 soal memakai format kebutuhan umum KepmenPANRB 674/2026. Bank soal adalah latihan orisinal Awane, bukan soal resmi BKN; aturan dapat disesuaikan admin.';
            AppSetting::where('key','blueprint_note')->where('value',$old)->update(['value'=>$new]);
            AppSetting::create(['key'=>self::MARKER,'value'=>'1']);
        },3);
    }
}
