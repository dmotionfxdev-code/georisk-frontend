@if ($variant === 'table')
    <div class="overflow-hidden rounded-lg border border-line bg-surface-raised" role="status" aria-label="Loading">
        @for ($i = 0; $i < $rows; $i++)
            <div class="flex items-center gap-4 border-b border-line px-4 py-3.5 last:border-b-0">
                <span class="skeleton-bar h-3 w-1/4"></span>
                <span class="skeleton-bar h-3 w-1/6"></span>
                <span class="skeleton-bar h-3 w-1/6"></span>
                <span class="skeleton-bar ml-auto h-3 w-12"></span>
            </div>
        @endfor
    </div>
@elseif ($variant === 'cards')
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4" role="status" aria-label="Loading">
        @for ($i = 0; $i < $rows; $i++)
            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <span class="skeleton-bar h-2.5 w-2/3"></span>
                <span class="skeleton-bar mt-3 h-5 w-1/2"></span>
            </div>
        @endfor
    </div>
@else
    <div class="space-y-2" role="status" aria-label="Loading">
        @for ($i = 0; $i < $rows; $i++)
            <span class="skeleton-bar block h-3" style="width: {{ [90, 75, 85, 60][$i % 4] }}%"></span>
        @endfor
    </div>
@endif
