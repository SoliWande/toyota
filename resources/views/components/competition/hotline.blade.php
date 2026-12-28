@php($hotline = \App\Models\ProgramSetting::current()->hotline)
@if ($hotline !== null)
    <a class="program-hotline" href="tel:{{ $hotline }}">Hotline {{ $hotline }}</a>
@endif
