<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Question extends Model {
use \Illuminate\Database\Eloquent\SoftDeletes; protected $fillable=['category_id','topic_id','body','image_path','explanation','difficulty','reference','blueprint','active']; protected $hidden=['explanation']; protected function casts(): array {return ['active'=>'boolean'];}
public function category(){return $this->belongsTo(Category::class);} public function topic(){return $this->belongsTo(Topic::class);} public function options(){return $this->hasMany(QuestionOption::class)->orderBy('label');}
}
