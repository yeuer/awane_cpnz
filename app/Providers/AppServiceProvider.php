<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\ExamAttempt;
use App\Policies\ExamAttemptPolicy;
class AppServiceProvider extends ServiceProvider {
    public function boot(): void { Gate::policy(ExamAttempt::class,ExamAttemptPolicy::class); }
}
