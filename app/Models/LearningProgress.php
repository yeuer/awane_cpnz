<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LearningProgress extends Model {
protected $guarded=['id']; protected function casts(): array {return ['last_wrong'=>'boolean'];}
public function question(){return $this->belongsTo(Question::class);}
}
