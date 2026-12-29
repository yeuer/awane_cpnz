<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
    protected $attributes=['role'=>'participant','active'=>true];
    protected $fillable=['name','email','password','google_id'];
    protected $hidden=['password','remember_token','google_id'];
    protected function casts(): array {return ['password'=>'hashed','active'=>'boolean','last_seen_at'=>'datetime'];}
    public function attempts(){return $this->hasMany(ExamAttempt::class);}
}
