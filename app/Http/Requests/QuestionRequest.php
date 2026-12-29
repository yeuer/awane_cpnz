<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\{Category,Topic};
class QuestionRequest extends FormRequest {
    public function authorize(): bool {return $this->user()?->role==='admin';}
    public function rules(): array {return self::constraints();}
    public static function constraints(): array {return [
        'category_id'=>'required|exists:categories,id','topic_id'=>'required|exists:topics,id','body'=>'required|string|max:12000','explanation'=>'required|string|max:20000',
        'difficulty'=>'required|in:mudah,sedang,sulit','reference'=>'nullable|string|max:255','blueprint'=>'required|string|max:50','active'=>'required|boolean',
        'options'=>'required|array:A,B,C,D,E|size:5','options.*'=>'required|string|max:4000','correct'=>'required|in:A,B,C,D,E',
        'weights'=>'nullable|array:A,B,C,D,E','weights.*'=>'required|integer|min:0|max:100','image'=>'nullable|image|mimes:jpeg,png,webp|max:2048'
    ];}
    public static function extra($validator,array $data): void {
        if($validator->errors()->isNotEmpty())return;
        $category=Category::find($data['category_id']); $topic=Topic::find($data['topic_id']);
        if($topic->category_id!==$category->id)$validator->errors()->add('topic_id','Topik harus berada pada kategori yang dipilih.');
        if(count(array_unique(array_map(fn($v)=>mb_strtolower(trim($v)),$data['options'])))!==5)$validator->errors()->add('options','Kelima pilihan harus berbeda.');
        if($category->code==='TKP'){
            $w=$data['weights']??[];
            if(count($w)!==5 || array_diff(['A','B','C','D','E'],array_keys($w)) || max($w)<=0 || (int)$w[$data['correct']]!==(int)max($w) || count(array_filter($w,fn($v)=>(int)$v===(int)max($w)))!==1) $validator->errors()->add('weights','TKP memerlukan lima bobot dan satu pilihan terbaik dengan bobot tertinggi.');
        }
    }
    public function withValidator($validator): void {$validator->after(fn($v)=>self::extra($v,$this->all()));}
}
