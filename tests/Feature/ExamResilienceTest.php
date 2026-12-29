<?php
namespace Tests\Feature;
use App\Models\{User,ExamConfig,LearningProgress};
use App\Services\ExamService;
use Tests\TestCase;
class ExamResilienceTest extends TestCase {
    private function participant(): User {
        return User::create(['name'=>'Exam QA','email'=>uniqid().'@example.test','password'=>'SecretTest123']);
    }
    private function item($q,?string $selected,bool $doubtful=false,?string $expected=null,bool $expectedDoubtful=false): array {
        return ['question_id'=>$q->id,'selected'=>$selected,'doubtful'=>$doubtful,'expected_selected'=>$expected,'expected_doubtful'=>$expectedDoubtful];
    }
    public function test_batch_finish_retry_and_progress_without_double_counting(): void {
        $user=$this->participant();$this->actingAs($user);
        $a=app(ExamService::class)->startCat($user,ExamConfig::firstOrFail());
        [$first,$second,$third]=$a->questions()->take(3)->get()->all();
        $answer='/exam/'.$a->id.'/answer';$finish='/exam/'.$a->id.'/finish';
        $key=collect($first->snapshot['options'])->firstWhere('correct',true)['label'];
        $this->postJson($answer,['answers'=>[$this->item($first,$key),$this->item($second,'B',true)]])
            ->assertOk()->assertJsonPath('answers.0.selected',$key)->assertJsonMissingPath('answers.0.feedback');
        $this->postJson($answer,['answers'=>[$this->item($second,'C',false,'B',true)]])->assertJsonPath('answers.0.selected','C');
        // Stale retries cannot overwrite an intervening different server state.
        $this->postJson($answer,['answers'=>[$this->item($second,'B',true)]])->assertJsonPath('answers.0.selected','C');
        $this->postJson($finish,['answers'=>[$this->item($third,'A')]])->assertOk()->assertJsonPath('finished',true);
        $a->refresh();$this->assertSame('A',$third->answer()->firstOrFail()->selected);
        $this->assertSame(3,(int)LearningProgress::where('user_id',$user->id)->sum('answered'));
        $this->postJson($finish,['answers'=>[$this->item($third,'E')]])->assertOk()->assertJsonPath('finished',true);
        $this->assertSame('A',$third->answer()->firstOrFail()->selected);
        $this->assertSame(3,(int)LearningProgress::where('user_id',$user->id)->sum('answered'));
    }
    public function test_expired_finish_does_not_replay_offline_answers(): void {
        $u=$this->participant();$this->actingAs($u);
        $cfg=ExamConfig::firstOrFail();$cfg->update(['duration_minutes'=>1]);
        $a=app(ExamService::class)->startCat($u,$cfg);
        $q=$a->questions()->firstOrFail();$this->travel(2)->minutes();
        $this->postJson('/exam/'.$a->id.'/finish',['answers'=>[$this->item($q,'A')]])->assertOk()->assertJsonPath('finished',true);
        $this->assertNull($q->answer()->first());$this->assertSame(0,$a->fresh()->result['total']);
    }
    public function test_foreign_batch_rolls_back_and_learn_answer_stays_locked(): void {
        $u=$this->participant();$other=$this->participant();$this->actingAs($u);
        $service=app(ExamService::class);
        $a=$service->startPractice($u,['count'=>2,'mode'=>'learn','source'=>'all']);
        $b=$service->startPractice($other,['count'=>2,'mode'=>'learn','source'=>'all']);
        $q=$a->questions()->firstOrFail();$foreign=$b->questions()->firstOrFail();
        $url='/exam/'.$a->id.'/answer';
        $this->postJson($url,['answers'=>[$this->item($q,'A'),$this->item($foreign,'B')]])->assertNotFound();
        $this->assertNull($q->answer()->first());
        $this->postJson($url,['answers'=>[$this->item($q,'A')]])->assertOk()->assertJsonPath('answers.0.selected','A')->assertJsonStructure(['answers'=>[['feedback']]]);
        $this->postJson($url,['answers'=>[$this->item($q,'B',false,'A')]])->assertOk()->assertJsonPath('answers.0.locked',true);
        $this->postJson('/exam/'.$a->id.'/finish',['answers'=>[$this->item($q,'C')]])->assertOk();
        $this->assertSame('A',$q->answer()->firstOrFail()->selected);
    }
}
