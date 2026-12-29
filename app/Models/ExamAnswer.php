<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExamAnswer extends Model {
protected $guarded=['id']; protected function casts(): array {return ['doubtful'=>'boolean','answered_at'=>'datetime'];}
public function examQuestion(){return $this->belongsTo(ExamQuestion::class);}
}
