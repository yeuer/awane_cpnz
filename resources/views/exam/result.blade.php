@extends('layout')
@section('title','Hasil ujian')
@push('head')<script defer src="{{ asset('build/result.js').'?v=9.0.1' }}"></script>@endpush
@section('content')
@php
    $r=$attempt->result;
@endphp
<div class="split"><div><h1>{{ $attempt->title }} — Hasil</h1><p class="muted">{{ $attempt->user->name }} · {{ $attempt->finished_at->format('d M Y H:i') }}</p></div><a class="btn secondary" href="{{ $audit?route('admin.attempts'):route('history') }}">Kembali</a></div>
@if(!$audit)
<div id="result-sync-warning" class="notice error" role="status" hidden data-user="{{ auth()->id() }}" data-attempt="{{ $attempt->id }}"></div>
<script type="application/json" id="result-saved-answers">{!! json_encode($questions->map(fn($q)=>['question_id'=>$q->id,'selected'=>$q->answer?->selected,'doubtful'=>(bool)($q->answer?->doubtful??false)])->values()->all(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
@endif
<div class="hero result-hero"><div><span class="eyebrow">NILAI TOTAL</span><h1>{{ $r['total'] }} <small>/ {{ $r['max'] }}</small></h1><p>{{ $r['percentage'] }}% dari nilai maksimum · {{ gmdate('H:i:s',$r['duration_seconds']) }}</p>@if($r['passed']!==null)<span class="result-pill">{{ $r['passed']?'Memenuhi passing grade paket':'Belum memenuhi passing grade paket' }}</span>@endif</div><div class="result-ring">{{ $r['percentage'] }}%</div></div>
<div class="metrics three">@foreach($r['scores'] as $code=>$score)<x-metric :label="$code" :value="$score.' / '.$r['maxes'][$code]" :note="$attempt->kind==='cat'?'Passing grade '.$attempt->rules[$code]['passing']:null"/>@endforeach</div>
<div class="metrics three"><x-metric label="Jawaban terbaik / benar" :value="$r['correct']"/><x-metric label="Salah / kurang optimal" :value="$r['wrong']"/><x-metric label="Tidak dijawab" :value="$r['blank']"/></div>
@if(!$audit)<div class="actions"><a class="btn primary" href="{{ route('practice',['source'=>'wrong']) }}">Ulangi soal pernah salah</a><a class="btn secondary" href="{{ route('cat') }}">Simulasi lagi</a><a class="btn secondary" href="#pembahasan">Lihat pembahasan ↓</a></div>@endif

@php
    $selectedQuestion=$questions->firstWhere('position',request()->integer('soal',1))??$questions->first();
    $reviewRoute=$audit?'admin.attempts.audit':'exam.result';
    $reviewUrl=fn($position)=>route($reviewRoute,['attempt'=>$attempt,'soal'=>$position]).'#pembahasan';
    $states=$questions->mapWithKeys(function($q)use($feedback){
        $category=$q->snapshot['category'];
        $correct=$feedback[$q->id]['correct'];
        $state=$q->answer?->selected===null?'blank':($correct?'correct':'wrong');
        return [$q->id=>['type'=>$state,'label'=>match($state){'blank'=>'Tidak dijawab','correct'=>$category==='TKP'?'Terbaik':'Benar',default=>$category==='TKP'?'Kurang optimal':'Salah'}]];
    });
@endphp
<section class="result-review" id="pembahasan" aria-labelledby="review-title">
    <div class="split review-heading">
        <div><h2 id="review-title">Pembahasan soal</h2><p class="muted small">Pilih nomor untuk melihat jawaban dan pembahasannya.</p></div>
        <span class="tag">Ujian selesai</span>
    </div>
    @if($selectedQuestion)
    <div class="exam-grid review-grid" id="review-grid" data-current="{{ $selectedQuestion->position }}">
        <aside class="panel navigator review-navigator" aria-label="Navigasi pembahasan">
            <div class="split"><h2>Navigasi soal</h2><span class="small muted" id="review-counter">Soal {{ $selectedQuestion->position }} / {{ $questions->count() }}</span></div>
            <div class="legend review-legend">
                <span><i class="review-correct"></i> Benar / terbaik ({{ $r['correct'] }})</span>
                <span><i class="review-wrong"></i> Salah / kurang optimal ({{ $r['wrong'] }})</span>
                <span><i class="review-blank"></i> Tidak dijawab ({{ $r['blank'] }})</span>
            </div>
            <nav class="nav-grid review-numbers" id="review-numbers" aria-label="Nomor soal">
                @foreach($questions as $q)
                    @php
                        $state=$states[$q->id];
                    @endphp
                    <a class="nav-num review-{{ $state['type'] }}{{ $q->id===$selectedQuestion->id?' current':'' }}" href="{{ $reviewUrl($q->position) }}" data-review-position="{{ $q->position }}" aria-label="Soal {{ $q->position }}, {{ $q->snapshot['category'] }}, {{ $state['label'] }}" @if($q->id===$selectedQuestion->id) aria-current="true" @endif>{{ $q->position }}</a>
                @endforeach
            </nav>
            @if($questions->count()>30)<p class="small muted">Gulir daftar untuk melihat semua nomor.</p>@endif
        </aside>
        <div class="review-content" id="review-content">
            @foreach($questions as $index=>$q)
                @php
                    $s=$q->snapshot;
                    $f=$feedback[$q->id];
                    $state=$states[$q->id];
                    $selected=$q->answer?->selected;
                    $isFavorite=in_array($q->question_id,$favorites);
                @endphp
                <article class="panel exam-panel review-question" data-review-question="{{ $q->position }}" @if($q->id!==$selectedQuestion->id) hidden @endif>
                    <div class="split">
                        <div><span class="tag">{{ $s['category'] }}</span> <span class="small muted">Soal {{ $q->position }} dari {{ $questions->count() }}</span> <a class="review-jump small" href="#review-numbers">Daftar soal ↑</a></div>
                        <span class="review-status review-{{ $state['type'] }}">{{ $state['label'] }} · {{ $f['score'] }} / {{ $f['max'] }} poin</span>
                    </div>
                    <h3 class="question-body" tabindex="-1">{{ $s['body'] }}</h3>
                    @if($s['image_path'])<img class="question-image" src="{{ route('exam.image',[$attempt,$q]) }}" loading="lazy" alt="Gambar soal {{ $q->position }}">@endif
                    <div class="options review-options">
                        @foreach($s['options'] as $o)
                            @php
                                $isKey=$o['label']===$f['key'];
                                $isChosen=$selected===$o['label'];
                            @endphp
                            <div class="review-choice{{ $isKey?' review-correct':($isChosen?' review-wrong':'') }}">
                                <b class="review-letter">{{ $o['label'] }}</b>
                                <div class="review-choice-content">
                                    <p>{{ $o['body'] }}</p>
                                    <div class="review-choice-meta">
                                        @if($isKey)<span class="review-status review-correct">{{ $s['category']==='TKP'?'Pilihan terbaik':'Kunci jawaban' }}</span>@endif
                                        @if($isChosen)<span class="review-status {{ $isKey?'review-correct':'review-wrong' }}">{{ $audit?'Pilihan peserta':'Jawaban Anda' }}</span>@endif
                                        <span class="small muted">{{ $f['option_scores'][$o['label']] }} poin</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if($state['type']==='blank')<div class="review-unanswered">Soal ini tidak dijawab.</div>@endif
                    <div class="notice review-explanation">
                        <h3>Pembahasan</h3>
                        <p class="preline">{{ $f['explanation'] }}</p>
                        @if($s['reference'])<small>Sumber: {{ $s['reference'] }}</small>@endif
                    </div>
                    @if(!$audit)
                    <form method="post" action="{{ route('exam.favorite',[$attempt,$q]) }}">
                        @csrf<input type="hidden" name="remove" value="{{ $isFavorite?1:0 }}">
                        <button type="submit" class="btn secondary">{{ $isFavorite?'★ Hapus favorit':'☆ Tambah favorit' }}</button>
                    </form>
                    @endif
                    <div class="exam-footer review-footer">
                        @if($index>0)<a class="btn secondary" href="{{ $reviewUrl($questions[$index-1]->position) }}" data-review-position="{{ $questions[$index-1]->position }}">← Sebelumnya</a>@else<button class="btn secondary" type="button" disabled>← Sebelumnya</button>@endif
                        @if($index<$questions->count()-1)<a class="btn primary" href="{{ $reviewUrl($questions[$index+1]->position) }}" data-review-position="{{ $questions[$index+1]->position }}">Berikutnya →</a>@else<button class="btn primary" type="button" disabled>Berikutnya →</button>@endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
    @else
        <div class="empty">Tidak ada soal untuk dibahas.</div>
    @endif
</section>
@endsection
