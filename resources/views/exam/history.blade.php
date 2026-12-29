@extends('layout')
@section('title','Riwayat ujian')
@section('content')
<h1>Riwayat ujian</h1><p class="muted">Tinjau sesi belajar dan hasil simulasi sebelumnya.</p><section class="panel table-wrap"><table><thead><tr><th>Paket / latihan</th><th>Mulai</th><th>Status</th><th>Nilai</th><th></th></tr></thead><tbody>@forelse($attempts as $a)<tr><td><b>{{ $a->title }}</b><small>{{ $a->kind==='cat'?'Simulasi CAT':'Latihan' }}</small></td><td>{{ $a->started_at->format('d/m/Y H:i') }}</td><td><span class="tag">{{ $a->status==='finished'?'Selesai':'Berlangsung' }}</span></td><td>{{ $a->result['total']??'—' }}</td><td><a class="btn secondary" href="{{ route('exam.show',$a) }}">{{ $a->status==='finished'?'Lihat hasil':'Lanjutkan' }}</a></td></tr>@empty<tr><td colspan="5">Belum ada riwayat.</td></tr>@endforelse</tbody></table>{{ $attempts->links('partials.pagination') }}</section>
@endsection
