@props(['label','value','note'=>null])
<div class="metric"><span>{{ $label }}</span><strong>{{ $value }}</strong>@if($note)<small>{{ $note }}</small>@endif</div>
