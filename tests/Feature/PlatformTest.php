<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{User,Category,Topic,Question,ExamConfig,ExamAttempt,QuestionFavorite,LearningProgress};
use App\Services\{ExamService,ExcelImport};
use Illuminate\Http\UploadedFile;
class PlatformTest extends TestCase {
    private function user(bool $admin=false): User {
        $u=User::create(['name'=>$admin?'Admin QA':'Peserta QA','email'=>uniqid().'@example.test','password'=>'SecretTest123']);if($admin)$u->forceFill(['role'=>'admin'])->save();return $u;
    }
    public function test_interactive_first_admin_and_optional_google(): void {
        $this->artisan('cpnz:admin',['--if-missing'=>true])
            ->expectsQuestion('Nama admin','Admin Pertama')
            ->expectsQuestion('Email admin','first-admin@example.test')
            ->expectsQuestion('Password admin (min. 12 karakter)','SecureTest12345')
            ->expectsQuestion('Konfirmasi password admin','SecureTest12345')
            ->assertExitCode(0);
        $admin=User::where('email','first-admin@example.test')->firstOrFail();
        $this->assertSame('admin',$admin->role);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('SecureTest12345',$admin->password));
        $this->artisan('cpnz:admin',['--if-missing'=>true])->assertExitCode(0);
        $this->assertSame(1,User::where('role','admin')->count());
        $this->get('/auth/google')->assertNotFound();
    }
    public function test_registration_login_and_role(): void {
        $this->get('/login')->assertOk()->assertSee('Masuk ke akun')->assertDontSee('Masuk dengan Google');
        $this->get('/register')->assertOk();
        $this->post('/register',['name'=>'Baru','email'=>'baru@example.test','password'=>'MyPassword123','password_confirmation'=>'MyPassword123','role'=>'admin'])->assertRedirect('/dashboard');
        $u=User::where('email','baru@example.test')->firstOrFail();$this->assertSame('participant',$u->role);
        $this->get('/admin')->assertForbidden();$this->post('/logout')->assertRedirect('/login');
        $this->post('/login',['email'=>'baru@example.test','password'=>'MyPassword123'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();$this->get('/profile')->assertOk();
    }
    public function test_admin_and_bank_question_crud(): void {
        $this->actingAs($this->user(true));
        foreach(['/admin','/admin/questions','/admin/questions/create','/admin/questions/import','/admin/taxonomy','/admin/configs','/admin/users','/admin/attempts','/admin/settings','/admin/questions/template'] as $url)$this->get($url)->assertOk();
        $cat=Category::where('code','TIU')->firstOrFail();$topic=$cat->topics()->first();
        $d=['category_id'=>$cat->id,'topic_id'=>$topic->id,'body'=>'Pertanyaan QA unik','explanation'=>'Pembahasan QA','difficulty'=>'mudah','blueprint'=>'QA','active'=>1,'options'=>['A'=>'Satu','B'=>'Dua','C'=>'Tiga','D'=>'Empat','E'=>'Lima'],'correct'=>'A'];
        $this->post('/admin/questions',$d)->assertSessionHasNoErrors()->assertRedirect('/admin/questions');$q=Question::where('body','Pertanyaan QA unik')->firstOrFail();
        $this->assertCount(5,$q->options);$this->assertSame(1,$q->options->where('is_correct',true)->count());
        $this->get('/admin/questions/'.$q->id.'/edit')->assertOk();
        $this->post('/admin/questions/'.$q->id,array_replace($d,['body'=>'Diubah','correct'=>'B']))->assertSessionHasNoErrors()->assertRedirect('/admin/questions');
        $this->assertEquals('B',$q->fresh()->options->firstWhere('is_correct',true)->label);
        $this->post('/admin/questions',array_replace($d,['options'=>['A'=>'Sama','B'=>'Sama','C'=>'C','D'=>'D','E'=>'E']]))->assertSessionHasErrors('options');
        $this->delete('/admin/questions/'.$q->id)->assertRedirect();$this->assertSoftDeleted($q);
    }
    public function test_excel_import_and_validation(): void {
        $admin=$this->user(true);$this->actingAs($admin);
        $before=Question::count();
        $this->post('/admin/questions/import',['file'=>new UploadedFile(resource_path('templates/template_import_soal.xlsx'),'template.xlsx',null,null,true)])->assertOk()->assertSee('Laporan impor')->assertSee('Berhasil');
        $this->assertSame($before+1,Question::count());
        $tmp=tempnam(sys_get_temp_dir(),'cpnz');$f=fopen($tmp,'wb');fputcsv($f,ExcelImport::HEADERS,',','"','');fputcsv($f,['TIU','Numerik','','Salah','','B','C','D','E','Z','Tes','mudah','','Test','1',0,0,0,0,0],',','"','');fclose($f);
        try{$result=app(ExcelImport::class)->import($tmp,'csv');$this->assertSame(0,$result['created']);$this->assertCount(1,$result['errors']);}finally{unlink($tmp);}
    }
    public function test_cat_snapshot_autosave_grading_expiry_idor(): void {
        $user=$this->user();$this->actingAs($user);$cfg=ExamConfig::firstOrFail();
        $this->get('/cat')->assertOk();$this->post('/cat/'.$cfg->id)->assertRedirect();
        $a=ExamAttempt::where('user_id',$user->id)->firstOrFail();$this->assertCount(15,$a->questions);
        $q=$a->questions->first();$secret=$q->snapshot['explanation'];$page=$this->get('/exam/'.$a->id)->assertOk()->assertDontSee($secret)->assertDontSee('"correct":',false)->assertDontSee('"weight":',false);
        $this->get('/exam/'.$a->id.'/result')->assertRedirect('/exam/'.$a->id);
        $this->actingAs($this->user())->get('/exam/'.$a->id)->assertForbidden();
        $this->postJson('/exam/'.$a->id.'/answer',['question_id'=>$q->id,'selected'=>'A','doubtful'=>false])->assertForbidden();
        $this->actingAs($user);
        foreach($a->questions as $item){$key=collect($item->snapshot['options'])->firstWhere('correct',true)['label'];$this->postJson('/exam/'.$a->id.'/answer',['question_id'=>$item->id,'selected'=>$key,'doubtful'=>true,'score'=>99999])->assertOk()->assertJsonMissingPath('feedback');}
        $q->question->update(['explanation'=>'BANK EDIT QA','body'=>'Changed question']);
        $cfg->update(['rules'=>ExamService::exampleRules(1),'duration_minutes'=>1]);
        $this->get('/exam/'.$a->id)->assertOk()->assertDontSee('Changed question');
        $this->getJson('/exam/'.$a->id.'/status')->assertOk()->assertJson(['finished'=>false]);
        $this->post('/exam/'.$a->id.'/finish')->assertRedirect('/exam/'.$a->id.'/result');$a->refresh();
        $this->assertSame(75,$a->result['total']);$this->assertTrue($a->result['passed']);$this->assertSame(15,$a->result['correct']);
        $this->get('/exam/'.$a->id.'/result')->assertOk()->assertSee($secret);
        $this->postJson('/exam/'.$a->id.'/answer',['question_id'=>$q->id,'selected'=>'A','doubtful'=>false])->assertJson(['finished'=>true]);$this->assertSame(75,$a->fresh()->result['total']);
        $this->post('/exam/'.$a->id.'/finish')->assertRedirect();$this->assertSame(15,LearningProgress::where('user_id',$user->id)->sum('answered'));
        $b=app(ExamService::class)->startCat($user,$cfg->fresh());$this->travel(2)->minutes();
        $this->getJson('/exam/'.$b->id.'/status')->assertJson(['finished'=>true]);$this->assertSame(3,$b->fresh()->result['blank']);$this->assertSame(0,$b->fresh()->result['total']);
        $this->get('/history')->assertOk();$this->get('/dashboard')->assertOk();
    }
    public function test_learning_mode_and_favorite_wrong_review(): void {
        $u=$this->user();$this->actingAs($u);
        $this->get('/practice')->assertOk();
        $this->post('/practice',['count'=>2,'mode'=>'learn','source'=>'all'])->assertRedirect();
        $a=ExamAttempt::where('user_id',$u->id)->firstOrFail();$q=$a->questions()->first();$wrong=collect($q->snapshot['options'])->firstWhere('correct',false)['label'];
        $this->postJson('/exam/'.$a->id.'/answer',['question_id'=>$q->id,'selected'=>$wrong,'doubtful'=>false])->assertOk()->assertJsonPath('feedback.correct',false);
        $this->postJson('/exam/'.$a->id.'/answer',['question_id'=>$q->id,'selected'=>collect($q->snapshot['options'])->firstWhere('correct',true)['label'],'doubtful'=>false])->assertUnprocessable();
        $this->postJson('/exam/'.$a->id.'/favorite/'.$q->id,[])->assertOk();
        $this->assertTrue(QuestionFavorite::where('user_id',$u->id)->exists());
        $this->post('/exam/'.$a->id.'/finish')->assertRedirect();
        $this->get('/collection/favorites')->assertOk();$this->get('/collection/wrong')->assertOk();
        $this->post('/practice',['count'=>1,'mode'=>'exam','source'=>'wrong'])->assertRedirect();
        $b=ExamAttempt::where('user_id',$u->id)->latest('id')->first();$this->assertSame($q->question_id,$b->questions()->first()->question_id);
    }
    public function test_admin_rules_users_and_tkp_partial_scores(): void {
        $admin=$this->user(true);$u=$this->user();$this->actingAs($admin);
        $cfg=ExamConfig::firstOrFail();$rules=ExamService::exampleRules(1);$rules['TKP']['max']=10;$rules['TKP']['passing']=8;
        $this->post('/admin/configs/'.$cfg->id,['name'=>'QA paket baru','description'=>'Contoh QA','duration_minutes'=>10,'active'=>1,'rules'=>$rules])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals(10,$cfg->fresh()->rules['TKP']['max']);
        $bad=$rules;$bad['TWK']['passing']=100;
        $this->post('/admin/configs/'.$cfg->id,['name'=>'QA paket baru','duration_minutes'=>10,'active'=>1,'rules'=>$bad])->assertSessionHasErrors('rules');
        $this->post('/admin/users/'.$admin->id,['name'=>'Admin','role'=>'participant','active'=>0])->assertSessionHasErrors('user');
        $this->post('/admin/users/'.$u->id,['name'=>'Peserta QA','role'=>'participant','active'=>0])->assertSessionHasNoErrors();
        $this->assertFalse($u->fresh()->active);
        $this->post('/admin/users/'.$u->id,['name'=>'Peserta QA','role'=>'participant','active'=>1])->assertSessionHasNoErrors();
        $u=$u->fresh();$this->actingAs($u);
        $a=app(ExamService::class)->startCat($u,$cfg->fresh());
        $items=$a->questions()->get()->keyBy(fn($q)=>$q->snapshot['category']);
        $tkp=$items['TKP'];$option=collect($tkp->snapshot['options'])->firstWhere('weight',4);
        $this->postJson('/exam/'.$a->id.'/answer',['question_id'=>$tkp->id,'selected'=>$option['label'],'doubtful'=>false])->assertOk();
        $this->post('/practice',['count'=>1,'mode'=>'learn','source'=>'all'])->assertSessionHasErrors('count');
        $twk=$items['TWK'];$wrong=collect($twk->snapshot['options'])->firstWhere('correct',false);
        $this->postJson('/exam/'.$a->id.'/answer',['question_id'=>$twk->id,'selected'=>$wrong['label'],'doubtful'=>false])->assertOk();
        $this->post('/exam/'.$a->id.'/finish')->assertRedirect();
        $r=$a->fresh()->result;$this->assertSame(8,$r['scores']['TKP']);$this->assertSame(8,$r['total']);$this->assertSame(2,$r['wrong']);$this->assertSame(1,$r['blank']);$this->assertFalse($r['passed']);
        $this->actingAs($admin)->get('/admin/attempts/'.$a->id)->assertOk();
    }
    public function test_xss_and_cross_question_idor(): void {
        $u=$this->user();$other=$this->user();$this->actingAs($u);
        $a=app(ExamService::class)->startCat($u,ExamConfig::first());
        $b=app(ExamService::class)->startCat($other,ExamConfig::first());
        $q=$a->questions()->first();$snapshot=$q->snapshot;$snapshot['body']='</script><script>alert(123)</script>';$q->update(['snapshot'=>$snapshot]);
        $this->get('/exam/'.$a->id)->assertOk()->assertDontSee('<script>alert(123)</script>',false);
        $this->postJson('/exam/'.$a->id.'/answer',['question_id'=>$b->questions()->first()->id,'selected'=>'A','doubtful'=>false])->assertNotFound();
        $this->get('/exam/'.$b->id.'/result')->assertForbidden();
    }
    public function test_expanded_bank_counts_weights_and_full_cat(): void {
        $counts=Question::with('category')->get()->countBy(fn($q)=>$q->category->code)->sortKeys()->all();
        $this->assertSame(['TIU'=>401,'TKP'=>742,'TWK'=>711],$counts);
        $all=Question::with('category','options')->get();
        $this->assertSame(1854,$all->pluck('body')->unique()->count());
        $this->assertSame(6910,\App\Models\QuestionOption::count());
        $this->assertCount(45,$all->filter(fn($q)=>$q->image_path));
        foreach($all as $q){
            $this->assertCount(5,$q->options);
            $this->assertSame(1,$q->options->where('is_correct',true)->count());
            $this->assertSame(5,$q->options->pluck('body')->unique()->count());
            $this->assertNotEmpty($q->explanation);
            if($q->category->code==='TKP'){
                $this->assertSame([1,2,3,4,5],$q->options->pluck('weight')->sort()->values()->all());
                $this->assertSame(5,$q->options->firstWhere('is_correct',true)->weight);
            }
            if($q->image_path) $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('local')->exists($q->image_path));
        }
        $cfg=ExamConfig::where('name',\Database\Seeders\QuestionBankImport2026Seeder::FULL_PACKAGE)->firstOrFail();
        $this->assertSame(100,$cfg->duration_minutes);
        $this->assertSame([65,80,166],array_column($cfg->rules,'passing'));
        $u=$this->user();$this->actingAs($u);
        $a=app(ExamService::class)->startCat($u,$cfg);
        $this->assertSame(110,$a->questions()->count());
        $this->assertSame(['TIU'=>35,'TKP'=>45,'TWK'=>30],$a->questions()->get()->countBy(fn($q)=>$q->snapshot['category'])->sortKeys()->all());
        $this->get('/exam/'.$a->id)->assertOk()->assertDontSee('"correct":',false)->assertDontSee('"weight":',false);
        foreach($a->questions()->get() as $q){
            $key=collect($q->snapshot['options'])->firstWhere('correct',true)['label'];
            app(ExamService::class)->answer($a,$q->id,$key,false);
        }
        $a=app(ExamService::class)->finish($a);
        $this->assertSame(550,$a->result['total']);
        $this->assertSame(['TWK'=>150,'TIU'=>175,'TKP'=>225],$a->result['scores']);
        $this->assertTrue($a->result['passed']);
    }

    public function test_expansion_rerun_preserves_admin_edits_and_snapshots(): void {
        $cfg=ExamConfig::where('name',\Database\Seeders\QuestionBankImport2026Seeder::FULL_PACKAGE)->firstOrFail();
        $u=$this->user();$a=app(ExamService::class)->startCat($u,ExamConfig::first());
        $snapshot=$a->questions()->first()->snapshot;
        $question=Question::where('blueprint','SKD 2026 - Bank Kurasi Awane v8')->firstOrFail();
        $question->update(['explanation'=>'Pembahasan yang sudah direvisi admin','active'=>false]);
        $this->seed();
        $this->assertSame(1854,Question::count());
        $this->assertSame('Pembahasan yang sudah direvisi admin',$question->fresh()->explanation);
        $this->assertFalse($question->fresh()->active);
        $this->assertSame($snapshot,$a->questions()->first()->snapshot);
        $this->assertSame(100,$cfg->fresh()->duration_minutes);
    }

    public function test_admin_can_try_cat_and_practice_from_dashboard(): void {
        $admin=$this->user(true);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Uji coba CAT')->assertSee('Latihan soal')->assertSee(route('cat'),false)->assertSee(route('practice'),false);
        $this->get('/cat')->assertOk()->assertSee('Saya siap, mulai ujian')->assertSee('Uji coba pribadi administrator');
        $cfg=ExamConfig::where('name',\Database\Seeders\QuestionBankImport2026Seeder::FULL_PACKAGE)->firstOrFail();
        $this->post('/cat/'.$cfg->id)->assertRedirect();
        $a=$admin->attempts()->firstOrFail();
        $this->assertSame(110,$a->questions()->count());
        $question=$a->questions()->firstOrFail();
        $key=collect($question->snapshot['options'])->firstWhere('correct',true)['label'];
        $this->get('/exam/'.$a->id)->assertOk()->assertDontSee('"correct":',false);
        $this->postJson('/exam/'.$a->id.'/answer',['question_id'=>$question->id,'selected'=>$key,'doubtful'=>false])->assertOk();
        $this->post('/exam/'.$a->id.'/finish')->assertRedirect();
        $this->get('/exam/'.$a->id.'/result')->assertOk()->assertSee('Pembahasan soal');
        $this->get('/history')->assertOk()->assertSee($cfg->name);
        $this->get('/admin')->assertOk()->assertViewHas('stats',fn($s)=>$s['count']===0);
        $this->get('/practice')->assertOk()->assertSee('Mulai latihan');
        $this->post('/practice',['count'=>5,'mode'=>'learn','source'=>'all'])->assertRedirect();
        $this->assertSame(2,$admin->attempts()->count());
        $this->actingAs($this->user())->get('/exam/'.$a->id)->assertForbidden();
    }

    public function test_bank_topic_coverage_and_legacy_upgrade(): void {
        $seeder=\Database\Seeders\QuestionBankImport2026Seeder::class;
        $all=Question::where('active',true)->with('category','topic.parent')->get();
        $this->assertCount(1854,$all);
        $taxonomy=['Verbal'=>['Silogisme','Penalaran induktif','Analitis'],'Numerik'=>['Berhitung','Deret angka','Perbandingan kuantitatif','Soal cerita'],'Figural'=>['Serial','Analogi','Penalaran matriks']];
        foreach($taxonomy as $parent=>$children)foreach($children as $child)$this->assertTrue($all->contains(fn($q)=>$q->category->code==='TIU'&&$q->topic->name===$child&&$q->topic->parent?->name===$parent));
        foreach(['Nasionalisme','Integritas','Bela negara','Empat konsensus kebangsaan','Bahasa Indonesia'] as $name)$this->assertTrue($all->contains(fn($q)=>$q->category->code==='TWK'&&$q->topic->name===$name));
        foreach(['Pelayanan publik','Jejaring kerja','Sosial budaya','Adaptasi teknologi informasi dan komunikasi','Profesionalisme','Anti radikalisme'] as $name)$this->assertTrue($all->contains(fn($q)=>$q->category->code==='TKP'&&$q->topic->name===$name));
        $cat=Category::where('code','TIU')->firstOrFail();
        $verbal=Topic::where('category_id',$cat->id)->where('name','Verbal')->firstOrFail();
        $oldTopic=Topic::create(['category_id'=>$cat->id,'parent_id'=>$verbal->id,'name'=>'Sinonim','active'=>true]);
        $old=app(\App\Services\QuestionService::class)->save(['category_id'=>$cat->id,'topic_id'=>$oldTopic->id,'body'=>'Soal bank lama khusus tes','options'=>array_combine(str_split('ABCDE'),['P','Q','R','S','T']),'correct'=>'C','explanation'=>'Pembahasan lama tetap disimpan','difficulty'=>'sedang','active'=>true,'blueprint'=>'Lama']);
        $service=app(ExamService::class);$u=$this->user();
        $attempt=$service->startPractice($u,['count'=>1,'category_id'=>$cat->id,'topic_id'=>$oldTopic->id,'mode'=>'exam','source'=>'all']);
        $item=$attempt->questions()->firstOrFail();$snapshot=$item->snapshot;$key=collect($snapshot['options'])->firstWhere('correct',true)['label'];
        $service->answer($attempt,$item->id,$key,false);
        \App\Models\AppSetting::where('key',$seeder::MARKER)->delete();
        $this->seed($seeder);
        $this->assertSoftDeleted($old);
        $this->assertFalse(Question::withTrashed()->findOrFail($old->id)->active);
        $this->assertFalse($oldTopic->fresh()->active);
        $this->assertSame($snapshot,$item->fresh()->snapshot);
        $this->assertSame($key,$item->answer()->firstOrFail()->selected);
        $this->assertSame(1854,Question::count());
        $this->seed($seeder);$this->assertSame(1854,Question::count());
        $this->assertSame(5,$service->finish($attempt)->result['total']);
        $next=$service->startCat($u,ExamConfig::where('name',$seeder::FULL_PACKAGE)->firstOrFail());
        $this->assertCount(110,$next->questions);
        $this->assertFalse($next->questions->contains('question_id',$old->id));
    }

    public function test_shuffle_keeps_correct_payload_and_tkp_weights_stable(): void {
        $service=app(ExamService::class);
        foreach(['TIU','TKP'] as $code){
            $q=Question::whereHas('category',fn($x)=>$x->where('code',$code))->where('body','not like','%pilihan%')->with('options')->firstOrFail();
            $orig=$q->options->keyBy('body');$orders=[];
            for($i=0;$i<25;$i++){
                [$opts,$explanation]=$service->snapshotOptions($q);
                $this->assertSame(str_split('ABCDE'),array_column($opts,'label'));
                foreach($opts as $o){
                    $this->assertSame($orig[$o['body']]->is_correct,$o['correct']);
                    $this->assertSame($orig[$o['body']]->weight,$o['weight']);
                }
                $orders[]=json_encode(array_column($opts,'body'));
            }
            $this->assertGreaterThan(1,count(array_unique($orders)));
        }
        $u=$this->user();$this->actingAs($u);
        $a=$service->startCat($u,ExamConfig::firstOrFail());
        $item=$a->questions()->firstOrFail();$snap=$item->snapshot;
        $this->get(route('exam.show',$a))->assertOk();
        $this->assertSame($snap,$item->fresh()->snapshot);
        $key=collect($snap['options'])->firstWhere('correct',true)['label'];
        $service->answer($a,$item->id,$key,false);
        $this->assertSame($key,$item->answer()->firstOrFail()->selected);
        $this->assertTrue($service->feedback($item->fresh(),$key,$a->rules)['correct']);
    }

    public function test_finished_review_navigation_colors_and_authorization(): void {
        $user=$this->user();$this->actingAs($user);
        $service=app(ExamService::class);
        $cfg=ExamConfig::where('name',\Database\Seeders\QuestionBankImport2026Seeder::FULL_PACKAGE)->firstOrFail();
        $a=$service->startCat($user,$cfg);
        $all=$a->questions()->get();
        $first=$all[0];$second=$all[1];$tkp=$all[65];
        $key=collect($first->snapshot['options'])->firstWhere('correct',true)['label'];
        $wrong=collect($second->snapshot['options'])->firstWhere('correct',false)['label'];
        $partial=collect($tkp->snapshot['options'])->firstWhere('correct',false)['label'];
        $service->answer($a,$first->id,$key,false);
        $service->answer($a,$second->id,$wrong,false);
        $service->answer($a,$tkp->id,$partial,false);
        $url=route('exam.result',$a);
        $this->get($url.'?soal=2')->assertRedirect(route('exam.show',$a));
        $service->finish($a);

        $parse=function($result){
            $doc=new \DOMDocument();
            @$doc->loadHTML('<?xml encoding="UTF-8">'.$result->getContent());
            return new \DOMXPath($doc);
        };
        $page=$this->get($url.'?soal=2')->assertOk()->assertSee('Pembahasan soal')->assertSee('build/result.js');
        $xp=$parse($page);
        $this->assertSame(110,$xp->query('//*[@id="review-numbers"]/a')->length);
        $this->assertSame(1,$xp->query('//*[@data-review-question and not(@hidden)]')->length);
        $this->assertSame('2',$xp->query('//*[@data-review-question and not(@hidden)]')->item(0)->getAttribute('data-review-question'));
        $this->assertSame('2',$xp->query('//*[@id="review-numbers"]/a[@aria-current="true"]')->item(0)->textContent);
        $this->assertStringContainsString('review-correct',$xp->query('//*[@id="review-numbers"]/a[@data-review-position="1"]')->item(0)->getAttribute('class'));
        $this->assertStringContainsString('review-wrong',$xp->query('//*[@id="review-numbers"]/a[@data-review-position="2"]')->item(0)->getAttribute('class'));
        $this->assertStringContainsString('review-blank',$xp->query('//*[@id="review-numbers"]/a[@data-review-position="3"]')->item(0)->getAttribute('class'));
        $this->assertStringContainsString('Kurang optimal',$xp->query('//*[@id="review-numbers"]/a[@data-review-position="66"]')->item(0)->getAttribute('aria-label'));
        $this->assertStringContainsString($second->snapshot['explanation'],$xp->query('//*[@data-review-question="2"]//*[contains(@class,"review-explanation")]')->item(0)->textContent);
        $this->assertSame(2,$xp->query('//*[@data-review-question="2"]//*[@data-review-position]')->length);
        // No-JS fallback, URL persistence, and favorite form still use existing secure endpoints.
        $page=$this->get($url.'?soal=999')->assertOk();
        $this->assertSame('1',$parse($page)->query('//*[@data-review-question and not(@hidden)]')->item(0)->getAttribute('data-review-question'));
        $this->from($url.'?soal=2')->post(route('exam.favorite',[$a,$second]),['remove'=>0])->assertRedirect($url.'?soal=2');
        $this->get($url.'?soal=2')->assertOk()->assertSee('Hapus favorit');

        $viewer=$this->user();$this->actingAs($viewer)->get($url)->assertForbidden();
        $this->get(route('admin.attempts.audit',$a))->assertForbidden();
        $admin=$this->user(true);$audit=$this->actingAs($admin)->get(route('admin.attempts.audit',['attempt'=>$a,'soal'=>2]))->assertOk();
        $this->assertSame(0,$parse($audit)->query('//*[@data-review-question]//form')->length);
        // Figural images may be read by an admin only as part of an authorized finished audit.
        $fig=Question::whereNotNull('image_path')->where('active',true)->firstOrFail();
        $topic=$fig->topic;
        $practice=$service->startPractice($user,['count'=>1,'category_id'=>$fig->category_id,'topic_id'=>$topic->id,'mode'=>'exam','source'=>'all']);
        $item=$practice->questions()->firstOrFail();
        $image=route('exam.image',[$practice,$item]);
        $this->get($image)->assertForbidden();
        $service->finish($practice);
        $this->get($image)->assertOk();
        $this->get(route('admin.attempts.audit',$practice))->assertOk()->assertSee($image);
        $this->actingAs($viewer)->get($image)->assertForbidden();
    }

    public function test_seed_idempotent_and_scheduler(): void {
        $this->assertSame(1854,Question::count());$this->seed();$this->assertSame(1854,Question::count());
        $u=$this->user();$a=app(ExamService::class)->startCat($u,ExamConfig::first());$this->travel(21)->minutes();
        $this->artisan('cpnz:expire')->assertExitCode(0);$this->assertSame('finished',$a->fresh()->status);
    }
}
