@props(['src' => null, 'name' => '', 'size' => 40])

@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" loading="lazy" class="thumb"
         style="width:{{ $size }}px;height:{{ $size }}px;">
@else
    <span class="thumb thumb-empty"
          style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ (int) ($size * 0.45) }}px;">{{ mb_strtoupper(mb_substr($name !== '' ? $name : 'P', 0, 1)) }}</span>
@endif