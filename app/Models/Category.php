<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Category extends Model {
protected $fillable=['code','name','active']; protected function casts(): array {return ['active'=>'boolean'];}
public function topics(){return $this->hasMany(Topic::class);} public function questions(){return $this->hasMany(Question::class);}
}
