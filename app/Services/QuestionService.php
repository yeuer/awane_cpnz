<?php
namespace App\Services;
use App\Models\{Question,Category};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
class QuestionService {
    public function save(array $data,?Question $question=null): Question {
        return DB::transaction(function()use($data,$question){
            $question??=new Question;
            $question->fill(Arr::only($data,['category_id','topic_id','body','explanation','difficulty','reference','blueprint','active']));
            if(isset($data['image']))$question->image_path=$data['image']->store('questions','local');
            $question->save();
            $tkp=Category::findOrFail($question->category_id)->code==='TKP';
            foreach(['A','B','C','D','E'] as $label) $question->options()->updateOrCreate(['label'=>$label],['body'=>$data['options'][$label],'is_correct'=>$data['correct']===$label,'weight'=>$tkp?(int)$data['weights'][$label]:0]);
            return $question;
        });
    }
}
