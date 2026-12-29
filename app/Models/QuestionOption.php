<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class QuestionOption extends Model {
protected $fillable=['label','body','is_correct','weight']; protected $hidden=['is_correct','weight']; protected function casts(): array {return ['is_correct'=>'boolean','weight'=>'integer'];}
public function question(){return $this->belongsTo(Question::class);}
}
