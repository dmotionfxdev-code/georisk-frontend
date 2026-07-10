@if ($allowed())
    {{ $slot }}
@elseif (isset($fallback))
    {{ $fallback }}
@endif
