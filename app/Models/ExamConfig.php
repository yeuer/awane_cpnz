<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExamConfig extends Model {
protected $fillable=['name','description','duration_minutes','rules','active']; protected function casts(): array {return ['rules'=>'array','active'=>'boolean'];}

}
