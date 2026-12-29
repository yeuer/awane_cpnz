<?php
namespace App\Policies;
use App\Models\{User,ExamAttempt};
class ExamAttemptPolicy {
    public function view(User $user, ExamAttempt $attempt): bool {return $user->id === $attempt->user_id;}
    public function update(User $user, ExamAttempt $attempt): bool {return $this->view($user,$attempt);}
    public function audit(User $user, ExamAttempt $attempt): bool {return $user->role==='admin' && $attempt->status==='finished';}
}
