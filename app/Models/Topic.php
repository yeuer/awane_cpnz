<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Topic extends Model {
protected $fillable=['category_id','parent_id','name','active']; protected function casts(): array {return ['active'=>'boolean'];}
public function category(){return $this->belongsTo(Category::class);} public function parent(){return $this->belongsTo(Topic::class,'parent_id');} public function children(){return $this->hasMany(Topic::class,'parent_id');} public function questions(){return $this->hasMany(Question::class);}
}
