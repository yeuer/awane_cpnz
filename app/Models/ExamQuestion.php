<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExamQuestion extends Model {
protected $guarded=['id']; protected $hidden=['snapshot']; protected function casts(): array {return ['snapshot'=>'array'];}
public function attempt(){return $this->belongsTo(ExamAttempt::class,'exam_attempt_id');} public function answer(){return $this->hasOne(ExamAnswer::class);} public function question(){return $this->belongsTo(Question::class)->withTrashed();}
}
