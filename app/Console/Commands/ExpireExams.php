<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\ExamAttempt;
use App\Services\ExamService;
class ExpireExams extends Command {
    protected $signature='cpnz:expire';
    protected $description='Selesaikan simulasi yang melewati batas waktu';
    public function handle(ExamService $service): int {
        ExamAttempt::where('status','running')->whereNotNull('expires_at')->where('expires_at','<=',now())->chunkById(100,fn($items)=>$items->each(fn($a)=>$service->sync($a)));
        return self::SUCCESS;
    }
}
