<?php
namespace App\Services;
use App\Models\ActivityLog;
class Activity { public static function log(string $action,array $details=[],?int $userId=null): void {ActivityLog::create(['user_id'=>$userId??auth()->id(),'action'=>$action,'details'=>$details]);} }
