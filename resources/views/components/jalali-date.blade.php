@props(['date' => null, 'format' => 'date', 'fallback' => '—'])

@if ($date)
    @php($dateValue = $format === 'date' ? $date->toDateString() : $date->toIso8601String())
    <time datetime="{{ $dateValue }}" data-jalali-date="{{ $dateValue }}" data-jalali-format="{{ $format }}">{{ $format === 'date' ? $date->format('Y/m/d') : $date->format('Y/m/d H:i') }}</time>
@else
    {{ $fallback }}
@endif
