<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExamAttempt extends Model {
protected $guarded=['id']; protected $hidden=['rules']; protected function casts(): array {return ['rules'=>'array','result'=>'array','score_total'=>'integer','score_percentage'=>'float','passed'=>'boolean','started_at'=>'datetime','expires_at'=>'datetime','finished_at'=>'datetime'];}
public function user(){return $this->belongsTo(User::class);} public function questions(){return $this->hasMany(ExamQuestion::class)->orderBy('position');} public function config(){return $this->belongsTo(ExamConfig::class,'exam_config_id');} public function practice(){return $this->hasOne(PracticeSession::class);}
}
