@if (count($items) > 0)
    <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-1.5 text-sm text-ink-dim">
        @foreach ($items as $index => $crumb)
            @if ($index > 0)
                <span class="text-ink-faint">/</span>
            @endif

            @if ($crumb->url && $index < count($items) - 1)
                <a href="{{ $crumb->url }}" class="hover:text-brand-strong hover:underline">{{ $crumb->label }}</a>
            @else
                <span class="font-medium text-ink">{{ $crumb->label }}</span>
            @endif
        @endforeach
    </nav>
@endif
