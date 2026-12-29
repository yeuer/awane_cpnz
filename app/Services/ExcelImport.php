<?php
namespace App\Services;
use App\Models\{Category,Topic};
use App\Http\Requests\QuestionRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;
class ExcelImport {
    public const HEADERS=['kategori','topik','subtopik','pertanyaan','a','b','c','d','e','kunci','pembahasan','kesulitan','referensi','blueprint','aktif','bobot_a','bobot_b','bobot_c','bobot_d','bobot_e'];
    private function xml(string $raw): \SimpleXMLElement {
        if(stripos($raw,'<!DOCTYPE')!==false||stripos($raw,'<!ENTITY')!==false)throw new RuntimeException('XML tidak aman.');
        $xml=simplexml_load_string($raw,\SimpleXMLElement::class,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        if(!$xml)throw new RuntimeException('XML Excel tidak valid.');
        return $xml;
    }
    public function rows(string $path,string $extension): array {
        if($extension==='csv'){
            $f=fopen($path,'rb');$rows=[];while(($r=fgetcsv($f,0,',','"',''))!==false){$rows[]=$r;if(count($rows)>501)throw new RuntimeException('Maksimal 500 baris per impor.');}fclose($f);return $rows;
        }
        if($extension!=='xlsx')throw new RuntimeException('Hanya XLSX atau CSV.');
        $zip=new ZipArchive;if($zip->open($path)!==true)throw new RuntimeException('File XLSX tidak valid.');
        try{
            $total=0;for($i=0;$i<$zip->numFiles;$i++){$stat=$zip->statIndex($i);$total+=$stat['size'];if($total>30000000||$zip->numFiles>1000)throw new RuntimeException('Ukuran isi Excel terlalu besar.');}
            $strings=[];if(($shared=$zip->getFromName('xl/sharedStrings.xml'))!==false){
                $xml=$this->xml($shared);foreach($xml->si as $si){$v=(string)$si->t;foreach($si->r??[] as $r)$v.=(string)$r->t;$strings[]=$v;}
            }
            $sheet=$zip->getFromName('xl/worksheets/sheet1.xml');if($sheet===false)throw new RuntimeException('Sheet pertama tidak ditemukan.');
            $xml=$this->xml($sheet);$rows=[];
            foreach($xml->sheetData->row??[] as $row){
                $cells=array_fill(0,count(self::HEADERS),'');
                foreach($row->c??[] as $c){
                    if(isset($c->f))throw new RuntimeException('Rumus tidak diperbolehkan dalam template impor.');
                    if(!preg_match('/^([A-Z]+)[0-9]+$/',(string)$c['r'],$m))continue;
                    $n=0;foreach(str_split($m[1]) as $letter)$n=$n*26+ord($letter)-64;
                    if($n<1||$n>count(self::HEADERS))continue;
                    $type=(string)$c['t'];$value=(string)$c->v;
                    if($type==='s')$value=$strings[(int)$value]??'';
                    if($type==='inlineStr'){$value=(string)$c->is->t;foreach($c->is->r??[] as $r)$value.=(string)$r->t;}
                    $cells[$n-1]=$value;
                }
                $rows[]=$cells;if(count($rows)>501)throw new RuntimeException('Maksimal 500 baris per impor.');
            }return $rows;
        }finally{$zip->close();}
    }
    public function import(string $path,string $extension): array {
        $rows=$this->rows($path,$extension);$header=array_shift($rows)??[];
        $header=array_map(fn($s)=>strtolower(trim(str_replace("\xEF\xBB\xBF",'',(string)$s))),$header);
        if($header!==self::HEADERS)throw new RuntimeException('Header tidak sesuai template. Unduh template terbaru.');
        $errors=[];$created=0;$service=app(QuestionService::class);
        foreach($rows as $i=>$row){
            if(!array_filter($row,fn($v)=>trim((string)$v)!==''))continue;
            $num=$i+2;
            if(count($row)!==count($header)){$errors[]="Baris $num: jumlah kolom tidak sesuai.";continue;}
            $x=array_combine($header,array_map(fn($v)=>trim((string)$v),$row));
            $cat=Category::where('code',strtoupper($x['kategori']))->first();
            $parent=$cat?Topic::where('category_id',$cat->id)->whereNull('parent_id')->where('name',$x['topik'])->first():null;
            $topic=$parent&&$x['subtopik']!==''?Topic::where('parent_id',$parent->id)->where('name',$x['subtopik'])->first():$parent;
            $d=['category_id'=>$cat?->id,'topic_id'=>$topic?->id,'body'=>$x['pertanyaan'],'options'=>[],'correct'=>strtoupper($x['kunci']),'explanation'=>$x['pembahasan'],'difficulty'=>strtolower($x['kesulitan']),'reference'=>$x['referensi']?:null,'blueprint'=>$x['blueprint'],'active'=>$x['aktif'],'weights'=>[]];
            foreach(['A','B','C','D','E'] as $l){$d['options'][$l]=$x[strtolower($l)];$d['weights'][$l]=$x['bobot_'.strtolower($l)]!==''?$x['bobot_'.strtolower($l)]:0;}
            $v=Validator::make($d,QuestionRequest::constraints());$v->after(fn($v)=>QuestionRequest::extra($v,$d));
            if($v->fails()){$errors[]="Baris $num: ".implode(' ', $v->errors()->all());continue;}
            try{$service->save($v->validated());$created++;}catch(\Throwable $e){report($e);$errors[]="Baris $num: gagal menyimpan data.";}
        }return compact('created','errors');
    }
}
