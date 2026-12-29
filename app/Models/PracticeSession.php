<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PracticeSession extends Model {
protected $guarded=['id']; protected function casts(): array {return ['filters'=>'array'];}
public function attempt(){return $this->belongsTo(ExamAttempt::class,'exam_attempt_id');}
}
